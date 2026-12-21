<?php
require_once __DIR__ . '/BaseDao.php';

class ExpenseDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct(
            'expenses',
            ['trip_id', 'category', 'amount', 'currency', 'expense_date', 'description']
        );
    }

    public function get_by_trip_id($trip_id)
    {
        return $this->query(
            'SELECT * FROM expenses WHERE trip_id = :trip_id ORDER BY expense_date, id',
            ['trip_id' => $trip_id]
        );
    }

    public function get_total_by_trip_id($trip_id)
    {
        $result = $this->query_unique(
            'SELECT COALESCE(SUM(amount), 0.00) AS total FROM expenses WHERE trip_id = :trip_id',
            ['trip_id' => $trip_id]
        );

        return $result['total'];
    }

    public function get_all_for_user($user_id)
    {
        return $this->query(
            'SELECT expenses.* FROM expenses
            INNER JOIN trips ON trips.id = expenses.trip_id
            WHERE trips.user_id = :user_id
            ORDER BY expenses.expense_date, expenses.id',
            ['user_id' => $user_id]
        );
    }

    public function get_by_id_for_user($id, $user_id)
    {
        return $this->query_unique(
            'SELECT expenses.* FROM expenses
            INNER JOIN trips ON trips.id = expenses.trip_id
            WHERE expenses.id = :id AND trips.user_id = :user_id',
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