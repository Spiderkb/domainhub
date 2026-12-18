<?php
declare(strict_types=1);
namespace App\Core;

final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_name('dhsess');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
        ini_set('session.use_strict_mode', '1');
        session_start();
        // premakni flash sporočila iz prejšnje zahteve
        $_SESSION['_flash_now'] = $_SESSION['_flash'] ?? [];
        $_SESSION['_old_now'] = $_SESSION['_old'] ?? [];
        unset($_SESSION['_flash'], $_SESSION['_old']);
    }

    public static function get(string $k, mixed $d = null): mixed { return $_SESSION[$k] ?? $d; }
    public static function put(string $k, mixed $v): void { $_SESSION[$k] = $v; }
    public static function forget(string $k): void { unset($_SESSION[$k]); }
    public static function regenerate(): void { session_regenerate_id(true); }
    public static function destroy(): void { $_SESSION = []; session_destroy(); }

    public static function flash(string $type, string $msg): void { $_SESSION['_flash'][] = ['type' => $type, 'message' => $msg]; }
    public static function flashes(): array { return $_SESSION['_flash_now'] ?? []; }
    public static function withOld(array $data): void { $_SESSION['_old'] = $data; }
    public static function getOld(string $k): ?string { $v = $_SESSION['_old_now'][$k] ?? null; return is_string($v) ? $v : null; }
}
