<?php
declare(strict_types=1);
namespace App\Core;

/** Sistemske nastavitve v tabeli `settings`. Občutljive vrednosti so šifrirane. */
final class Settings
{
    public const SECRET = ['stripe_secret_key', 'stripe_webhook_secret', 'smtp_password'];
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            foreach (DB::all('SELECT name, value FROM settings') as $r) self::$cache[$r['name']] = $r['value'];
        }
        return self::$cache;
    }

    public static function get(string $name, ?string $default = null): ?string
    {
        $v = self::all()[$name] ?? null;
        if ($v === null || $v === '') return $default;
        return in_array($name, self::SECRET, true) ? (Crypto::decrypt($v) ?: $default) : $v;
    }

    public static function has(string $name): bool { return (self::all()[$name] ?? '') !== ''; }

    public static function set(string $name, ?string $value): void
    {
        $stored = ($value !== null && $value !== '' && in_array($name, self::SECRET, true)) ? Crypto::encrypt($value) : $value;
        DB::run('DELETE FROM settings WHERE name = ?', [$name]);
        DB::insert('settings', ['name' => $name, 'value' => $stored]);
        self::$cache = null;
    }
}
