<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(function (string $class): void {
    if (!str_starts_with($class, 'App\\')) return;
    $file = BASE_PATH . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) require $file;
});

require BASE_PATH . '/src/helpers.php';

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
App\Core\Config::load(require $configFile);
date_default_timezone_set(config('timezone', 'UTC'));

if (config('debug')) { ini_set('display_errors', '1'); error_reporting(E_ALL); }
else { ini_set('display_errors', '0'); }
