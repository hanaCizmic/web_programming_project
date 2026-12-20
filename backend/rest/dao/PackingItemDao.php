<?php
require_once __DIR__ . '/BaseDao.php';

class PackingItemDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct('packing_items', ['trip_id', 'item_name', 'is_packed']);
    }

    public function get_by_trip_id($trip_id)
    {
        return $this->query(
            'SELECT * FROM packing_items WHERE trip_id = :trip_id ORDER BY id',
            ['trip_id' => $trip_id]
        );
    }

    public function get_unpacked_by_trip_id($trip_id)
    {
        return $this->query(
            'SELECT * FROM packing_items WHERE trip_id = :trip_id AND is_packed = 0 ORDER BY id',
            ['trip_id' => $trip_id]
        );
    }

    public function get_all_for_user($user_id)
    {
        return $this->query(
            'SELECT packing_items.* FROM packing_items
            INNER JOIN trips ON trips.id = packing_items.trip_id
            WHERE trips.user_id = :user_id ORDER BY packing_items.id',
            ['user_id' => $user_id]
        );
    }

    public function get_by_id_for_user($id, $user_id)
    {
        return $this->query_unique(
            'SELECT packing_items.* FROM packing_items
            INNER JOIN trips ON trips.id = packing_items.trip_id
            WHERE packing_items.id = :id AND trips.user_id = :user_id',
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