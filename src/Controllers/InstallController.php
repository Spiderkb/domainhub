<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Session;
use App\Install\Installer;

/** Spletni namestitveni čarovnik. Dostopen samo, dokler aplikacija ni nameščena. */
final class InstallController extends Controller
{
    public function show(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http';
        return view('install/wizard', [
            'title' => 'Namestitev',
            'requirements' => Installer::requirements(),
            'ok' => Installer::requirementsMet(),
            'appUrl' => $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'),
            'hasSqlite' => extension_loaded('pdo_sqlite'),
            'hasMysql' => extension_loaded('pdo_mysql'),
            'timezones' => timezone_identifiers_list(),
        ], 'layouts/install');
    }

    public function checkDb(): array
    {
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $err = Installer::testDatabase(Installer::buildConfig($in)['db']);
        if ($err) http_response_code(422);
        return ['ok' => $err === null, 'error' => $err];
    }

    public function install(): array
    {
        $in = json_decode((string)file_get_contents('php://input'), true) ?: [];
        $fail = function (string $msg): array { http_response_code(422); return ['ok' => false, 'error' => $msg]; };
        if (!Installer::requirementsMet()) return $fail('Strežnik ne izpolnjuje vseh zahtev.');
        if (Installer::installed()) return $fail('Aplikacija je že nameščena.');

        $admin = [
            'first_name' => trim((string)($in['admin_first_name'] ?? '')), 'last_name' => trim((string)($in['admin_last_name'] ?? '')),
            'email' => mb_strtolower(trim((string)($in['admin_email'] ?? ''))), 'password' => (string)($in['admin_password'] ?? ''),
        ];
        if ($admin['first_name'] === '' || $admin['last_name'] === '') return $fail('Vnesite ime in priimek administratorja.');
        if (!filter_var($admin['email'], FILTER_VALIDATE_EMAIL)) return $fail('Neveljaven e-naslov administratorja.');
        if (strlen($admin['password']) < 10) return $fail('Geslo administratorja mora imeti vsaj 10 znakov.');
        if ($admin['password'] !== ($in['admin_password_confirmation'] ?? null)) return $fail('Gesli se ne ujemata.');
        if (!filter_var($in['app_url'] ?? '', FILTER_VALIDATE_URL)) return $fail('Neveljaven URL aplikacije.');

        $config = Installer::buildConfig($in);
        if ($err = Installer::testDatabase($config['db'])) return $fail($err);
        try {
            Installer::install($config, $admin, !empty($in['demo']));
        } catch (\Throwable $e) {
            error_log((string)$e);
            return $fail('Namestitev ni uspela: ' . $e->getMessage());
        }
        Session::put('install_done', ['email' => $admin['email'], 'demo' => !empty($in['demo'])]);
        return ['ok' => true, 'redirect' => '/install/done'];
    }

    /** Zaslon po uspešni namestitvi (enkrat, iz seje). */
    public function done(): string
    {
        $info = Session::get('install_done');
        if (!$info) redirect('/login');
        Session::forget('install_done');
        return view('install/done', ['title' => 'Namestitev končana', 'info' => $info], 'layouts/install');
    }
}
