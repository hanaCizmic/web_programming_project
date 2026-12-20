<?php

class AppLogger
{
    private $directory;

    private $allowedContext = [
        'method',
        'route',
        'status',
        'execution_time_ms',
        'user_id',
        'user_role',
        'exception_type',
        'failure_type',
        'provider',
        'provider_http_status'
    ];

    public function __construct($directory = null)
    {
        $this->directory = $directory === null
            ? dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'logs'
            : $directory;
    }

    public function info($event, array $context = [])
    {
        $this->write('info.log', 'info', $event, $context);
    }

    public function error($event, array $context = [])
    {
        $this->write('error.log', 'error', $event, $context);
    }

    private function write($fileName, $level, $event, array $context)
    {
        if (!is_dir($this->directory)
            && !@mkdir($this->directory, 0750, true)
            && !is_dir($this->directory)
        ) {
            error_log('TripMate logger could not create the log directory.');
            return;
        }

        $entry = [
            'timestamp' => date(DATE_ATOM),
            'level' => $level,
            'event' => $this->safeEvent($event),
            'context' => $this->safeContext($context)
        ];
        $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($line === false) {
            error_log('TripMate logger could not encode a log entry.');
            return;
        }

        $path = $this->directory . DIRECTORY_SEPARATOR . $fileName;
        if (@file_put_contents($path, $line . PHP_EOL, FILE_APPEND | LOCK_EX) === false) {
            error_log('TripMate logger could not write a log entry.');
            return;
        }

        @chmod($path, 0600);
    }

    private function safeEvent($event)
    {
        if (!is_string($event)) {
            return 'application_event';
        }

        $event = strtolower($event);
        return preg_match('/^[a-z0-9._-]{1,80}$/', $event) ? $event : 'application_event';
    }

    private function safeContext(array $context)
    {
        $safe = [];
        foreach ($this->allowedContext as $key) {
            if (!array_key_exists($key, $context)) {
                continue;
            }

            $value = $context[$key];
            if (!is_scalar($value) && $value !== null) {
                continue;
            }
            if (is_string($value) && strlen($value) > 256) {
                continue;
            }

            $safe[$key] = $value;
        }

        return $safe;
    }
}
