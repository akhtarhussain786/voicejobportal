<?php
declare(strict_types=1);

namespace App\Core;

class Response {
    public static bool $exitOnResponse = true;
    public static ?array $lastResponse = null;
    public static int $lastStatusCode = 200;

    public static function sendCORSHeaders(array $config = []): void {
        if (headers_sent()) {
            return;
        }

        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        $allowedOrigin = $config['origins'] ?? '*';

        header("Access-Control-Allow-Origin: " . ($allowedOrigin === '*' ? '*' : $origin));
        header("Access-Control-Allow-Methods: " . ($config['methods'] ?? 'GET,POST,PUT,DELETE,OPTIONS'));
        header("Access-Control-Allow-Headers: " . ($config['headers'] ?? 'Content-Type,Authorization,X-Requested-With'));
        header("Access-Control-Allow-Credentials: true");
        header("Access-Control-Max-Age: 86400");
    }

    public static function json(
        mixed $data = null,
        int $statusCode = 200,
        string $message = 'Success',
        string $status = 'success'
    ): void {
        if (!headers_sent()) {
            $config = require dirname(__DIR__) . '/config/config.php';
            self::sendCORSHeaders($config['cors'] ?? []);
            header('Content-Type: application/json; charset=utf-8');
            http_response_code($statusCode);
        }

        $payload = [
            'status'  => $status,
            'message' => $message,
            'data'    => $data,
        ];

        self::$lastResponse = $payload;
        self::$lastStatusCode = $statusCode;

        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (self::$exitOnResponse) {
            exit;
        }
    }

    public static function success(mixed $data = null, string $message = 'Success', int $statusCode = 200): void {
        self::json($data, $statusCode, $message, 'success');
    }

    public static function error(string $message = 'An error occurred', int $statusCode = 400, mixed $data = null): void {
        self::json($data, $statusCode, $message, 'error');
    }
}
