<?php
class RoleAuthorizationMiddleware
{
    private $allowedRoles;

    public function __construct(array $allowedRoles)
    {
        if (count($allowedRoles) === 0) {
            throw new InvalidArgumentException('At least one allowed role must be specified.');
        }

        $this->allowedRoles = $allowedRoles;
    }

    public function before(array $params)
    {
        $user = Flight::get('auth.user');
        if (!is_array($user)) {
            Flight::jsonHalt(['error' => 'Authentication is required.'], 401);
        }

        if (!isset($user['role']) || !in_array($user['role'], $this->allowedRoles, true)) {
            Flight::jsonHalt(['error' => 'You do not have permission to access this resource.'], 403);
        }
    }
}
