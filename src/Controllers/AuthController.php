<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Activity;
use App\Core\Auth;
use App\Core\DB;
use App\Core\Session;

final class AuthController extends Controller
{
    public function showLogin(): string { return view('auth/login', ['title' => 'Prijava'], 'layouts/guest'); }

    public function login(): never
    {
        // preprosta omejitev poskusov na sejo
        $attempts = Session::get('login_attempts', []);
        $attempts = array_filter($attempts, fn($t) => $t > time() - 900);
        if (count($attempts) >= 5) $this->fail('Preveč neuspelih poskusov. Poskusite čez 15 minut.');
        if (!Auth::attempt((string)input('email'), (string)($_POST['password'] ?? ''))) {
            $attempts[] = time();
            Session::put('login_attempts', $attempts);
            $this->fail('Napačen e-poštni naslov ali geslo.');
        }
        Session::forget('login_attempts');
        redirect(Auth::isAdmin() ? '/admin' : '/client');
    }

    public function showRegister(): string
    {
        if (DB::value("SELECT value FROM settings WHERE name = 'allow_registration'") === '0') redirect('/login');
        return view('auth/register', ['title' => 'Nov račun', 'wide' => true], 'layouts/guest');
    }

    public function register(): never
    {
        if (DB::value("SELECT value FROM settings WHERE name = 'allow_registration'") === '0') redirect('/login');
        $d = $this->profileData(true);
        if (DB::value('SELECT id FROM users WHERE email = ?', [$d['email']])) $this->fail('Račun s tem e-naslovom že obstaja.');
        $id = DB::insert('users', $d + ['role' => 'client', 'balance' => 0, 'created_at' => date('Y-m-d H:i:s')]);
        Activity::log('auth.register', 'Nov klientski račun ' . $d['email'], $id);
        Auth::attempt($d['email'], (string)$_POST['password']);
        $this->ok('Dobrodošli! Račun je ustvarjen.', '/client');
    }

    public function logout(): never
    {
        Auth::logout();
        redirect('/login');
    }
}
