<?php
declare(strict_types=1);
namespace App\Install;

use App\Core\Config;
use App\Core\DB;
use App\Registrars\RegistrarFactory;

/** Skupna logika namestitve za spletni čarovnik (/install) in CLI (bin/install.php). */
final class Installer
{
    public static function configPath(): string { return BASE_PATH . '/config.php'; }
    public static function installed(): bool { return is_file(self::configPath()); }

    /** @return list<array{label:string, ok:bool, detail:string, required:bool}> */
    public static function requirements(): array
    {
        $ext = fn(string $e) => extension_loaded($e);
        $storage = BASE_PATH . '/storage';
        return [
            ['label' => 'PHP 8.2 ali novejši', 'ok' => PHP_VERSION_ID >= 80200, 'detail' => PHP_VERSION, 'required' => true],
            ['label' => 'Razširitev PDO', 'ok' => $ext('pdo'), 'detail' => 'baza podatkov', 'required' => true],
            ['label' => 'PDO SQLite ali PDO MySQL', 'ok' => $ext('pdo_sqlite') || $ext('pdo_mysql'), 'detail' => implode(', ', array_filter([$ext('pdo_sqlite') ? 'sqlite' : null, $ext('pdo_mysql') ? 'mysql' : null])) ?: 'ni na voljo', 'required' => true],
            ['label' => 'Razširitev cURL', 'ok' => $ext('curl'), 'detail' => 'klici API-jev registrarjev', 'required' => true],
            ['label' => 'Razširitev OpenSSL', 'ok' => $ext('openssl'), 'detail' => 'HTTPS, SMTP TLS in šifriranje (AES-256-GCM)', 'required' => true],
            ['label' => 'Razširitev sodium', 'ok' => $ext('sodium'), 'detail' => 'neobvezno – brez nje se uporabi OpenSSL', 'required' => false],
            ['label' => 'Razširitev mbstring', 'ok' => $ext('mbstring'), 'detail' => 'UTF-8 besedila', 'required' => true],
            ['label' => 'Razširitev SimpleXML', 'ok' => $ext('simplexml'), 'detail' => 'XML API-ji (OpenSRS, Namecheap, eNom)', 'required' => true],
            ['label' => 'Razširitev intl', 'ok' => $ext('intl'), 'detail' => 'mednarodne domene (IDN) – priporočeno', 'required' => false],
            ['label' => 'Mapa storage/ je zapisljiva', 'ok' => is_dir($storage) && is_writable($storage), 'detail' => $storage, 'required' => true],
            ['label' => 'Korenska mapa je zapisljiva', 'ok' => is_writable(BASE_PATH), 'detail' => 'za ustvarjanje config.php', 'required' => true],
        ];
    }

    public static function requirementsMet(): bool
    {
        foreach (self::requirements() as $r) if ($r['required'] && !$r['ok']) return false;
        return true;
    }

    /** Sestavi polje nastavitev iz vnosa. */
    public static function buildConfig(array $in): array
    {
        $driver = ($in['db_driver'] ?? 'sqlite') === 'mysql' ? 'mysql' : 'sqlite';
        $tz = in_array($in['timezone'] ?? '', timezone_identifiers_list(), true) ? $in['timezone'] : 'Europe/Ljubljana';
        return [
            'app_name' => trim((string)($in['app_name'] ?? '')) ?: 'DomainHub',
            'app_url' => rtrim(trim((string)($in['app_url'] ?? '')), '/') ?: 'http://localhost:8000',
            'currency' => strtoupper(substr(preg_replace('/[^A-Za-z]/', '', (string)($in['currency'] ?? 'EUR')), 0, 3)) ?: 'EUR',
            'timezone' => $tz,
            'app_key' => base64_encode(random_bytes(32)),
            'db' => [
                'driver' => $driver,
                'path' => BASE_PATH . '/storage/database.sqlite',
                'host' => trim((string)($in['db_host'] ?? '127.0.0.1')) ?: '127.0.0.1',
                'port' => (int)($in['db_port'] ?? 3306) ?: 3306,
                'database' => trim((string)($in['db_name'] ?? 'domainhub')),
                'username' => trim((string)($in['db_user'] ?? '')),
                'password' => (string)($in['db_pass'] ?? ''),
            ],
            'http_timeout' => 30,
            'debug' => false,
        ];
    }

