<?php
declare(strict_types=1);

namespace App\Core;

class Request {
    private string $method;
    private string $uri;
    private array $queryParams = [];
    private array $body = [];
    private array $files = [];
    private array $headers = [];
    private ?array $user = null;

    public function __construct() {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        // Support PUT / DELETE method overrides via header or _method param
        $override = $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'] ?? $_POST['_method'] ?? null;
        if ($override && in_array(strtoupper($override), ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'])) {
            $this->method = strtoupper($override);
        }

        $this->uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $this->queryParams = $_GET;
        $this->files = $_FILES;
        $this->headers = $this->extractHeaders();
        $this->parseBody();
    }

    public static function createMock(
        string $method,
        string $uri,
        array $body = [],
        array $headers = [],
        array $files = []
    ): self {
        $req = new self();
        $req->method = strtoupper($method);
        $req->uri = parse_url($uri, PHP_URL_PATH) ?: '/';
        parse_str(parse_url($uri, PHP_URL_QUERY) ?: '', $query);
        $req->queryParams = $query;
        $req->body = $body;
        $req->files = $files;
        $req->headers = [];
        foreach ($headers as $k => $v) {
            $req->headers[strtolower($k)] = (string)$v;
        }
        return $req;
    }

    private function extractHeaders(): array {
        $headers = [];
        if (function_exists('getallheaders')) {
            $all = getallheaders();
            if (is_array($all)) {
                foreach ($all as $name => $value) {
                    $headers[strtolower((string)$name)] = (string)$value;
                }
            }
        }

        // Fallback for FastCGI / Nginx / Apache where getallheaders might miss Authorization
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$headerName] = (string)$value;
            } elseif (in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'])) {
                $headerName = strtolower(str_replace('_', '-', $key));
                $headers[$headerName] = (string)$value;
            }
        }

        return $headers;
    }

    private function parseBody(): void {
        $contentType = $this->header('content-type', '');

        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if (!empty($raw)) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $this->body = $decoded;
                }
            }
        } elseif ($this->method === 'POST') {
            $this->body = $_POST;
        } elseif (in_array($this->method, ['PUT', 'PATCH', 'DELETE'])) {
            // For PUT / PATCH requests with application/x-www-form-urlencoded
            $raw = file_get_contents('php://input');
            if (!empty($raw)) {
                parse_str($raw, $parsed);
                if (is_array($parsed)) {
                    $this->body = $parsed;
                }
            }
        }
    }

    public function getMethod(): string {
        return $this->method;
    }

    public function getUri(): string {
        return $this->uri;
    }

    public function get(string $key, mixed $default = null): mixed {
        return $this->queryParams[$key] ?? $default;
    }

    public function getQueryParams(): array {
        return $this->queryParams;
    }

    public function post(string $key, mixed $default = null): mixed {
        return $this->body[$key] ?? $default;
    }

    public function input(string $key, mixed $default = null): mixed {
        return $this->body[$key] ?? $this->queryParams[$key] ?? $default;
    }

    public function all(): array {
        return array_merge($this->queryParams, $this->body);
    }

    public function body(): array {
        return $this->body;
    }

    public function header(string $key, ?string $default = null): ?string {
        return $this->headers[strtolower($key)] ?? $default;
    }

    public function bearerToken(): ?string {
        $auth = $this->header('authorization');
        if (!$auth) {
            // Also check REDIRECT_HTTP_AUTHORIZATION (Apache rewrite environment)
            $auth = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        }

        if ($auth && preg_match('/Bearer\s+(\S+)/i', $auth, $matches)) {
            return $matches[1];
        }

        return null;
    }

    public function file(string $key): ?array {
        return $this->files[$key] ?? null;
    }

    public function setUser(array $user): void {
        $this->user = $user;
    }

    public function getUser(): ?array {
        return $this->user;
    }

    public function getUserId(): ?int {
        return isset($this->user['id']) ? (int)$this->user['id'] : null;
    }

    public function getUserRole(): ?string {
        return $this->user['role'] ?? null;
    }

    public function ip(): string {
        return $_SERVER['HTTP_CF_CONNECTING_IP']
            ?? $_SERVER['HTTP_X_FORWARDED_FOR']
            ?? $_SERVER['REMOTE_ADDR']
            ?? '127.0.0.1';
    }

    public function userAgent(): string {
        return $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    }
}
