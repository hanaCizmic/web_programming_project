<?php
require_once __DIR__ . '/../services/AuthService.php';

use flight\Engine;

class JwtAuthenticationMiddleware
{
    private $app;
    private $authService;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->authService = new AuthService();
    }

    public function before(array $params)
    {
        $authorization = trim($this->app->request()->getHeader('Authorization'));
        if (!preg_match('/^Bearer\s+(\S+)$/i', $authorization, $matches)) {
            $this->unauthorized();
        }

        $user = $this->authService->authenticateToken($matches[1]);

        if ($user === null) {
            $this->unauthorized();
        }

        $this->app->set('auth.user', $user);
        $this->app->set('request.log_user', [
            'id' => (int) $user['id'],
            'role' => $user['role']
        ]);
    }

    public function after(array $params)
    {
        $user = $this->app->get('auth.user');
        if (is_array($user) && isset($user['id'], $user['role'])) {
            $this->app->set('request.log_user', [
                'id' => (int) $user['id'],
                'role' => $user['role']
            ]);
        }
        $this->app->clear('auth.user');
    }

    private function unauthorized()
    {
        $this->app->jsonHalt(['error' => 'A valid bearer token is required.'], 401);
    }
}
