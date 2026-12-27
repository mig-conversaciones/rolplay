<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\SystemSetting;

final class Router
{
    /** @var list<array{method: string, path: string, controller: string, action: string, middleware: ?string}> */
    private array $routes = [];
    private ?string $groupMiddleware = null;

    public function get(string $path, string $controller, string $action): self
    {
        return $this->add('GET', $path, $controller, $action);
    }

    public function post(string $path, string $controller, string $action): self
    {
        return $this->add('POST', $path, $controller, $action);
    }

    public function middleware(string $middleware): self
    {
        $last = array_key_last($this->routes);
        if ($last !== null) {
            $this->routes[$last]['middleware'] = $middleware;
        }

        return $this;
    }

    /** @param callable(self): void $register */
    public function group(string $middleware, callable $register): void
    {
        $previous = $this->groupMiddleware;
        $this->groupMiddleware = $middleware;
        $register($this);
        $this->groupMiddleware = $previous;
    }

    /** @return list<array{method: string, path: string, controller: string, action: string, middleware: ?string}> */
    public function routes(): array
    {
        return $this->routes;
    }

    public function dispatch(): void
    {
        $method = Request::method() === 'HEAD' ? 'GET' : Request::method();
        $uri = self::currentPath();

        if ($this->isMaintenanceMode($uri)) {
            header('Retry-After: 1800');
            throw new HttpException(503, 'Estamos haciendo mejoras. Vuelve en unos minutos.');
        }

        $allowed = [];
        foreach ($this->routes as $route) {
            if (preg_match(self::pattern($route['path']), $uri, $matches) !== 1) {
                continue;
            }
            if ($route['method'] !== $method) {
                $allowed[] = $route['method'];
                continue;
            }

            if ($route['middleware'] !== null) {
                Auth::authorize($route['middleware']);
            }
            if ($method === 'POST') {
                Controller::verifyCsrf();
            }

            $class = 'App\\Controllers\\' . $route['controller'];
            $controller = new $class();
            $controller->{$route['action']}(...array_slice($matches, 1));
            return;
        }

        if ($allowed !== []) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            throw new HttpException(405, 'Esta dirección no admite esa acción.');
        }

        throw new HttpException(404, 'No encontramos la página que buscas.');
    }

    public static function url(string $path): string
    {
        return self::basePath() . '/' . ltrim($path, '/');
    }

    public static function redirect(string $path): never
    {
        header('Location: ' . self::url($path), true, 303);
        exit;
    }

    public static function homePath(?string $role): string
    {
        return match ($role) {
            null => '/login',
            'admin' => '/admin',
            'instructor' => '/instructor',
            default => '/scenarios',
        };
    }

    public static function currentPath(): string
    {
        $uri = self::requestPath();
        $base = self::basePath();
        if ($base !== '' && ($uri === $base || str_starts_with($uri, $base . '/'))) {
            $uri = substr($uri, strlen($base));
        }

        return rtrim($uri, '/') ?: '/';
    }

    private function add(string $method, string $path, string $controller, string $action): self
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'controller' => $controller,
            'action' => $action,
            'middleware' => $this->groupMiddleware,
        ];

        return $this;
    }

    private static function pattern(string $path): string
    {
        $quoted = preg_replace('/\\\\\{[a-z_]+\\\\\}/i', '(\d{1,10})', preg_quote($path, '#'));

        return '#^' . $quoted . '$#D';
    }

    private static function requestPath(): string
    {
        $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);

        return is_string($path) ? $path : '/';
    }

    /** Prefijo de la instalación. "/public" se omite cuando la URL pública no lo muestra. */
    private static function basePath(): string
    {
        $base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/.');
        if ($base === '' || !str_ends_with($base, '/public')) {
            return $base;
        }

        $uri = self::requestPath();

        return $uri === $base || str_starts_with($uri, $base . '/') ? $base : substr($base, 0, -strlen('/public'));
    }

    private function isMaintenanceMode(string $uri): bool
    {
        if (in_array($uri, ['/', '/login', '/logout'], true) || SystemSetting::get('maintenance_mode', '0') !== '1') {
            return false;
        }

        return (Auth::user()['role'] ?? '') !== 'admin';
    }
}
