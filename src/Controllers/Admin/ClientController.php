<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Activity;
use App\Core\DB;
use App\Services\DomainService;

final class ClientController extends Controller
{
    public function index(): string
    {
        $q = trim((string)input('q', ''));
        $sql = "SELECT u.*, (SELECT COUNT(*) FROM domains d WHERE d.user_id = u.id) AS domain_count FROM users u WHERE u.role = 'client'";
        $params = [];
        if ($q !== '') { $sql .= ' AND (u.email LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.company LIKE ?)'; $params = array_fill(0, 4, "%$q%"); }
        return view('admin/clients', ['title' => 'Klienti', 'q' => $q] + $this->paginate($sql . ' ORDER BY u.id DESC', $params));
    }

    public function create(): string { return view('admin/client-form', ['title' => 'Nov klient', 'client' => null]); }

    public function store(): never
    {
        $d = $this->profileData(true);
        if (DB::value('SELECT id FROM users WHERE email = ?', [$d['email']])) $this->fail('E-naslov je že v uporabi.');
        $id = DB::insert('users', $d + ['role' => 'client', 'status' => 'active', 'created_at' => date('Y-m-d H:i:s')]);
        Activity::log('client.create', "Ustvarjen klient {$d['email']}");
        $this->ok('Klient ustvarjen.', "/admin/clients/$id");
    }

    private function find(string $id): array
    {
        return DB::one("SELECT * FROM users WHERE id = ? AND role = 'client'", [(int)$id]) ?? $this->fail('Klient ne obstaja.', '/admin/clients');
    }

    public function show(string $id): string
    {
        $c = $this->find($id);
        return view('admin/client-show', [
            'title' => $c['first_name'] . ' ' . $c['last_name'], 'client' => $c,
            'domains' => DB::all('SELECT d.*, r.label AS registrar_label FROM domains d LEFT JOIN registrars r ON r.id = d.registrar_id WHERE d.user_id = ? ORDER BY d.expires_at', [$c['id']]),
            'transactions' => DB::all('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 20', [$c['id']]),
            'stats' => DomainService::stats((int)$c['id']),
        ]);
    }

    public function edit(string $id): string { return view('admin/client-form', ['title' => 'Uredi klienta', 'client' => $this->find($id)]); }

    public function update(string $id): never
    {
        $c = $this->find($id);
        $d = $this->profileData();
        if (DB::value('SELECT id FROM users WHERE email = ? AND id <> ?', [$d['email'], $c['id']])) $this->fail('E-naslov je že v uporabi.');
        $d['status'] = input('status') === 'suspended' ? 'suspended' : 'active';
        DB::update('users', $d, 'id = ?', [$c['id']]);
        Activity::log('client.update', "Posodobljen klient {$d['email']}");
        $this->ok('Podatki shranjeni.', "/admin/clients/{$c['id']}");
    }

    public function credit(string $id): never
    {
        $c = $this->find($id);
        $amount = round((float)str_replace(',', '.', (string)input('amount')), 2);
        if ($amount == 0.0) $this->fail('Znesek ne sme biti 0.');
        $desc = trim((string)input('description')) ?: ($amount > 0 ? 'Polog dobroimetja' : 'Bremenitev');
        try { DomainService::charge((int)$c['id'], $amount, $amount > 0 ? 'credit' : 'debit', $desc); }
        catch (\Throwable $e) { $this->fail($e->getMessage()); }
        Activity::log('client.credit', "{$c['email']}: " . money($amount) . " – $desc");
        $this->ok('Stanje posodobljeno.');
    }
}
