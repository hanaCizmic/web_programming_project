<?php
require_once __DIR__ . '/BaseDao.php';

class ActivityDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct(
            'activities',
            [
                'trip_id',
                'destination_id',
                'title',
                'description',
                'activity_date',
                'start_time'
            ]
        );
    }

    public function get_by_trip_id($trip_id)
    {
        return $this->query(
            'SELECT * FROM activities WHERE trip_id = :trip_id ORDER BY activity_date, start_time, id',
            ['trip_id' => $trip_id]
        );
    }

    public function get_by_destination_id($destination_id)
    {
        return $this->query(
            'SELECT * FROM activities WHERE destination_id = :destination_id ORDER BY activity_date, start_time, id',
            ['destination_id' => $destination_id]
        );
    }

    public function get_by_date($trip_id, $date)
    {
        return $this->query(
            'SELECT * FROM activities
            WHERE trip_id = :trip_id
            AND DATE(activity_date) = :activity_date',
            [
                'trip_id' => $trip_id,
                'activity_date' => $date
            ]
        );
    }  

    public function get_all_for_user($user_id)
    {
        return $this->query(
            'SELECT activities.* FROM activities
            INNER JOIN trips ON trips.id = activities.trip_id
            WHERE trips.user_id = :user_id
            ORDER BY activities.activity_date, activities.start_time, activities.id',
            ['user_id' => $user_id]
        );
    }

    public function get_by_id_for_user($id, $user_id)
    {
        return $this->query_unique(
            'SELECT activities.* FROM activities
            INNER JOIN trips ON trips.id = activities.trip_id
            WHERE activities.id = :id AND trips.user_id = :user_id',
            ['id' => $id, 'user_id' => $user_id]
        );
    }

    public function add_for_user($entity, $user_id)
    {
        return $this->add_for_trip_owner($entity, $user_id, true);
    }

    public function add($entity)
    {
        return $this->add_trip_child($entity, true);
    }

    public function update_for_user($entity, $id, $user_id)
    {
        return $this->update_trip_child($entity, $id, $user_id, true);
    }

    public function delete_for_user($id, $user_id)
    {
        return $this->delete_trip_child($id, $user_id);
    }

    public function update($entity, $id)
    {
        return $this->update_trip_child($entity, $id, null, true);
    }

    public function delete($id)
    {
        return $this->delete_trip_child($id);
    }
}