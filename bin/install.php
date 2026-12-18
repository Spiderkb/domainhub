<?php
declare(strict_types=1);
/**
 * Namestitev iz ukazne vrstice (alternativa spletnemu čarovniku /install).
 *   php bin/install.php [--demo] [--mysql]
 *   ADMIN_EMAIL=… ADMIN_PASSWORD=… php bin/install.php
 * Na že nameščeni aplikaciji ukaz posodobi shemo baze (nadgradnja) in podatkov ne spreminja.
 */
if (PHP_SAPI !== 'cli') exit("Samo CLI\n");
define('BASE_PATH', dirname(__DIR__));
spl_autoload_register(function (string $c): void {
    if (str_starts_with($c, 'App\\') && is_file($f = BASE_PATH . '/src/' . str_replace('\\', '/', substr($c, 4)) . '.php')) require $f;
});
require BASE_PATH . '/src/helpers.php';

use App\Core\Config;
use App\Install\Installer;

$args = array_slice($argv, 1);
$demo = in_array('--demo', $args, true);

if (!Installer::requirementsMet()) {
    foreach (Installer::requirements() as $r) if ($r['required'] && !$r['ok']) fwrite(STDERR, "✗ {$r['label']} ({$r['detail']})\n");
    exit(1);
}

if (!Installer::installed()) {
    $config = Installer::buildConfig(['db_driver' => in_array('--mysql', $args, true) ? 'mysql' : 'sqlite', 'app_url' => getenv('APP_URL') ?: 'http://localhost:8000']);
    $email = getenv('ADMIN_EMAIL') ?: 'admin@example.com';
    $pass = getenv('ADMIN_PASSWORD') ?: bin2hex(random_bytes(6));
    if ($config['db']['driver'] === 'mysql') {
        $config['db'] = array_merge($config['db'], array_filter(['host' => getenv('DB_HOST'), 'database' => getenv('DB_NAME'), 'username' => getenv('DB_USER'), 'password' => getenv('DB_PASS')], fn($v) => $v !== false));
    }
    if ($err = Installer::testDatabase($config['db'])) { fwrite(STDERR, "✗ $err\n"); exit(1); }
    Installer::install($config, ['first_name' => 'Glavni', 'last_name' => 'Administrator', 'email' => $email, 'password' => $pass], $demo);
    echo "✓ Nameščeno (" . $config['db']['driver'] . ")\n✓ Administrator: $email / $pass\n";
} else {
    Config::load(require Installer::configPath());
    date_default_timezone_set(config('timezone', 'UTC'));
    Installer::migrate();
    Installer::seed(['first_name' => '', 'last_name' => '', 'email' => getenv('ADMIN_EMAIL') ?: 'admin@example.com', 'password' => getenv('ADMIN_PASSWORD') ?: bin2hex(random_bytes(6))], $demo);
    echo "✓ Shema baze posodobljena\n";
}
if ($demo) echo "✓ Demo klient: klient@example.com / klient123\n";
echo "\nZaženite: php -S localhost:8000 -t public\n";
