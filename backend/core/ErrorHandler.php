<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;
use ErrorException;

class ErrorHandler {
    private static bool $registered = false;
    private static bool $debug = true;

    public static function register(bool $debug = true): void {
        if (self::$registered) {
            return;
        }

        self::$debug = $debug;
        self::$registered = true;

        error_reporting(E_ALL);
        ini_set('display_errors', '0'); // suppress raw HTML error output

        set_error_handler([self::class, 'handleError']);
        set_exception_handler([self::class, 'handleException']);
        register_shutdown_function([self::class, 'handleShutdown']);
    }

    public static function handleError(int $severity, string $message, string $file, int $line): bool {
        if (!(error_reporting() & $severity)) {
            return false;
        }
        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public static function handleException(Throwable $e): void {
        $statusCode = (int)$e->getCode();
        if ($statusCode < 100 || $statusCode > 599) {
            $statusCode = 500;
        }

        $message = $e->getMessage();
        if (!self::$debug && $statusCode === 500) {
            $message = 'Internal server error occurred. Please try again later.';
        }

        $debugData = null;
        if (self::$debug) {
            $debugData = [
                'exception' => get_class($e),
                'file'      => $e->getFile(),
                'line'      => $e->getLine(),
                'trace'     => explode("\n", $e->getTraceAsString()),
            ];
        }

        error_log(sprintf("[%s] %s in %s:%d", get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));

        Response::error($message, $statusCode, $debugData);
    }

    public static function handleShutdown(): void {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE])) {
            $message = self::$debug ? "Fatal Error: {$error['message']} in {$error['file']}:{$error['line']}" : "Critical server error.";
            Response::error($message, 500);
        }
    }
}
