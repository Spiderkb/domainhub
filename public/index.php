<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Controllers\Admin;
use App\Controllers\AuthController;
use App\Controllers\Client\ClientController;
use App\Controllers\DomainManageController as DM;
use App\Core\Router;
use App\Core\Session;

// varnostne glave
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// vgrajen PHP strežnik: statične datoteke postreže sam
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) return false;

Session::start();
$r = new Router();

// config.php obstaja, a je neveljaven → prijazna stran z navodili namesto napake 500
if (defined('CONFIG_ERROR')) {
    http_response_code(500);
    echo view('errors-setup', ['problem' => CONFIG_ERROR, 'detail' => null], null);
    return;
}

// --- spletna namestitev (samo dokler config.php ne obstaja) ---
if (!APP_INSTALLED) {
    $r->get('/install', [App\Controllers\InstallController::class, 'show']);
    $r->post('/install/check-db', [App\Controllers\InstallController::class, 'checkDb']);
    $r->post('/install', [App\Controllers\InstallController::class, 'install']);
    $r->post('/install/run', [App\Controllers\InstallController::class, 'install']);
    $r->get('/install/rewrite-check', fn() => ['ok' => true]);
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (!str_starts_with($path, '/install')) redirect('/install');
    $r->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
    return;
}
$r->get('/install', fn() => redirect('/login'));
$r->get('/install/done', [App\Controllers\InstallController::class, 'done']);

$r->get('/', fn() => redirect(App\Core\Auth::user() ? (App\Core\Auth::isAdmin() ? '/admin' : '/client') : '/login'));
$r->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$r->post('/login', [AuthController::class, 'login'], ['guest']);
$r->get('/register', [AuthController::class, 'showRegister'], ['guest']);
$r->post('/register', [AuthController::class, 'register'], ['guest']);
$r->post('/webhooks/stripe', [App\Controllers\PaymentController::class, 'webhook'], ['webhook']);
$r->post('/logout', [AuthController::class, 'logout'], ['auth']);

// --- ADMIN ---
$a = ['admin'];
$r->get('/admin', [Admin\DashboardController::class, 'index'], $a);
$r->get('/admin/registrars', [Admin\RegistrarController::class, 'index'], $a);
$r->get('/admin/registrars/{id}', [Admin\RegistrarController::class, 'edit'], $a);
$r->post('/admin/registrars/{id}', [Admin\RegistrarController::class, 'update'], $a);
$r->post('/admin/registrars/{id}/test', [Admin\RegistrarController::class, 'test'], $a);
$r->post('/admin/registrars/{id}/diagnose', [Admin\RegistrarController::class, 'diagnose'], $a);
$r->post('/admin/registrars/{id}/import', [Admin\RegistrarController::class, 'import'], $a);
$r->get('/admin/clients', [Admin\ClientController::class, 'index'], $a);
$r->get('/admin/clients/new', [Admin\ClientController::class, 'create'], $a);
$r->post('/admin/clients', [Admin\ClientController::class, 'store'], $a);
$r->get('/admin/clients/{id}', [Admin\ClientController::class, 'show'], $a);
$r->get('/admin/clients/{id}/edit', [Admin\ClientController::class, 'edit'], $a);
$r->post('/admin/clients/{id}', [Admin\ClientController::class, 'update'], $a);
$r->post('/admin/clients/{id}/credit', [Admin\ClientController::class, 'credit'], $a);
$r->get('/admin/domains', [Admin\DomainController::class, 'index'], $a);
$r->post('/admin/domains', [Admin\DomainController::class, 'store'], $a);
$r->post('/admin/domains/sync-all', [Admin\DomainController::class, 'bulkSync'], $a);
$r->post('/admin/domains/{id}', [Admin\DomainController::class, 'update'], $a);
$r->post('/admin/domains/{id}/delete', [Admin\DomainController::class, 'destroy'], $a);
$r->get('/admin/tlds', [Admin\TldController::class, 'index'], $a);
$r->post('/admin/tlds', [Admin\TldController::class, 'store'], $a);
$r->post('/admin/tlds/{id}', [Admin\TldController::class, 'update'], $a);
$r->post('/admin/tlds/{id}/delete', [Admin\TldController::class, 'destroy'], $a);
$r->get('/admin/activity', [Admin\SystemController::class, 'activity'], $a);
$r->get('/admin/settings', [Admin\SystemController::class, 'settings'], $a);
$r->post('/admin/settings', [Admin\SystemController::class, 'saveSettings'], $a);
$r->post('/admin/settings/payments', [Admin\SystemController::class, 'savePayments'], $a);
$r->post('/admin/settings/payments/test', [Admin\SystemController::class, 'testStripe'], $a);
$r->post('/admin/settings/mail', [Admin\SystemController::class, 'saveMail'], $a);
$r->post('/admin/settings/mail/test', [Admin\SystemController::class, 'testMail'], $a);
$r->post('/admin/settings/mail/reminders', [Admin\SystemController::class, 'runReminders'], $a);
$r->get('/admin/payments', [Admin\SystemController::class, 'payments'], $a);
$r->post('/admin/profile', [Admin\SystemController::class, 'saveProfile'], $a);

