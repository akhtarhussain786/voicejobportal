<?php
declare(strict_types=1);

namespace App\Core;

class Router {
    private array $routes = [];
    private string $basePath = '';

    public function __construct(string $basePath = '') {
        $this->basePath = rtrim($basePath, '/');
    }

    public function add(string $method, string $path, callable|array $handler, array $middlewares = []): void {
        $cleanPath = '/' . trim($path, '/');
        $this->routes[] = [
            'method'      => strtoupper($method),
            'path'        => $cleanPath,
            'handler'     => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function get(string $path, callable|array $handler, array $middlewares = []): void {
        $this->add('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, callable|array $handler, array $middlewares = []): void {
        $this->add('POST', $path, $handler, $middlewares);
    }

    public function put(string $path, callable|array $handler, array $middlewares = []): void {
        $this->add('PUT', $path, $handler, $middlewares);
    }

    public function delete(string $path, callable|array $handler, array $middlewares = []): void {
        $this->add('DELETE', $path, $handler, $middlewares);
    }

    public function options(string $path, callable|array $handler): void {
        $this->add('OPTIONS', $path, $handler);
    }

    public function dispatch(Request $request): void {
        $requestMethod = $request->getMethod();
        $requestUri = $request->getUri();

        // Handle CORS Preflight OPTIONS requests universally
        if ($requestMethod === 'OPTIONS') {
            $config = require dirname(__DIR__) . '/config/config.php';
            Response::sendCORSHeaders($config['cors'] ?? []);
            http_response_code(204);
            exit;
        }

        // Normalize URI by stripping base path
        $path = $this->normalizePath($requestUri);

        $allowedMethodsForPath = [];

        foreach ($this->routes as $route) {
            $pattern = $this->compileRouteRegex($route['path']);
            if (preg_match($pattern, $path, $matches)) {
                $allowedMethodsForPath[] = $route['method'];

                if ($route['method'] === $requestMethod) {
                    // Extract named route parameters
                    $params = array_filter($matches, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);

                    // Execute middlewares if any
                    foreach ($route['middlewares'] as $middleware) {
                        if (is_callable($middleware)) {
                            $middleware($request);
                        }
                    }

                    // Call the controller action
                    $handler = $route['handler'];
                    if (is_array($handler) && count($handler) === 2) {
                        [$class, $action] = $handler;
                        $controller = new $class();
                        $controller->$action($request, ...array_values($params));
                        return;
                    } elseif (is_callable($handler)) {
                        $handler($request, ...array_values($params));
                        return;
                    }
                }
            }
        }

        if (!empty($allowedMethodsForPath)) {
            Response::error("Method {$requestMethod} not allowed for {$path}. Allowed: " . implode(', ', array_unique($allowedMethodsForPath)), 405);
            return;
        }

        Response::error("Endpoint not found: {$requestMethod} {$path}", 404);
    }

    private function normalizePath(string $uri): string {
        $uri = '/' . trim($uri, '/');

        // Check configured base path
        if (!empty($this->basePath)) {
            $base = '/' . trim($this->basePath, '/');
            if (str_starts_with($uri, $base)) {
                $uri = substr($uri, strlen($base));
            }
        }

        // Also handle common prefix variations: /backend/api/v1 or /api/v1
        $prefixes = ['/backend/api/v1', '/api/v1', '/backend/api', '/api'];
        foreach ($prefixes as $prefix) {
            if (str_starts_with($uri, $prefix)) {
                $uri = substr($uri, strlen($prefix));
                break;
            }
        }

        $clean = '/' . trim($uri, '/');
        // Handle root of api
        return $clean === '//' ? '/' : $clean;
    }

    private function compileRouteRegex(string $routePath): string {
        // Replace {param} with named regex capture groups (?P<param>[^/]+)
        $pattern = preg_replace('/\{([a-zA-Z0-9_]+)\}/', '(?P<$1>[^/]+)', $routePath);
        return '#^' . $pattern . '$#';
    }
}