    /** Preveri povezavo z bazo; vrne null ob uspehu ali opis napake. */
    public static function testDatabase(array $db): ?string
    {
        try {
            if ($db['driver'] === 'mysql') {
                if ($db['database'] === '') return 'Vnesite ime baze.';
                new \PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $db['host'], $db['port'], $db['database']), $db['username'], $db['password'], [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 5]);
            } else {
                if (!extension_loaded('pdo_sqlite')) return 'Razširitev pdo_sqlite ni nameščena.';
                if (!is_writable(dirname($db['path']))) return 'Mapa storage/ ni zapisljiva.';
            }
            return null;
        } catch (\PDOException $e) {
            return 'Povezava z bazo ni uspela: ' . $e->getMessage();
        }
    }

    /** Zapiše config.php (vrednosti varno izvozi z var_export). */
    public static function writeConfig(array $config): void
    {
        $php = "<?php\n// Ustvaril namestitveni čarovnik " . date('Y-m-d H:i') . ". Ne delite te datoteke – vsebuje šifrirni ključ.\nreturn " . var_export($config, true) . ";\n";
        $php = str_replace("'" . BASE_PATH . "/storage/database.sqlite'", "__DIR__ . '/storage/database.sqlite'", $php);
        if (@file_put_contents(self::configPath(), $php, LOCK_EX) === false) throw new \RuntimeException('Ne morem zapisati config.php – preverite, da je korenska mapa zapisljiva.');
        @chmod(self::configPath(), 0640);
    }

    /**
     * Ustvari manjkajoče tabele in indekse. Idempotentno – varno za ponovni zagon in nadgradnje.
     * MySQL/MariaDB ne podpira "CREATE INDEX IF NOT EXISTS", zato obstoj indeksa preverimo ročno.
     */
    public static function migrate(): void
    {
        $mysql = DB::driver() === 'mysql';
        $pk = $mysql ? 'INTEGER PRIMARY KEY AUTO_INCREMENT' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
        $sql = str_replace('{PK}', $pk, (string)file_get_contents(BASE_PATH . '/database/schema.sql'));
        foreach (array_filter(array_map('trim', explode(';', (string)preg_replace('/^--.*$/m', '', $sql)))) as $stmt) {
            if (preg_match('/^CREATE\s+INDEX\s+IF\s+NOT\s+EXISTS\s+(\w+)\s+ON\s+(\w+)\s*(\(.+\))$/is', $stmt, $m)) {
                if ($mysql) {
                    $exists = DB::value('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?', [$m[2], $m[1]]);
                    if (!$exists) DB::pdo()->exec("CREATE INDEX {$m[1]} ON {$m[2]} {$m[3]}");
                    continue;
                }
            } elseif ($mysql && preg_match('/^CREATE\s+TABLE/i', $stmt)) {
                $stmt .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
            }
            DB::pdo()->exec($stmt);
        }
    }

    /** Ustvari administratorja (če ga še ni), registrarje in privzete nastavitve. Vrne true, če je bil admin ustvarjen. */
    public static function seed(array $admin, bool $demo, bool $upsertAdmin = false): bool
    {
        $now = date('Y-m-d H:i:s');
        $created = false;
        $existing = $upsertAdmin ? DB::one('SELECT id FROM users WHERE email = ?', [mb_strtolower($admin['email'])]) : null;
        if ($existing) {
            // ponovna namestitev na obstoječo bazo: posodobi račun z istim e-naslovom (novo geslo, vloga admin)
            DB::update('users', ['role' => 'admin', 'status' => 'active', 'password' => hash_password($admin['password']), 'first_name' => $admin['first_name'] ?: 'Glavni', 'last_name' => $admin['last_name'] ?: 'Administrator'], 'id = ?', [$existing['id']]);
        } elseif ($upsertAdmin || !DB::value("SELECT COUNT(*) FROM users WHERE role = 'admin'")) {
            DB::insert('users', [
                'role' => 'admin', 'first_name' => $admin['first_name'] ?: 'Glavni', 'last_name' => $admin['last_name'] ?: 'Administrator',
                'email' => mb_strtolower($admin['email']), 'password' => hash_password($admin['password']), 'country' => 'SI', 'created_at' => $now,
            ]);
            $created = true;
        }
        foreach (RegistrarFactory::all() as $key => $meta) {
            if (DB::value('SELECT id FROM registrars WHERE driver = ?', [$key])) continue;
            DB::insert('registrars', ['driver' => $key, 'label' => $meta['name'], 'sandbox' => 1, 'enabled' => $key === 'demo' && $demo ? 1 : 0, 'is_default' => $key === 'demo' && $demo ? 1 : 0, 'created_at' => $now]);
        }
        foreach (['default_nameservers' => "ns1.example-dns.com\nns2.example-dns.com", 'allow_registration' => '1', 'reminder_days' => '30,14,7,1', 'reminders_enabled' => '1', 'mail_driver' => 'log'] as $k => $v) {
            if (DB::value('SELECT name FROM settings WHERE name = ?', [$k]) === null) DB::insert('settings', ['name' => $k, 'value' => $v]);
        }
        if ($demo) self::seedDemo();
        return $created;
    }

    private static function seedDemo(): void
    {
        $now = date('Y-m-d H:i:s');
        $demoId = (int)DB::value("SELECT id FROM registrars WHERE driver = 'demo'");
        $tlds = [['com', 11.90, 13.90, 11.90, 1], ['net', 13.50, 15.50, 13.50, 1], ['org', 12.90, 14.90, 12.90, 1], ['si', 9.90, 9.90, 0, 1], ['eu', 7.90, 8.90, 7.90, 1], ['io', 39.00, 45.00, 39.00, 1], ['dev', 14.90, 16.90, 14.90, 0], ['app', 16.90, 18.90, 16.90, 0], ['shop', 4.90, 32.00, 29.00, 0], ['de', 7.50, 7.50, 0, 0], ['co', 24.90, 29.90, 24.90, 0], ['ai', 79.00, 79.00, 79.00, 0]];
        foreach ($tlds as [$tld, $r, $rn, $t, $f]) {
            if (DB::value('SELECT id FROM tlds WHERE tld = ?', [$tld])) continue;
            DB::insert('tlds', ['tld' => $tld, 'registrar_id' => $demoId, 'register_price' => $r, 'renew_price' => $rn, 'transfer_price' => $t, 'enabled' => 1, 'featured' => $f]);
        }
        if (DB::value('SELECT id FROM users WHERE email = ?', ['klient@example.com'])) return;
        $uid = DB::insert('users', ['role' => 'client', 'first_name' => 'Ana', 'last_name' => 'Novak', 'email' => 'klient@example.com', 'password' => hash_password('klient123'), 'company' => 'Novak d.o.o.', 'phone' => '+386.41123456', 'address' => 'Slovenska cesta 1', 'city' => 'Ljubljana', 'zip' => '1000', 'country' => 'SI', 'balance' => 150, 'created_at' => $now]);
        DB::insert('transactions', ['user_id' => $uid, 'type' => 'credit', 'amount' => 150, 'balance_after' => 150, 'description' => 'Začetno dobroimetje', 'created_at' => $now]);
        $driver = new \App\Registrars\Drivers\Demo();
        $contact = DB::one('SELECT * FROM users WHERE id = ?', [$uid]);
        foreach ([['novak-studio.si', 1], ['anino-podjetje.com', 2], ['moj-blog.eu', 1]] as [$name, $years]) {
            try { $r = $driver->register($name, $years, $contact, []); }
            catch (\Throwable) { $r = ['expires_at' => date('Y-m-d', strtotime("+$years years")), 'order_id' => null]; }
            DB::insert('domains', ['user_id' => $uid, 'registrar_id' => $demoId, 'name' => $name, 'status' => 'active', 'registered_at' => date('Y-m-d'), 'expires_at' => $r['expires_at'], 'locked' => 1, 'nameservers' => json_encode(['ns1.demo-dns.net', 'ns2.demo-dns.net']), 'order_id' => $r['order_id'], 'created_at' => $now]);
        }
        // ena domena kmalu poteče – za prikaz opozoril
        $soon = date('Y-m-d', strtotime('+18 days'));
        DB::run("UPDATE domains SET expires_at = ? WHERE name = 'moj-blog.eu'", [$soon]);
        $regFile = BASE_PATH . '/storage/demo-registry.json';
        $reg = json_decode((string)@file_get_contents($regFile), true) ?: [];
        if (isset($reg['moj-blog.eu'])) { $reg['moj-blog.eu']['expires_at'] = $soon; file_put_contents($regFile, json_encode($reg, JSON_PRETTY_PRINT)); }
    }

    /** Celotna namestitev: config → shema → podatki. Ob napaki odstrani delni config.php. */
    public static function install(array $config, array $admin, bool $demo): void
    {
        // config.php se zapiše šele po uspešni pripravi baze – neuspela namestitev ne pusti napol nastavljene aplikacije
        Config::load($config);
        date_default_timezone_set($config['timezone']);
        self::migrate();
        self::seed($admin, $demo, true);
        self::writeConfig($config);
    }
}
