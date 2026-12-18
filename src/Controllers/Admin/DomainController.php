<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Activity;
use App\Core\DB;
use App\Core\Auth;
use App\Services\DomainService;

final class DomainController extends Controller
{
    public function index(): string
    {
        $q = trim((string)input('q', ''));
        $status = (string)input('status', '');
        $reg = (int)input('registrar', 0);
        $sql = 'SELECT d.*, u.first_name, u.last_name, u.email, r.label AS registrar_label, r.driver FROM domains d LEFT JOIN users u ON u.id = d.user_id LEFT JOIN registrars r ON r.id = d.registrar_id WHERE 1=1';
        $p = [];
        if ($q !== '') { $sql .= ' AND (d.name LIKE ? OR u.email LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
        if ($status === 'expiring') { $sql .= ' AND d.expires_at BETWEEN ? AND ?'; $p[] = date('Y-m-d'); $p[] = date('Y-m-d', strtotime('+30 days')); }
        elseif ($status === 'unassigned') { $sql .= ' AND d.user_id IS NULL'; }
        elseif ($status !== '') { $sql .= ' AND d.status = ?'; $p[] = $status; }
        if ($reg) { $sql .= ' AND d.registrar_id = ?'; $p[] = $reg; }
        return view('admin/domains', [
            'title' => 'Domene', 'q' => $q, 'status' => $status, 'registrar' => $reg,
            'registrars' => DB::all('SELECT id, label FROM registrars WHERE enabled = 1 ORDER BY label'),
            'clients' => DB::all("SELECT id, first_name, last_name, email FROM users WHERE role = 'client' ORDER BY first_name"),
        ] + $this->paginate($sql . ' ORDER BY d.expires_at IS NULL, d.expires_at ASC', $p, 25));
    }

    /** Ročno dodajanje obstoječe domene (npr. že registrirane pri registrarju). */
    public function store(): never
    {
        $name = DomainService::normalize((string)input('name'));
        if (!DomainService::isValid($name)) $this->fail('Neveljavno ime domene.');
        if (DB::value('SELECT id FROM domains WHERE name = ?', [$name])) $this->fail('Domena že obstaja.');
        $id = DB::insert('domains', [
            'name' => $name, 'user_id' => ((int)input('user_id')) ?: null, 'registrar_id' => ((int)input('registrar_id')) ?: null,
            'status' => 'active', 'expires_at' => input('expires_at') ?: null, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        Activity::log('domain.create', "Ročno dodana domena $name", null, $id);
        if (input('registrar_id')) {
            try { DomainService::sync(DB::one('SELECT * FROM domains WHERE id = ?', [$id])); }
            catch (\Throwable $e) { flash('warning', 'Domena dodana, a sinhronizacija ni uspela: ' . $e->getMessage()); redirect("/admin/domains/$id"); }
        }
        $this->ok('Domena dodana.', "/admin/domains/$id");
    }

    public function update(string $id): never
    {
        $d = DB::one('SELECT * FROM domains WHERE id = ?', [(int)$id]) ?? $this->fail('Domena ne obstaja.');
        $statuses = ['active', 'pending', 'expired', 'transfer', 'cancelled', 'suspended'];
        DB::update('domains', [
            'user_id' => ((int)input('user_id')) ?: null,
            'registrar_id' => ((int)input('registrar_id')) ?: null,
            'status' => in_array(input('status'), $statuses, true) ? input('status') : $d['status'],
            'expires_at' => input('expires_at') ?: null,
            'notes' => (string)input('notes', ''),
        ], 'id = ?', [$d['id']]);
        Activity::log('domain.admin_update', "Admin posodobil {$d['name']}", null, (int)$d['id']);
        $this->ok('Domena posodobljena.');
    }

    public function destroy(string $id): never
    {
        $d = DB::one('SELECT * FROM domains WHERE id = ?', [(int)$id]) ?? $this->fail('Domena ne obstaja.');
        DB::run('DELETE FROM domains WHERE id = ?', [$d['id']]);
        Activity::log('domain.delete', "Domena {$d['name']} odstranjena iz sistema (pri registrarju ostane)");
        $this->ok('Domena odstranjena iz sistema.', '/admin/domains');
    }

    public function bulkSync(): never
    {
        $rows = DB::all('SELECT * FROM domains WHERE registrar_id IS NOT NULL ORDER BY last_synced_at IS NOT NULL, last_synced_at ASC LIMIT 50');
        $ok = $err = 0;
        foreach ($rows as $r) { try { DomainService::sync($r); $ok++; } catch (\Throwable) { $err++; } }
        $this->ok("Sinhronizirano $ok domen" . ($err ? ", $err napak" : '') . '.');
    }
}
