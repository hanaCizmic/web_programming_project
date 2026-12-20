<?php
require_once __DIR__ . '/AppLogger.php';

use flight\Engine;

class RequestLoggingMiddleware
{
    private $logger;
    private $startedAt;
    private $logged = false;

    public function __construct(AppLogger $logger = null)
    {
        $this->logger = $logger === null ? new AppLogger() : $logger;
    }

    public function register(Engine $app)
    {
        $app->before('start', function () use ($app) {
            $this->startedAt = microtime(true);
            $this->logged = false;
            $app->clear('auth.user');
            $app->clear('request.log_user');

            register_shutdown_function(function () use ($app) {
                $this->logRequest($app);
            });
        });

        $app->after('start', function () use ($app) {
            $this->logRequest($app);
        });
    }

    private function logRequest(Engine $app)
    {
        if ($this->logged) {
            return;
        }
        $this->logged = true;

        $request = $app->request();
        $route = $app->router()->executedRoute;
        $routeName = $route === null ? 'unmatched' : $route->pattern;
        $status = (int) $app->response()->status();
        $user = $app->get('request.log_user');
        if (!is_array($user)) {
            $user = $app->get('auth.user');
        }

        $context = [
            'method' => strtoupper($request->method),
            'route' => $routeName,
            'status' => $status,
            'execution_time_ms' => round((microtime(true) - $this->startedAt) * 1000, 3)
        ];
        if (is_array($user) && isset($user['id'], $user['role'])) {
            $context['user_id'] = (int) $user['id'];
            $context['user_role'] = $user['role'];
        }

        $this->logger->info('request_completed', $context);
        if ($status === 401) {
            $this->logger->error('authentication_rejected', $context);
        } elseif ($status === 403) {
            $this->logger->error('authorization_rejected', $context);
        } elseif ($status >= 400) {
            $this->logger->error('http_request_failed', $context);
        }

        $app->clear('request.log_user');
    }
}
