<?php
require_once __DIR__ . '/BaseDao.php';

class DestinationDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct('destinations', ['trip_id', 'name', 'country']);
    }

    public function get_by_trip_id($trip_id)
    {
        return $this->query(
            'SELECT * FROM destinations WHERE trip_id = :trip_id ORDER BY id',
            ['trip_id' => $trip_id]
        );
    }

    public function get_all_for_user($user_id)
    {
        return $this->query(
            'SELECT destinations.* FROM destinations
            INNER JOIN trips ON trips.id = destinations.trip_id
            WHERE trips.user_id = :user_id ORDER BY destinations.id',
            ['user_id' => $user_id]
        );
    }

    public function get_by_id_for_user($id, $user_id)
    {
        return $this->query_unique(
            'SELECT destinations.* FROM destinations
            INNER JOIN trips ON trips.id = destinations.trip_id
            WHERE destinations.id = :id AND trips.user_id = :user_id',
            ['id' => $id, 'user_id' => $user_id]
        );
    }

    public function add_for_user($entity, $user_id)
    {
        return $this->add_for_trip_owner($entity, $user_id);
    }

    public function update_for_user($entity, $id, $user_id)
    {
        return $this->update_trip_child($entity, $id, $user_id);
    }

    public function delete_for_user($id, $user_id)
    {
        return $this->delete_trip_child($id, $user_id);
    }

    public function update($entity, $id)
    {
        return $this->update_trip_child($entity, $id);
    }

    public function delete($id)
    {
        return $this->delete_trip_child($id);
    }
}