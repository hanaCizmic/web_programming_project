<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/AppLogger.php';
require_once __DIR__ . '/RequestLoggingMiddleware.php';
require_once __DIR__ . '/ErrorHandlingMiddleware.php';

use flight\Engine;

function logging_test_check($condition, $message)
{
    if (!$condition) {
        throw new RuntimeException('TEST FAILED: ' . $message);
    }

    echo '[PASS] ' . $message . PHP_EOL;
}

function run_logging_request($logger, $status)
{
    $app = new Engine();
    (new RequestLoggingMiddleware($logger))->register($app);
    (new ErrorHandlingMiddleware($logger))->register($app);
    $app->route('GET /logging-test', function () use ($app, $status) {
        $app->set('request.log_user', ['id' => 42, 'role' => 'user']);
        $app->response()->status($status)->write('{"ok":true}');
    });

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/logging-test?token=never-log-this';
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
    $_SERVER['HTTP_HOST'] = 'localhost';

    ob_start();
    $app->start();
    ob_end_clean();
    return $app->response()->status();
}

if (isset($argv[1]) && $argv[1] === '--exception-worker') {
    $logger = new AppLogger($argv[2]);
    $app = new Engine();
    (new RequestLoggingMiddleware($logger))->register($app);
    (new ErrorHandlingMiddleware($logger))->register($app);
    $app->route('GET /exception-test', function () {
        throw new PDOException('SQL_SECRET /server/private/path');
    });

    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['REQUEST_URI'] = '/exception-test';
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['SERVER_PROTOCOL'] = 'HTTP/1.1';
    $_SERVER['HTTP_HOST'] = 'localhost';
    $app->start();
    exit(10);
}

$logDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR
    . 'tripmate-logging-' . bin2hex(random_bytes(6));

try {
    $logger = new AppLogger($logDirectory);
    $logger->info('logger_safety_test', [
        'user_id' => 42,
        'password' => 'DO_NOT_LOG_PASSWORD',
        'access_token' => 'DO_NOT_LOG_TOKEN'
    ]);
    logging_test_check(is_dir($logDirectory), 'Log directory is created automatically');

    logging_test_check(
        run_logging_request($logger, 201) === 201,
        'Request middleware preserves the final response status'
    );
    $infoLog = file_get_contents($logDirectory . DIRECTORY_SEPARATOR . 'info.log');
    logging_test_check(
        strpos($infoLog, '"method":"GET"') !== false
            && strpos($infoLog, '"route":"/logging-test"') !== false
            && strpos($infoLog, '"status":201') !== false
            && strpos($infoLog, '"execution_time_ms":') !== false
            && strpos($infoLog, '"user_id":42') !== false
            && strpos($infoLog, '"user_role":"user"') !== false,
        'Request log includes route, status, duration, and actor context'
    );
    logging_test_check(
        strpos($infoLog, 'DO_NOT_LOG_PASSWORD') === false
            && strpos($infoLog, 'DO_NOT_LOG_TOKEN') === false
            && strpos($infoLog, 'never-log-this') === false,
        'Request logs exclude passwords, tokens, and query values'
    );

    logging_test_check(
        run_logging_request($logger, 403) === 403,
        'Request middleware preserves authorization failure status'
    );
    $errorLog = file_get_contents($logDirectory . DIRECTORY_SEPARATOR . 'error.log');
    logging_test_check(
        strpos($errorLog, '"event":"authorization_rejected"') !== false,
        'HTTP 403 responses are logged as authorization rejections'
    );
    logging_test_check(
        run_logging_request($logger, 401) === 401,
        'Request middleware preserves authentication failure status'
    );
    $errorLog = file_get_contents($logDirectory . DIRECTORY_SEPARATOR . 'error.log');
    logging_test_check(
        strpos($errorLog, '"event":"authentication_rejected"') !== false,
        'HTTP 401 responses are logged as authentication rejections'
    );

    $errorApp = new Engine();
    (new ErrorHandlingMiddleware($logger))->register($errorApp);
    ob_start();
    $errorApp->error(new PDOException('SQL_SECRET /server/private/path'));
    $errorBody = ob_get_clean();
    logging_test_check(
        $errorApp->response()->status() === 500
            && $errorBody === '{"error":"Internal server error."}',
        'Unhandled database exceptions return a safe JSON response'
    );
    $errorLog = file_get_contents($logDirectory . DIRECTORY_SEPARATOR . 'error.log');
    logging_test_check(
        strpos($errorLog, '"event":"database_failure"') !== false
            && strpos($errorLog, '"exception_type":"PDOException"') !== false
            && strpos($errorLog, 'SQL_SECRET') === false
            && strpos($errorLog, '/server/private/path') === false,
        'Database errors are logged without SQL details or server paths'
    );

    $worker = proc_open(
        [PHP_BINARY, __FILE__, '--exception-worker', $logDirectory],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w']
        ],
        $pipes,
        null,
        null,
        ['bypass_shell' => true]
    );
    if (!is_resource($worker)) {
        throw new RuntimeException('Could not start the unhandled-exception test worker.');
    }
    fclose($pipes[0]);
    $workerOutput = stream_get_contents($pipes[1]);
    $workerError = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $workerExit = proc_close($worker);
    $infoLog = file_get_contents($logDirectory . DIRECTORY_SEPARATOR . 'info.log');
    $errorLog = file_get_contents($logDirectory . DIRECTORY_SEPARATOR . 'error.log');
    logging_test_check(
        $workerExit === 0
            && trim($workerOutput) === '{"error":"Internal server error."}'
            && $workerError === '',
        'Flight exception lifecycle returns only the safe JSON error'
    );
    logging_test_check(
        strpos($infoLog, '"route":"/exception-test"') !== false
            && strpos($infoLog, '"status":500') !== false
            && strpos($errorLog, 'SQL_SECRET') === false,
        'Unhandled exceptions produce request and sanitized error logs'
    );

    echo 'All logging tests passed.' . PHP_EOL;
} finally {
    foreach (['info.log', 'error.log'] as $fileName) {
        $path = $logDirectory . DIRECTORY_SEPARATOR . $fileName;
        if (is_file($path)) {
            unlink($path);
        }
    }
    if (is_dir($logDirectory)) {
        rmdir($logDirectory);
    }
}
