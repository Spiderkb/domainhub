<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $file = BASE_PATH . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) require $file;
});

require BASE_PATH . '/src/helpers.php';

// napake vedno beleži v storage/error.log (lažje iskanje na deljenem gostovanju)
ini_set('log_errors', '1');
if (is_writable(BASE_PATH . '/storage')) ini_set('error_log', BASE_PATH . '/storage/error.log');

$configFile = BASE_PATH . '/config.php';
if (!is_file($configFile)) {
    if (PHP_SAPI === 'cli') { fwrite(STDERR, "Manjka config.php. Zaženite: php bin/install.php ali odprite /install v brskalniku\n"); exit(1); }
    // ni nameščeno: zaženi spletni namestitveni čarovnik
    define('APP_INSTALLED', false);
    App\Core\Config::load(['app_name' => 'DomainHub', 'currency' => 'EUR', 'timezone' => 'Europe/Ljubljana', 'debug' => false]);
    date_default_timezone_set('Europe/Ljubljana');
    return;
}
define('APP_INSTALLED', true);
$config = (static function (string $f) {
    try { return require $f; } catch (\Throwable $e) { error_log('config.php: ' . $e->getMessage()); return null; }
})($configFile);
$problem = match (true) {
    !is_array($config) => 'Datoteka config.php ni veljavna (ne vrne nastavitev).',
    empty($config['db']['driver']) => 'V config.php manjkajo nastavitve baze (db).',
    !is_string($config['app_key'] ?? null) || strlen((string)base64_decode($config['app_key'], true)) !== 32 => 'V config.php manjka ali je neveljaven app_key.',
    default => null,
};
if ($problem) {
    if (PHP_SAPI === 'cli') { fwrite(STDERR, "$problem\n"); exit(1); }
    define('CONFIG_ERROR', $problem);
    $config = ['app_name' => 'DomainHub', 'debug' => false];
}
App\Core\Config::load($config);
date_default_timezone_set(in_array($config['timezone'] ?? '', timezone_identifiers_list(), true) ? $config['timezone'] : 'UTC');

if (config('debug')) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); }
