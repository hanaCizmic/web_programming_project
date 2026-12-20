<?php
if (PHP_SAPI === 'cli-server') {
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (in_array($requestPath, ['/docs/swagger-ui.html', '/docs/openapi.yaml'], true)) {
        return false;
    }
}

$allowedCorsOrigins = [
    'http://127.0.0.1:5500',
    'http://localhost:5500',
    'http://127.0.0.1',
    'http://localhost',
];
$requestOrigin = $_SERVER['HTTP_ORIGIN'] ?? '';
$corsOriginAllowed = in_array($requestOrigin, $allowedCorsOrigins, true);

if ($corsOriginAllowed) {
    header('Access-Control-Allow-Origin: ' . $requestOrigin);
    header('Vary: Origin');
    header('Access-Control-Allow-Headers: Accept, Authorization, Content-Type');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    header('Access-Control-Max-Age: 86400');
}

if ($corsOriginAllowed && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/routes/index.php';

Flight::start();