// --- KLIENT ---
$c = ['client'];
$r->get('/client', [ClientController::class, 'dashboard'], $c);
$r->get('/client/domains', [ClientController::class, 'domains'], $c);
$r->get('/client/search', [ClientController::class, 'search'], $c);
$r->get('/client/search/check', [ClientController::class, 'check'], $c);
$r->post('/client/register', [ClientController::class, 'register'], $c);
$r->get('/client/transfer', [ClientController::class, 'transferForm'], $c);
$r->post('/client/transfer', [ClientController::class, 'transfer'], $c);
$r->get('/client/billing', [ClientController::class, 'billing'], $c);
$r->post('/client/billing/topup', [App\Controllers\PaymentController::class, 'topup'], $c);
$r->get('/client/billing/success', [App\Controllers\PaymentController::class, 'success'], $c);
$r->get('/client/profile', [ClientController::class, 'profile'], $c);
$r->post('/client/profile', [ClientController::class, 'saveProfile'], $c);

// --- upravljanje domene (oba vmesnika) ---
foreach (['admin' => $a, 'client' => $c] as $area => $mw) {
    $r->get("/$area/domains/{id}", [DM::class, 'show'], $mw);
    $r->post("/$area/domains/{id}/nameservers", [DM::class, 'nameservers'], $mw);
    $r->post("/$area/domains/{id}/lock", [DM::class, 'lock'], $mw);
    $r->post("/$area/domains/{id}/autorenew", [DM::class, 'autorenew'], $mw);
    $r->post("/$area/domains/{id}/renew", [DM::class, 'renew'], $mw);
    $r->post("/$area/domains/{id}/sync", [DM::class, 'sync'], $mw);
    $r->post("/$area/domains/{id}/epp", [DM::class, 'epp'], $mw);
    $r->get("/$area/domains/{id}/dns", [DM::class, 'dns'], $mw);
    $r->post("/$area/domains/{id}/dns", [DM::class, 'saveDns'], $mw);
}

try {
    $r->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
} catch (PDOException $e) {
    // povezava z bazo ali manjkajoče tabele – najpogosteje napačni podatki v config.php ali nedokončana namestitev
    error_log((string)$e);
    http_response_code(500);
    echo view('errors-setup', ['problem' => 'Povezava z bazo podatkov ni uspela ali baza ni pravilno nameščena.', 'detail' => config('debug') ? $e->getMessage() : null], null);
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    echo view('errors', ['code' => 500, 'message' => config('debug') ? $e->getMessage() : 'Prišlo je do napake na strežniku'], null);
}
