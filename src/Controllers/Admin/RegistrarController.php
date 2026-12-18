<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Controllers\Controller;
use App\Core\Activity;
use App\Core\Crypto;
use App\Core\DB;
use App\Registrars\RegistrarFactory;
use App\Services\DomainService;

final class RegistrarController extends Controller
{
    public function index(): string
    {
        $rows = DB::all('SELECT r.*, (SELECT COUNT(*) FROM domains d WHERE d.registrar_id = r.id) AS domain_count FROM registrars r ORDER BY r.enabled DESC, r.label');
        foreach ($rows as &$r) $r['meta'] = RegistrarFactory::meta($r['driver']);
        return view('admin/registrars', ['title' => 'Registrarji', 'registrars' => $rows]);
    }

    private function find(string $id): array
    {
        return DB::one('SELECT * FROM registrars WHERE id = ?', [(int)$id]) ?? $this->fail('Registrar ne obstaja.', '/admin/registrars');
    }

    public function edit(string $id): string
    {
        $r = $this->find($id);
        $creds = $r['credentials'] ? (json_decode(Crypto::decrypt($r['credentials']), true) ?: []) : [];
        return view('admin/registrar-edit', ['title' => $r['label'], 'registrar' => $r, 'meta' => RegistrarFactory::meta($r['driver']), 'creds' => $creds]);
    }

    public function update(string $id): never
    {
        $r = $this->find($id);
        $meta = RegistrarFactory::meta($r['driver']);
        $old = $r['credentials'] ? (json_decode(Crypto::decrypt($r['credentials']), true) ?: []) : [];
        $creds = [];
        foreach ($meta['fields'] as $f) {
            $v = trim((string)($_POST['cred'][$f['key']] ?? ''));
            // prazno geslo pomeni "ohrani obstoječe"
            $creds[$f['key']] = ($f['type'] === 'password' && $v === '') ? ($old[$f['key']] ?? '') : $v;
        }
        $enabled = !empty($_POST['enabled']) ? 1 : 0;
        $default = !empty($_POST['is_default']) ? 1 : 0;
        DB::transaction(function () use ($r, $creds, $enabled, $default) {
            if ($default) DB::run('UPDATE registrars SET is_default = 0');
            DB::update('registrars', [
                'label' => trim((string)input('label')) ?: $r['label'],
                'credentials' => Crypto::encrypt(json_encode($creds)),
                'sandbox' => !empty($_POST['sandbox']) ? 1 : 0,
                'enabled' => $enabled, 'is_default' => $default && $enabled ? 1 : 0,
            ], 'id = ?', [$r['id']]);
        });
        Activity::log('registrar.update', "Posodobljen registrar {$r['label']}");
        $this->ok('Nastavitve registrarja shranjene.', "/admin/registrars/{$r['id']}");
    }

    public function test(string $id): never
    {
        $r = $this->find($id);
        try {
            $msg = RegistrarFactory::fromRow($r)->testConnection();
            DB::update('registrars', ['last_test_ok' => 1, 'last_test_at' => date('Y-m-d H:i:s'), 'last_test_message' => $msg], 'id = ?', [$r['id']]);
            $this->ok($msg);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            if (str_starts_with($msg, 'Napaka povezave') && ($ip = \App\Core\Http::publicIp())) $msg .= " Javni IP tega strežnika: $ip";
            DB::update('registrars', ['last_test_ok' => 0, 'last_test_at' => date('Y-m-d H:i:s'), 'last_test_message' => mb_substr($msg, 0, 500)], 'id = ?', [$r['id']]);
            $this->fail('Test povezave ni uspel: ' . $msg);
        }
    }

    public function import(string $id): never
    {
        $r = $this->find($id);
        try { [$new, $upd] = DomainService::importFromRegistrar((int)$r['id']); }
        catch (\Throwable $e) { $this->fail('Uvoz ni uspel: ' . $e->getMessage()); }
        $this->ok("Uvoz končan: $new novih, $upd posodobljenih domen.");
    }

    public function diagnose(string $id): string
    {
        $r = $this->find($id);
        @set_time_limit(90);
        $steps = \App\Services\Diagnostics::run($r);
        \App\Core\Activity::log('registrar.diagnose', "Diagnostika povezave: {$r['label']}");
        return view('admin/registrar-diagnose', ['title' => 'Diagnostika – ' . $r['label'], 'registrar' => $r, 'meta' => RegistrarFactory::meta($r['driver']), 'steps' => $steps]);
    }
}
