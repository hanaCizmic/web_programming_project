<?php
require_once __DIR__ . '/BaseDao.php';

class UserDao extends BaseDao
{
    public function __construct()
    {
        parent::__construct('users', ['name', 'email', 'password_hash', 'role']);
    }

    public function get_by_email($email)
    {
        return $this->query_unique(
            'SELECT * FROM users WHERE email = :email',
            ['email' => $email]
        );
    }

    public function get_all_for_user($user_id)
    {
        return $this->query(
            'SELECT * FROM users WHERE id = :user_id ORDER BY id',
            ['user_id' => $user_id]
        );
    }

    public function get_by_id_for_user($id, $user_id)
    {
        return $this->query_unique(
            'SELECT * FROM users WHERE id = :id AND id = :user_id',
            ['id' => $id, 'user_id' => $user_id]
        );
    }

    public function add_for_user($entity, $user_id)
    {
        return null;
    }

    public function update_for_user($entity, $id, $user_id)
    {
        if (array_key_exists('role', $entity)) {
            throw new InvalidArgumentException('Regular users cannot change roles.');
        }

        return $this->update_where($entity, $id, 'id = :owner_id', ['owner_id' => $user_id]);
    }

    public function delete_for_user($id, $user_id)
    {
        return $this->delete_where($id, 'id = :owner_id', ['owner_id' => $user_id]);
    }
}