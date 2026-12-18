<?php
declare(strict_types=1);
namespace App\Core;

final class Auth
{
    private static ?array $user = null;

    public static function attempt(string $email, string $password): bool
    {
        $user = DB::one('SELECT * FROM users WHERE email = ? AND status = ?', [mb_strtolower($email), 'active']);
        if (!$user || !password_verify($password, $user['password'])) return false;
        if (password_needs_rehash($user['password'], PASSWORD_ARGON2ID)) {
            DB::update('users', ['password' => password_hash($password, PASSWORD_ARGON2ID)], 'id = ?', [$user['id']]);
        }
        Session::regenerate();
        Session::put('uid', (int)$user['id']);
        DB::update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$user['id']]);
        Activity::log('auth.login', 'Prijava v sistem', (int)$user['id']);
        return true;
    }

    public static function user(): ?array
    {
        if (self::$user) return self::$user;
        $id = Session::get('uid');
        if (!$id) return null;
        return self::$user = DB::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function id(): ?int { return self::user()['id'] ?? null; }
    public static function isAdmin(): bool { return (self::user()['role'] ?? '') === 'admin'; }
    public static function refresh(): void { self::$user = null; }

    public static function logout(): void { Session::destroy(); self::$user = null; }
}
