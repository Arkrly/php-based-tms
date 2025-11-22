<?php

declare(strict_types=1);

namespace App;

class Router
{
    /**
     * @var array<int, array{method:string, pattern:string, handler:callable}>
     */
    private array $routes = [];

    public function get(string $pattern, callable $handler): void
    {
        $this->register('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->register('POST', $pattern, $handler);
    }

    public function put(string $pattern, callable $handler): void
    {
        $this->register('PUT', $pattern, $handler);
    }

    public function patch(string $pattern, callable $handler): void
    {
        $this->register('PATCH', $pattern, $handler);
    }

    public function delete(string $pattern, callable $handler): void
    {
        $this->register('DELETE', $pattern, $handler);
    }

    private function register(string $method, string $pattern, callable $handler): void
    {
        $regex = $this->toRegex($pattern);
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'regex' => $regex,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['regex'], $path, $matches)) {
                $params = array_filter(
                    $matches,
                    static fn ($key) => !is_int($key),
                    ARRAY_FILTER_USE_KEY
                );

                ($route['handler'])($params);
                return;
            }
        }

        Response::json([
            'message' => 'Route not found',
        ], 404);
    }

    private function toRegex(string $pattern): string
    {
        $escaped = preg_replace('#\/#', '\\/', $pattern);
        $regex = preg_replace('#\{([a-zA-Z_][a-zA-Z0-9_-]*)\}#', '(?P<$1>[^/]+)', $escaped ?? $pattern);

        return '#^' . $regex . '$#';
    }
}
