<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, handler:array, options:array}> */
    private array $routes = [];
    private array $groupOptions = [];

    public function get(string $path, array $handler, array $options = []): void
    {
        $this->add('GET', $path, $handler, $options);
    }

    public function post(string $path, array $handler, array $options = []): void
    {
        $this->add('POST', $path, $handler, $options);
    }

    public function group(array $options, callable $fn): void
    {
        $previous = $this->groupOptions;
        $this->groupOptions = array_merge($previous, $options);
        $fn($this);
        $this->groupOptions = $previous;
    }

    private function add(string $method, string $path, array $handler, array $options): void
    {
        $pattern = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($path, '/') ?: '/') . '$#u';
        $this->routes[] = [
            'method' => $method,
            'pattern' => $pattern,
            'handler' => $handler,
            'options' => array_merge($this->groupOptions, $options),
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = rtrim($path, '/') ?: '/';
        $allowed = false;

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $path, $m)) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed = true;
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            $this->runMiddleware($route['options']);
            [$class, $action] = $route['handler'];
            (new $class())->$action(...$params);
            return;
        }

        http_response_code($allowed ? 405 : 404);
        View::render('errors/404', ['title' => 'Sayfa bulunamadı'], Auth::check() ? 'app' : 'auth');
    }

    private function runMiddleware(array $options): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($options['skip_csrf'])) {
            Csrf::verify();
        }
        if (!empty($options['auth']) && !Auth::check()) {
            if (is_ajax()) {
                json_response(['error' => 'Oturum süresi doldu'], 401);
            }
            $_SESSION['_intended'] = $_SERVER['REQUEST_URI'] ?? '/';
            redirect('/giris');
        }
        if (!empty($options['can'])) {
            Auth::authorize($options['can']);
        }
    }
}
