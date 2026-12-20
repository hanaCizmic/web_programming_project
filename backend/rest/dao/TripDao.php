<?php
require_once __DIR__ . '/BaseDao.php';

class TripDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct(
            'trips',
            [
                'user_id',
                'name',
                'destination',
                'start_date',
                'end_date',
                'budget',
                'currency',
                'description'
            ]
        );
    }

    public function get_by_user_id($user_id)
    {
        return $this->query(
            'SELECT * FROM trips WHERE user_id = :user_id ORDER BY start_date, id',
            ['user_id' => $user_id]
        );
    }

    public function get_upcoming_by_user_id($user_id)
    {
        return $this->query(
            'SELECT * FROM trips WHERE user_id = :user_id AND start_date >= CURDATE() ORDER BY start_date, id',
            ['user_id' => $user_id]
        );
    }

    public function get_all_for_user($user_id)
    {
        return $this->get_by_user_id($user_id);
    }

    public function get_by_id_for_user($id, $user_id)
    {
        return $this->query_unique(
            'SELECT * FROM trips WHERE id = :id AND user_id = :user_id',
            ['id' => $id, 'user_id' => $user_id]
        );
    }

    public function add_for_user($entity, $user_id)
    {
        $entity['user_id'] = $user_id;
        return $this->add($entity);
    }

    public function update_for_user($entity, $id, $user_id)
    {
        if (array_key_exists('user_id', $entity)) {
            throw new InvalidArgumentException('Regular users cannot change trip ownership.');
        }

        return $this->transactional(function () use ($entity, $id, $user_id) {
            $trip = $this->lock_trip($id);
            if ($trip === null || (int) $trip['user_id'] !== (int) $user_id) {
                return 0;
            }

            return $this->update_where($entity, $id, 'user_id = :owner_id', ['owner_id' => $user_id]);
        });
    }

    public function delete_for_user($id, $user_id)
    {
        return $this->transactional(function () use ($id, $user_id) {
            $trip = $this->lock_trip($id);
            if ($trip === null || (int) $trip['user_id'] !== (int) $user_id) {
                return 0;
            }

            return $this->delete_where($id, 'user_id = :owner_id', ['owner_id' => $user_id]);
        });
    }

    public function update($entity, $id)
    {
        return $this->transactional(function () use ($entity, $id) {
            if ($this->lock_trip($id) === null) {
                return 0;
            }
            return parent::update($entity, $id);
        });
    }

    public function delete($id)
    {
        return $this->transactional(function () use ($id) {
            if ($this->lock_trip($id) === null) {
                return 0;
            }
            return parent::delete($id);
        });
    }
}