<?php
require_once __DIR__ . '/AppLogger.php';

use flight\Engine;
use flight\net\Route;

class ErrorHandlingMiddleware
{
    private $logger;

    public function __construct(AppLogger $logger = null)
    {
        $this->logger = $logger === null ? new AppLogger() : $logger;
    }

    public function register(Engine $app)
    {
        $app->set('flight.debug', false);
        $app->set('flight.log_errors', false);

        $app->map('error', function (Throwable $exception) use ($app) {
            $this->logger->error(
                $exception instanceof PDOException ? 'database_failure' : 'unhandled_exception',
                ['exception_type' => get_class($exception)]
            );
            $this->sendJson($app, 500, 'Internal server error.');
        });

        $app->map('notFound', function () use ($app) {
            $this->sendJson($app, 404, 'Resource not found.');
        });

        $app->map('methodNotFound', function (Route $route) use ($app) {
            $app->response()->header('Allow', implode(', ', $route->methods));
            $this->sendJson($app, 405, 'Method not allowed.');
        });
    }

    private function sendJson(Engine $app, $status, $message)
    {
        $response = $app->response();
        $response->clearBody()
            ->status($status)
            ->header('Content-Type', 'application/json; charset=utf-8')
            ->write(json_encode(['error' => $message], JSON_UNESCAPED_SLASHES))
            ->send();
    }
}
