<?php
declare(strict_types=1);
namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler, array $mw = []): void { $this->add('GET', $path, $handler, $mw); }
    public function post(string $path, callable|array $handler, array $mw = []): void { $this->add('POST', $path, $handler, $mw); }

    private function add(string $method, string $path, callable|array $handler, array $mw): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($path, '/') ?: '/') . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'mw');
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rtrim(parse_url($uri, PHP_URL_PATH) ?: '/', '/') ?: '/';
        $allowed = false;
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) continue;
            $allowed = true;
            if ($r['method'] !== $method) continue;
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            if ($method === 'POST' && !in_array('webhook', $r['mw'], true)) Csrf::verify();
            foreach ($r['mw'] as $mw) $this->middleware($mw);
            $h = $r['handler'];
            if (is_array($h)) { [$cls, $fn] = $h; $h = [new $cls(), $fn]; }
            $out = $h(...array_values($params));
            if (is_string($out)) echo $out;
            elseif (is_array($out)) { header('Content-Type: application/json'); echo json_encode($out, JSON_UNESCAPED_UNICODE); }
            return;
        }
        http_response_code($allowed ? 405 : 404);
        echo view('errors', ['code' => $allowed ? 405 : 404, 'message' => $allowed ? 'Metoda ni dovoljena' : 'Stran ne obstaja'], null);
    }

    private function middleware(string $name): void
    {
        $user = Auth::user();
        match ($name) {
            'guest' => $user ? redirect($user['role'] === 'admin' ? '/admin' : '/client') : null,
            'auth' => $user ? null : redirect('/login'),
            'admin' => (!$user ? redirect('/login') : ($user['role'] !== 'admin' ? $this->forbidden() : null)),
            'client' => (!$user ? redirect('/login') : ($user['role'] !== 'client' ? redirect('/admin') : null)),
            'webhook' => null,
            default => throw new \LogicException("Neznan middleware $name"),
        };
    }

    private function forbidden(): never
    {
        http_response_code(403);
        echo view('errors', ['code' => 403, 'message' => 'Dostop zavrnjen'], null);
        exit;
    }
}
