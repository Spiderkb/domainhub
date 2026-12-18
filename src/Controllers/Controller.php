<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;

abstract class Controller
{
    /** Vrne napako nazaj na obrazec in ohrani vnos (brez gesel). */
    protected function fail(string $message, ?string $to = null): never
    {
        Session::withOld(array_diff_key($_POST, array_flip(['password', 'password_confirmation', '_token', 'auth_code'])));
        flash('error', $message);
        $to ? redirect($to) : back();
    }

    protected function ok(string $message, ?string $to = null): never
    {
        flash('success', $message);
        $to ? redirect($to) : back();
    }

    protected function user(): array { return Auth::user(); }

    protected function paginate(string $sql, array $params, int $perPage = 20): array
    {
        $page = max(1, (int)($_GET['page'] ?? 1));
        $total = (int)DB::value("SELECT COUNT(*) FROM ($sql) t", $params);
        $rows = DB::all($sql . ' LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);
        return ['rows' => $rows, 'page' => $page, 'pages' => max(1, (int)ceil($total / $perPage)), 'total' => $total];
    }

    protected function profileData(bool $requirePassword = false): array
    {
        $d = [];
        foreach (['first_name', 'last_name', 'email', 'company', 'phone', 'address', 'city', 'state', 'zip', 'country'] as $k) $d[$k] = trim((string)($_POST[$k] ?? ''));
        $d['email'] = mb_strtolower($d['email']);
        $d['country'] = strtoupper(substr($d['country'], 0, 2));
        if ($d['first_name'] === '' || $d['last_name'] === '') $this->fail('Ime in priimek sta obvezna.');
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $this->fail('Neveljaven e-poštni naslov.');
        if ($d['phone'] !== '' && !preg_match('/^\+\d{1,3}\.\d{4,14}$/', $d['phone'])) $this->fail('Telefon vnesite v obliki +386.41123456');
        $pass = (string)($_POST['password'] ?? '');
        if ($pass !== '' || $requirePassword) {
            if (strlen($pass) < 8) $this->fail('Geslo mora imeti vsaj 8 znakov.');
            if (isset($_POST['password_confirmation']) && $pass !== $_POST['password_confirmation']) $this->fail('Gesli se ne ujemata.');
            $d['password'] = password_hash($pass, PASSWORD_ARGON2ID);
        }
        return $d;
    }
}
