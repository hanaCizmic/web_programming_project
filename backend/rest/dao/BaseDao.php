<?php
require_once __DIR__ . '/../../config/config.php';
class BaseDao
{
    /** One PDO connection shared by all DAOs (created on first use). */
    private static $connection = null;

    protected $table_name;
    /** Columns that may be inserted/updated – everything else is ignored (protects against injected column names). */
    protected $columns;

    public function __construct($table_name, $columns = [])
    {
        $this->table_name = $table_name;
        $this->columns = $columns;
    }

    public static function connection()
    {
        if (self::$connection === null) {
            self::$connection = new PDO(
                "mysql:host=" . Config::DB_HOST() . ";port=" . Config::DB_PORT() . ";dbname=" . Config::DB_NAME() . ";charset=utf8mb4",
                Config::DB_USER(),
                Config::DB_PASSWORD(),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        }
        return self::$connection;
    }

    /* ---------- helpers for child classes ---------- */

    /** Run a SELECT and return all rows. */
    protected function query($query, $params = [])
    {
        $stmt = self::connection()->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Run a SELECT and return the first row (or null). */
    protected function query_unique($query, $params = [])
    {
        $results = $this->query($query, $params);
        return $results[0] ?? null;
    }

    /** Run INSERT/UPDATE/DELETE and return the number of affected rows. */
    protected function execute($query, $params = [])
    {
        $stmt = self::connection()->prepare($query);
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    protected function add_for_trip_owner($entity, $user_id, $activity_destination = false)
    {
        $entity = $this->only_columns($entity);
        if (!array_key_exists('trip_id', $entity)) {
            throw new InvalidArgumentException('trip_id is required for an owner-scoped insert.');
        }

        return $this->transactional(function () use ($entity, $user_id, $activity_destination) {
            $trip = $this->lock_trip($entity['trip_id']);
            if ($trip === null || (int) $trip['user_id'] !== (int) $user_id) {
                return null;
            }

            if ($activity_destination
                && !$this->lock_activity_destination($entity['destination_id'] ?? null, $entity['trip_id'])
            ) {
                return null;
            }

            return $this->insert_trip_child($entity, $user_id, $activity_destination);
        });
    }

    protected function add_trip_child($entity, $activity_destination = false)
    {
        $entity = $this->only_columns($entity);
        if (!array_key_exists('trip_id', $entity)) {
            throw new InvalidArgumentException('trip_id is required for a trip-associated insert.');
        }

        return $this->transactional(function () use ($entity, $activity_destination) {
            $trip = $this->lock_trip($entity['trip_id']);
            if ($trip === null) {
                return null;
            }

            if ($activity_destination
                && !$this->lock_activity_destination($entity['destination_id'] ?? null, $entity['trip_id'])
            ) {
                return null;
            }

            return $this->insert_trip_child($entity, null, $activity_destination);
        });
    }

    private function insert_trip_child($entity, $user_id, $activity_destination)
    {
        $columns = array_keys($entity);
        $selectValues = [];
        $params = ['owner_trip_id' => $entity['trip_id']];
        foreach ($columns as $column) {
            $placeholder = 'insert_' . $column;
            $selectValues[] = ':' . $placeholder;
            $params[$placeholder] = $entity[$column];
        }

        $where = 'trips.id = :owner_trip_id';
        if ($user_id !== null) {
            $where .= ' AND trips.user_id = :insert_owner_id';
            $params['insert_owner_id'] = $user_id;
        }
        if ($activity_destination && isset($entity['destination_id'])) {
            $where .= ' AND EXISTS (SELECT 1 FROM destinations'
                . ' WHERE destinations.id = :valid_destination_id'
                . ' AND destinations.trip_id = trips.id)';
            $params['valid_destination_id'] = $entity['destination_id'];
        } elseif ($activity_destination) {
            $where .= ' AND :insert_destination_is_null = 1';
            $params['insert_destination_is_null'] = 1;
        }

        $query = "INSERT INTO {$this->table_name} (" . implode(', ', $columns) . ')'
            . ' SELECT ' . implode(', ', $selectValues)
            . ' FROM trips WHERE ' . $where;
        if ($this->execute($query, $params) === 0) {
            return null;
        }

        $entity['id'] = (int) self::connection()->lastInsertId();
        return $entity;
    }

    protected function update_trip_child($entity, $id, $user_id = null, $activity_destination = false)
    {
        $entity = $this->only_columns($entity);
        if (count($entity) === 0) {
            return 0;
        }

        return $this->transactional(function () use ($entity, $id, $user_id, $activity_destination) {
            $before = $this->query_unique(
                "SELECT * FROM {$this->table_name} WHERE id = :id",
                ['id' => $id]
            );
            if ($before === null) {
                return 0;
            }

            $current_trip_id = (int) $before['trip_id'];
            $target_trip_id = array_key_exists('trip_id', $entity)
                ? (int) $entity['trip_id']
                : $current_trip_id;
            $trips = $this->lock_trips([$current_trip_id, $target_trip_id]);
            if (!isset($trips[$current_trip_id], $trips[$target_trip_id])) {
                return 0;
            }
            if ($user_id !== null
                && ((int) $trips[$current_trip_id]['user_id'] !== (int) $user_id
                    || (int) $trips[$target_trip_id]['user_id'] !== (int) $user_id)
            ) {
                return 0;
            }

            $target_destination_id = null;
            if ($activity_destination) {
                $target_destination_id = array_key_exists('destination_id', $entity)
                    ? $entity['destination_id']
                    : $before['destination_id'];
                if (!$this->lock_activity_destination($target_destination_id, $target_trip_id)) {
                    return 0;
                }
            }

            $current = $this->query_unique(
                "SELECT * FROM {$this->table_name} WHERE id = :id FOR UPDATE",
                ['id' => $id]
            );
            if ($current === null || (int) $current['trip_id'] !== $current_trip_id) {
                return 0;
            }
            if ($activity_destination
                && !array_key_exists('destination_id', $entity)
                && $current['destination_id'] !== $before['destination_id']
            ) {
                return 0;
            }

            $where = 'trip_id = :current_trip_id';
            $params = ['current_trip_id' => $current_trip_id];
            if ($user_id !== null) {
                $where .= ' AND EXISTS (SELECT 1 FROM trips'
                    . ' WHERE trips.id = :current_owner_trip_id AND trips.user_id = :current_owner_id)'
                    . ' AND EXISTS (SELECT 1 FROM trips'
                    . ' WHERE trips.id = :target_owner_trip_id AND trips.user_id = :target_owner_id)';
                $params['current_owner_trip_id'] = $current_trip_id;
                $params['current_owner_id'] = $user_id;
                $params['target_owner_trip_id'] = $target_trip_id;
                $params['target_owner_id'] = $user_id;
            }

            if ($activity_destination) {
                if ($target_destination_id === null) {
                    $where .= ' AND :target_destination_is_null = 1';
                    $params['target_destination_is_null'] = 1;
                } else {
                    $where .= ' AND EXISTS (SELECT 1 FROM destinations'
                        . ' WHERE destinations.id = :target_destination_id'
                        . ' AND destinations.trip_id = :destination_trip_id)';
                    $params['target_destination_id'] = $target_destination_id;
                    $params['destination_trip_id'] = $target_trip_id;
                }
            }

            return $this->update_where($entity, $id, $where, $params);
        });
    }

    protected function delete_trip_child($id, $user_id = null)
    {
        return $this->transactional(function () use ($id, $user_id) {
            $before = $this->query_unique(
                "SELECT trip_id FROM {$this->table_name} WHERE id = :id",
                ['id' => $id]
            );
            if ($before === null) {
                return 0;
            }

            $trip_id = (int) $before['trip_id'];
            $trip = $this->lock_trip($trip_id);
            if ($trip === null || ($user_id !== null && (int) $trip['user_id'] !== (int) $user_id)) {
                return 0;
            }

            $current = $this->query_unique(
                "SELECT trip_id FROM {$this->table_name} WHERE id = :id FOR UPDATE",
                ['id' => $id]
            );
            if ($current === null || (int) $current['trip_id'] !== $trip_id) {
                return 0;
            }

            $where = 'trip_id = :trip_id';
            $params = ['trip_id' => $trip_id];
            if ($user_id !== null) {
                $where .= ' AND EXISTS (SELECT 1 FROM trips'
                    . ' WHERE trips.id = :owner_trip_id AND trips.user_id = :owner_id)';
                $params['owner_trip_id'] = $trip_id;
                $params['owner_id'] = $user_id;
            }
            return $this->delete_where($id, $where, $params);
        });
    }

    protected function lock_trip($id)
    {
        return $this->query_unique(
            'SELECT id, user_id FROM trips WHERE id = :id FOR UPDATE',
            ['id' => $id]
        );
    }

    private function lock_trips(array $ids)
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids, SORT_NUMERIC);
        $placeholders = [];
        $params = [];
        foreach ($ids as $index => $id) {
            $placeholder = 'trip_id_' . $index;
            $placeholders[] = ':' . $placeholder;
            $params[$placeholder] = $id;
        }

        $rows = $this->query(
            'SELECT id, user_id FROM trips WHERE id IN (' . implode(', ', $placeholders)
                . ') ORDER BY id FOR UPDATE',
            $params
        );
        $trips = [];
        foreach ($rows as $row) {
            $trips[(int) $row['id']] = $row;
        }
        return $trips;
    }

    private function lock_activity_destination($destination_id, $trip_id)
    {
        if ($destination_id === null) {
            return true;
        }

        $destination = $this->query_unique(
            'SELECT id, trip_id FROM destinations WHERE id = :id FOR UPDATE',
            ['id' => $destination_id]
        );
        return $destination !== null && (int) $destination['trip_id'] === (int) $trip_id;
    }

    protected function transactional(callable $operation)
    {
        $connection = self::connection();
        $ownsTransaction = !$connection->inTransaction();
        if ($ownsTransaction) {
            $connection->beginTransaction();
        }

        try {
            $result = $operation();
            if ($ownsTransaction) {
                $connection->commit();
            }
            return $result;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }

    protected function update_where($entity, $id, $where, $params)
    {
        $entity = $this->only_columns($entity);
        if (count($entity) === 0) {
            return 0;
        }

        $set = [];
        foreach (array_keys($entity) as $column) {
            $set[] = "$column = :$column";
        }
        $entity['id'] = $id;
        $params = array_merge($entity, $params);
        return $this->execute(
            "UPDATE {$this->table_name} SET " . implode(', ', $set) . " WHERE id = :id AND {$where}",
            $params
        );
    }

    protected function delete_where($id, $where, $params)
    {
        $params['id'] = $id;
        return $this->execute(
            "DELETE FROM {$this->table_name} WHERE id = :id AND {$where}",
            $params
        );
    }

    /* ---------- CRUD ---------- */

    public function get_all()
    {
        return $this->query("SELECT * FROM {$this->table_name} ORDER BY id");
    }

    public function get_by_id($id)
    {
        return $this->query_unique("SELECT * FROM {$this->table_name} WHERE id = :id", ['id' => $id]);
    }

    public function count_all()
    {
        return (int) $this->query_unique("SELECT COUNT(*) AS total FROM {$this->table_name}")['total'];
    }

    /**
     * INSERT INTO events (title, location) VALUES (:title, :location)
     */
    public function add($entity)
    {
        $entity = $this->only_columns($entity);
        $columns = array_keys($entity);

        $query = "INSERT INTO {$this->table_name} (" . implode(', ', $columns) . ")"
               . " VALUES (:" . implode(', :', $columns) . ")";
        $this->execute($query, $entity);

        $entity['id'] = (int) self::connection()->lastInsertId();
        return $entity;
    }

    /**
     * UPDATE events SET title = :title, location = :location WHERE id = :id
     */
    public function update($entity, $id)
    {
        $entity = $this->only_columns($entity);
        if (count($entity) === 0) {
            return 0;
        }

        $set = [];
        foreach (array_keys($entity) as $column) {
            $set[] = "$column = :$column";
        }
        $query = "UPDATE {$this->table_name} SET " . implode(', ', $set) . " WHERE id = :id";

        $entity['id'] = $id;
        return $this->execute($query, $entity);
    }

    public function delete($id)
    {
        return $this->execute("DELETE FROM {$this->table_name} WHERE id = :id", ['id' => $id]);
    }

    /* ---------- transactions (used when one action changes several tables) ---------- */

    public function begin_transaction() { self::connection()->beginTransaction(); }
    public function commit()            { self::connection()->commit(); }
    public function rollback()          { if (self::connection()->inTransaction()) self::connection()->rollBack(); }

    /** Keep only keys that are real, writable columns of this table. */
    protected function only_columns($entity)
    {
        return array_intersect_key($entity, array_flip($this->columns));
    }
}