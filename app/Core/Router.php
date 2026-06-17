<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    /** @var array<int,array<string,mixed>> */
    protected array $routes = [];
    protected array $groupMiddleware = [];

    public function get(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function any(array $methods, string $path, array|callable $handler, array $middleware = []): void
    {
        foreach ($methods as $m) {
            $this->add($m, $path, $handler, $middleware);
        }
    }

    public function group(array $middleware, callable $callback): void
    {
        $previous = $this->groupMiddleware;
        $this->groupMiddleware = array_merge($previous, $middleware);
        $callback($this);
        $this->groupMiddleware = $previous;
    }

    protected function add(string $method, string $path, array|callable $handler, array $middleware): void
    {
        $path = '/' . trim($path, '/');
        if ($path === '/') {
            $path = '/';
        }
        $pattern = preg_replace('#\{([a-zA-Z_]+)\}#', '(?P<$1>[^/]+)', $path);
        $pattern = '#^' . $pattern . '$#';

        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'handler' => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }

    public function dispatch(Request $request): void
    {
        $uri = $request->uri();
        $method = $request->method();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['pattern'], $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // Run middleware
                foreach ($route['middleware'] as $mw) {
                    Middleware::run($mw, $request);
                }

                $this->call($route['handler'], $params, $request);
                return;
            }
        }

        Response::abort(404, 'The page you requested could not be found.');
    }

    protected function call(array|callable $handler, array $params, Request $request): void
    {
        if (is_callable($handler)) {
            $handler($request, $params);
            return;
        }

        [$class, $action] = $handler;
        $controller = new $class();
        $controller->setRequest($request);
        call_user_func_array([$controller, $action], array_values($params));
    }
}
