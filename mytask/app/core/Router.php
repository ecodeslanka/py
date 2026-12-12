<?php
/** Minimal router: patterns like /app/bookings/{id} map to "Controller@method". */
class Router
{
    private array $routes = [];

    public function get(string $p, string $h): void { $this->add('GET', $p, $h); }
    public function post(string $p, string $h): void { $this->add('POST', $p, $h); }
    public function any(string $p, string $h): void { $this->add('GET', $p, $h); $this->add('POST', $p, $h); }

    private function add(string $m, string $pattern, string $handler): void
    {
        $regex = '#^' . preg_replace('#\{([a-z_]+)\}#', '(?P<$1>[^/]+)', rtrim($pattern, '/') ?: '/') . '$#';
        $this->routes[] = [$m, $regex, $handler];
    }

    public function dispatch(string $method, string $path): void
    {
        $path = rtrim($path, '/') ?: '/';
        $allowed = false;
        foreach ($this->routes as [$m, $regex, $handler]) {
            if (!preg_match($regex, $path, $mt)) continue;
            $allowed = true;
            if ($m !== $method) continue;
            $params = array_filter($mt, 'is_string', ARRAY_FILTER_USE_KEY);
            if ($method === 'POST') csrf_check();
            [$class, $fn] = explode('@', $handler);
            (new $class())->$fn(...array_values($params));
            return;
        }
        abort($allowed ? 405 : 404);
    }
}
