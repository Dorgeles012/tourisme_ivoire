<?php
declare(strict_types=1);

/**
 * Router - Simple PHP API router with parameter support and middleware chains.
 */
class Router
{
    private array $routes = [];
    private string $groupPrefix = '';
    private array $groupMiddlewares = [];

    public function get(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    public function put(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middlewares);
    }

    public function delete(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middlewares);
    }

    public function group(string $prefix, array $middlewares, callable $callback): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddlewares = $this->groupMiddlewares;
        $this->groupPrefix = $previousPrefix . $prefix;
        $this->groupMiddlewares = array_merge($previousMiddlewares, $middlewares);
        $callback($this);
        $this->groupPrefix = $previousPrefix;
        $this->groupMiddlewares = $previousMiddlewares;
    }

    private function addRoute(string $method, string $path, callable|array $handler, array $middlewares): void
    {
        $fullPath = $this->groupPrefix . $path;
        $allMiddlewares = array_merge($this->groupMiddlewares, $middlewares);
        $this->routes[] = [
            'method' => $method,
            'path' => $fullPath,
            'handler' => $handler,
            'middlewares' => $allMiddlewares,
            'pattern' => $this->pathToPattern($fullPath),
        ];
    }

    private function pathToPattern(string $path): string
    {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    public function dispatch(string $method, string $uri): void
    {
        // Remove query string
        $uri = strtok($uri, '?') ?: $uri;
        $uri = rtrim($uri, '/');
        if ($uri === '') $uri = '/';

        // Handle OPTIONS preflight
        if ($method === 'OPTIONS') {
            http_response_code(200);
            exit;
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            if (preg_match($route['pattern'], $uri, $matches)) {
                // Extract named parameters
                $params = array_filter($matches, fn($key) => is_string($key), ARRAY_FILTER_USE_KEY);
                $GLOBALS['route_params'] = $params;

                // Execute middlewares
                foreach ($route['middlewares'] as $middleware) {
                    if (is_callable($middleware)) {
                        $middleware();
                    } elseif (is_string($middleware) && method_exists($middleware, 'handle')) {
                        $middleware::handle();
                    }
                }

                // Execute handler
                $handler = $route['handler'];
                if (is_array($handler) && count($handler) === 2) {
                    [$class, $methodName] = $handler;
                    if (is_string($class)) {
                        $instance = new $class();
                        $instance->$methodName($params);
                    } else {
                        $class->$methodName($params);
                    }
                } elseif (is_callable($handler)) {
                    $handler($params);
                }
                return;
            }
        }

        // No route matched
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Route not found.',
            'error_code' => 'NOT_FOUND'
        ]);
    }
}

/**
 * Helper to get route parameter
 */
function route_param(string $name, mixed $default = null): mixed
{
    return $GLOBALS['route_params'][$name] ?? $default;
}

/**
 * Helper to get query parameter
 */
function query_param(string $name, mixed $default = null): mixed
{
    return $_GET[$name] ?? $default;
}

/**
 * Helper to get request body as array
 */
function request_body(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($contentType, 'application/json')) {
        $body = json_decode(file_get_contents('php://input'), true);
        return is_array($body) ? $body : [];
    }
    return $_POST;
}

