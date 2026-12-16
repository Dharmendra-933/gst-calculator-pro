<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Centralized router. Routes map METHOD + path pattern to [Controller, method]
 * with a middleware stack. Patterns support {name} (digits for *id names).
 */
final class Router
{
    private array $routes = [];
    private array $groupStack = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function put(string $path, array $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    public function delete(string $path, array $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    /** Group routes under a prefix and shared middleware. */
    public function group(string $prefix, array $middleware, callable $define): void
    {
        $this->groupStack[] = ['prefix' => $prefix, 'middleware' => $middleware];
        $define($this);
        array_pop($this->groupStack);
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $prefix = '';
        $mw = [];
        foreach ($this->groupStack as $g) {
            $prefix .= $g['prefix'];
            $mw = array_merge($mw, $g['middleware']);
        }
        $full = '/' . trim($prefix . $path, '/');
        $regex = preg_replace_callback('/\{([a-z_]+)\}/', static function (array $m): string {
            $p = str_ends_with($m[1], 'id') ? '\d+' : '[^/]+';
            return '(?P<' . $m[1] . '>' . $p . ')';
        }, $full);
        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'middleware' => array_merge($mw, $middleware),
        ];
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $m)) {
                continue;
            }
            if ($route['method'] !== $request->method && !($route['method'] === 'GET' && $request->method === 'HEAD')) {
                $allowed[] = $route['method'];
                continue;
            }
            $request->params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            return $this->run($route, $request);
        }
        if ($allowed) {
            throw new HttpException(405);
        }
        throw new HttpException(404);
    }

    private function run(array $route, Request $request): Response
    {
        $core = static function (Request $req) use ($route): Response {
            [$class, $method] = $route['handler'];
            $controller = new $class();
            $result = $controller->$method($req, ...array_values($req->params));
            if ($result instanceof Response) {
                return $result;
            }
            return is_array($result) ? Response::json($result) : Response::html((string) $result);
        };

        // Build the middleware pipeline from the inside out.
        $pipeline = array_reduce(array_reverse($route['middleware']), static function (callable $next, string $spec): callable {
            [$name, $arg] = array_pad(explode(':', $spec, 2), 2, null);
            $class = 'App\\Middleware\\' . $name;
            return static fn (Request $req): Response => (new $class())->handle($req, $next, $arg);
        }, $core);

        return $pipeline($request);
    }
}
