<?php
declare(strict_types=1);
namespace App\Controllers\Client;

use App\Controllers\Controller;
use App\Core\Auth;
use App\Core\DB;
use App\Services\DomainService;

final class ClientController extends Controller
{
    public function dashboard(): string
    {
        $u = Auth::user();
        return view('client/dashboard', [
            'title' => 'Pregled', 'user' => $u,
            'stats' => DomainService::stats((int)$u['id']),
            'domains' => DB::all('SELECT * FROM domains WHERE user_id = ? ORDER BY expires_at IS NULL, expires_at ASC LIMIT 6', [$u['id']]),
            'tlds' => DB::all('SELECT * FROM tlds WHERE enabled = 1 AND featured = 1 ORDER BY register_price LIMIT 6'),
            'transactions' => DB::all('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$u['id']]),
        ]);
    }

    public function domains(): string
    {
        $u = Auth::user();
        $q = trim((string)input('q', ''));
        $sql = 'SELECT * FROM domains WHERE user_id = ?';
        $p = [$u['id']];
        if ($q !== '') { $sql .= ' AND name LIKE ?'; $p[] = "%$q%"; }
        return view('client/domains', ['title' => 'Moje domene', 'q' => $q] + $this->paginate($sql . ' ORDER BY expires_at IS NULL, expires_at ASC', $p));
    }

    public function search(): string
    {
        return view('client/search', [
            'title' => 'Registriraj domeno', 'q' => (string)input('q', ''),
            'tlds' => DB::all('SELECT * FROM tlds WHERE enabled = 1 ORDER BY featured DESC, tld'),
        ]);
    }

    public function check(): array
    {
        $q = (string)input('q', '');
        if (mb_strlen($q) < 2) return ['ok' => true, 'results' => []];
        try { return ['ok' => true, 'results' => DomainService::search($q)]; }
        catch (\Throwable $e) { http_response_code(422); return ['ok' => false, 'error' => $e->getMessage()]; }
    }

    public function register(): never
    {
        try { $id = DomainService::register(Auth::user(), (string)input('domain'), (int)input('years', 1)); }
        catch (\Throwable $e) { $this->fail($e->getMessage()); }
        $this->ok('Čestitamo! Domena je registrirana.', "/client/domains/$id");
    }

    public function transferForm(): string { return view('client/transfer', ['title' => 'Prenos domene', 'tlds' => DB::all('SELECT * FROM tlds WHERE enabled = 1 AND transfer_price >= 0 ORDER BY tld')]); }

    public function transfer(): never
    {
        try { $id = DomainService::transfer(Auth::user(), (string)input('domain'), trim((string)($_POST['auth_code'] ?? ''))); }
        catch (\Throwable $e) { $this->fail($e->getMessage()); }
        $this->ok('Prenos je sprožen. Status spremljajte na strani domene.', "/client/domains/$id");
    }

    public function billing(): string
    {
        $u = Auth::user();
        return view('client/billing', ['title' => 'Dobroimetje', 'user' => $u, 'stripe' => \App\Payments\Stripe::enabled(), 'testMode' => \App\Payments\Stripe::testMode(), 'min' => \App\Payments\Stripe::minAmount(), 'max' => \App\Payments\Stripe::maxAmount()] + $this->paginate('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC', [$u['id']]));
    }

    public function profile(): string { return view('client/profile', ['title' => 'Profil', 'user' => Auth::user()]); }

    public function saveProfile(): never
    {
        $d = $this->profileData();
        if (DB::value('SELECT id FROM users WHERE email = ? AND id <> ?', [$d['email'], Auth::id()])) $this->fail('E-naslov je že v uporabi.');
        DB::update('users', $d, 'id = ?', [Auth::id()]);
        $this->ok('Profil posodobljen.');
    }
}
