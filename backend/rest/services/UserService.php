<?php
require_once __DIR__ . '/../dao/UserDao.php';
require_once __DIR__ . '/BaseService.php';
require_once __DIR__ . '/../middleware/AppLogger.php';

class UserService extends BaseService
{
    public function __construct()
    {
        parent::__construct(new UserDao());
    }

    public function authenticateCredentials($email, $password)
    {
        if (!is_string($email)) {
            throw new InvalidArgumentException('email must be a string.');
        }

        $email = trim($email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('email must be a valid email address.');
        }
        if (!is_string($password)) {
            throw new InvalidArgumentException('password must be a string.');
        }

        $record = $this->dao->get_by_email($email);
        if ($record === null) {
            return null;
        }
        if (!isset($record['password_hash']) || !is_string($record['password_hash'])) {
            throw new RuntimeException('Stored password hash is invalid.');
        }
        if (!password_verify($password, $record['password_hash'])) {
            return null;
        }

        return $this->formatRecord($record);
    }

    public function getByIdForAuthentication($id)
    {
        $record = $this->dao->get_by_id($this->positiveInteger($id, 'id'));
        return $record === null ? null : $this->formatRecord($record);
    }

    public function register($payload)
    {
        $values = $this->validatePayload($payload, true);
        $created = $this->dao->add($values);
        $record = $this->dao->get_by_id($created['id']);
        $user = $this->formatRecord($record === null ? $created : $record);
        (new AppLogger())->info('registration_succeeded', [
            'user_id' => (int) $user['id'],
            'user_role' => $user['role']
        ]);
        return $user;
    }

    protected function validatePayload($payload, $creating, $existing = null, $actor = null)
    {
        $allowed = ['name', 'email', 'password'];
        if (is_array($actor) && isset($actor['role']) && $actor['role'] === 'admin') {
            $allowed[] = 'role';
        }

        $payload = $this->assertFields(
            $payload,
            $allowed,
            ['name', 'email', 'password'],
            $creating
        );

        if (array_key_exists('name', $payload)) {
            $payload['name'] = $this->requiredString($payload['name'], 'name', 100);
        }

        if (array_key_exists('email', $payload)) {
            $payload['email'] = $this->requiredString($payload['email'], 'email', 150);
            if (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('email must be a valid email address.');
            }

            $duplicate = $this->dao->get_by_email($payload['email']);
            if ($duplicate !== null && ($existing === null || (int) $duplicate['id'] !== (int) $existing['id'])) {
                throw new InvalidArgumentException('email is already in use.');
            }
        }

        if (array_key_exists('password', $payload)) {
            $password = $payload['password'];
            if (!is_string($password) || strlen($password) < 8) {
                throw new InvalidArgumentException('password must be at least 8 characters long.');
            }

            $payload['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            unset($payload['password']);
        }

        if (array_key_exists('role', $payload)
            && !in_array($payload['role'], ['user', 'admin'], true)
        ) {
            throw new InvalidArgumentException('role must be user or admin.');
        }

        return $payload;
    }

    protected function formatRecord(array $record)
    {
        unset($record['password_hash']);
        return $record;
    }
}
