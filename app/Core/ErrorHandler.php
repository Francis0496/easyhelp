<?php

declare(strict_types=1);

namespace EasyHelp\Core;

use ErrorException;
use Throwable;

final class ErrorHandler
{
    private static bool $debug = false;

    public static function register(bool $debug, string $logDirectory): void
    {
        self::$debug = $debug;

        if (!is_dir($logDirectory) && !mkdir($logDirectory, 0775, true) && !is_dir($logDirectory)) {
            throw new ErrorException('Unable to create the application log directory.');
        }

        ini_set('display_errors', '0');
        ini_set('log_errors', '1');
        ini_set('error_log', $logDirectory . '/application.log');

        set_error_handler(static function (
            int $severity,
            string $message,
            string $file,
            int $line
        ): bool {
            if (!(error_reporting() & $severity)) {
                return false;
            }

            throw new ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler([self::class, 'render']);
    }

    public static function render(Throwable $exception): void
    {
        error_log(sprintf(
            "%s: %s in %s:%d\n%s",
            $exception::class,
            $exception->getMessage(),
            $exception->getFile(),
            $exception->getLine(),
            $exception->getTraceAsString()
        ));

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }

        $message = self::$debug
            ? $exception->getMessage()
            : 'An unexpected error occurred. Please try again later.';

        echo View::render('errors/500', [
            'title' => 'System error',
            'message' => $message,
        ], 'layouts/guest');
    }
}

