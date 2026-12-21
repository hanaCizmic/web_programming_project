<?php
require_once __DIR__ . '/../middleware/AppLogger.php';
require_once __DIR__ . '/../middleware/RequestLoggingMiddleware.php';
require_once __DIR__ . '/../middleware/ErrorHandlingMiddleware.php';

$app = Flight::app();
$logger = new AppLogger();
(new RequestLoggingMiddleware($logger))->register($app);
(new ErrorHandlingMiddleware($logger))->register($app);

require_once __DIR__ . '/auth.php';


require_once __DIR__ . '/../middleware/JwtAuthenticationMiddleware.php';
require_once __DIR__ . '/../middleware/RoleAuthorizationMiddleware.php';

Flight::group('', function () {
    require_once __DIR__ . '/users.php';
}, [
    JwtAuthenticationMiddleware::class,
    new RoleAuthorizationMiddleware(['admin'])
]);

Flight::group('', function () {
    require_once __DIR__ . '/trips.php';
    require_once __DIR__ . '/destinations.php';
    require_once __DIR__ . '/activities.php';
    require_once __DIR__ . '/expenses.php';
    require_once __DIR__ . '/packing_items.php';
    require_once __DIR__ . '/weather.php';
}, [JwtAuthenticationMiddleware::class]);