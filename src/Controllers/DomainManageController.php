<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Activity;
use App\Core\Auth;
use App\Core\DB;
use App\Registrars\RegistrarFactory;
use App\Services\DomainService;

/** Upravljanje posamezne domene – skupno za admin (/admin/domains/…) in klienta (/client/domains/…). */
final class DomainManageController extends Controller
{
    private function area(): string { return Auth::isAdmin() ? 'admin' : 'client'; }

    private function find(string $id): array
    {
        $d = DB::one('SELECT d.*, r.label AS registrar_label, r.driver AS registrar_driver FROM domains d LEFT JOIN registrars r ON r.id = d.registrar_id WHERE d.id = ?', [(int)$id]);
        if (!$d || (!Auth::isAdmin() && (int)$d['user_id'] !== Auth::id())) {
            http_response_code(404);
            echo view('errors', ['code' => 404, 'message' => 'Domena ne obstaja'], null);
            exit;
        }
        return $d;
    }

    private function caps(array $d): array
    {
        return $d['registrar_driver'] ? RegistrarFactory::meta($d['registrar_driver'])['capabilities'] : [];
    }

    private function run(array $d, string $okMsg, callable $fn): never
    {
        try {
            $fn(DomainService::driverFor($d));
        } catch (\Throwable $e) {
            Activity::log('domain.error', "{$d['name']}: " . $e->getMessage(), null, (int)$d['id']);
            $this->fail($e->getMessage());
        }
        Activity::log('domain.update', "{$d['name']}: $okMsg", null, (int)$d['id']);
        $this->ok($okMsg);
    }

    public function show(string $id): string
    {
        $d = $this->find($id);
        $tld = DB::one('SELECT * FROM tlds WHERE tld = ?', [DomainService::tldOf($d['name'])]);
        $data = [
            'title' => $d['name'], 'domain' => $d, 'caps' => $this->caps($d), 'area' => $this->area(), 'tld' => $tld,
            'nameservers' => json_decode((string)$d['nameservers'], true) ?: [],
            'log' => DB::all('SELECT * FROM activity_log WHERE domain_id = ? ORDER BY id DESC LIMIT 15', [$d['id']]),
        ];
        if (Auth::isAdmin()) {
            $data['clients'] = DB::all("SELECT id, first_name, last_name, email FROM users WHERE role = 'client' ORDER BY first_name");
            $data['registrars'] = DB::all('SELECT id, label FROM registrars ORDER BY label');
        }
        return view('shared/domain', $data);
    }

    public function nameservers(string $id): never
    {
        $d = $this->find($id);
        $ns = array_values(array_unique(array_filter(array_map(fn($n) => strtolower(trim((string)$n)), (array)($_POST['ns'] ?? [])))));
        if (count($ns) < 2) $this->fail('Vnesite vsaj dva imenska strežnika.');
        foreach ($ns as $n) if (!DomainService::isValid($n)) $this->fail("Neveljaven imenski strežnik: $n");
        $this->run($d, 'Imenski strežniki posodobljeni.', function ($drv) use ($d, $ns) {
            $drv->setNameservers($d['name'], $ns);
            DB::update('domains', ['nameservers' => json_encode($ns)], 'id = ?', [$d['id']]);
        });
    }

    public function lock(string $id): never
    {
        $d = $this->find($id);
        $lock = !$d['locked'];
        $this->run($d, $lock ? 'Domena zaklenjena.' : 'Domena odklenjena za prenos.', function ($drv) use ($d, $lock) {
            $drv->setLock($d['name'], $lock);
            DB::update('domains', ['locked' => $lock ? 1 : 0], 'id = ?', [$d['id']]);
        });
    }

    public function autorenew(string $id): never
    {
        $d = $this->find($id);
        $on = !$d['auto_renew'];
        $this->run($d, $on ? 'Samodejno podaljšanje vklopljeno.' : 'Samodejno podaljšanje izklopljeno.', function ($drv) use ($d, $on) {
            if (in_array('autorenew', $this->caps($d), true)) $drv->setAutoRenew($d['name'], $on);
            DB::update('domains', ['auto_renew' => $on ? 1 : 0], 'id = ?', [$d['id']]);
        });
    }

    public function epp(string $id): array
    {
        $d = $this->find($id);
        try {
            $code = DomainService::driverFor($d)->getAuthCode($d['name']);
            Activity::log('domain.epp', "{$d['name']}: prikazana EPP koda", null, (int)$d['id']);
            return ['ok' => true, 'code' => $code];
        } catch (\Throwable $e) {
            http_response_code(422);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function dns(string $id): array
    {
        $d = $this->find($id);
        try { return ['ok' => true, 'records' => DomainService::driverFor($d)->getDns($d['name'])]; }
        catch (\Throwable $e) { http_response_code(422); return ['ok' => false, 'error' => $e->getMessage()]; }
    }

    public function saveDns(string $id): array
    {
        $d = $this->find($id);
        $payload = json_decode((string)file_get_contents('php://input'), true);
        $records = [];
        $allowed = ['A', 'AAAA', 'CNAME', 'MX', 'TXT', 'SRV', 'CAA', 'NS'];
        foreach ((array)($payload['records'] ?? []) as $r) {
            $type = strtoupper((string)($r['type'] ?? ''));
            $value = trim((string)($r['value'] ?? ''));
            if (!in_array($type, $allowed, true) || $value === '') continue;
            $host = trim((string)($r['host'] ?? '@')) ?: '@';
            if (!preg_match('/^(@|\*|[a-z0-9_*.-]+)$/i', $host)) { http_response_code(422); return ['ok' => false, 'error' => "Neveljaven gostitelj: $host"]; }
            if ($type === 'A' && !filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) { http_response_code(422); return ['ok' => false, 'error' => "Neveljaven IPv4: $value"]; }
            if ($type === 'AAAA' && !filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) { http_response_code(422); return ['ok' => false, 'error' => "Neveljaven IPv6: $value"]; }
            $records[] = ['type' => $type, 'host' => $host, 'value' => $value, 'ttl' => max(60, (int)($r['ttl'] ?? 3600)), 'priority' => $type === 'MX' || $type === 'SRV' ? (int)($r['priority'] ?? 10) : null];
        }
        try {
            DomainService::driverFor($d)->setDns($d['name'], $records);
            Activity::log('domain.dns', "{$d['name']}: shranjenih " . count($records) . ' DNS zapisov', null, (int)$d['id']);
            return ['ok' => true, 'message' => 'DNS zapisi shranjeni.'];
        } catch (\Throwable $e) { http_response_code(422); return ['ok' => false, 'error' => $e->getMessage()]; }
    }

    public function renew(string $id): never
    {
        $d = $this->find($id);
        $years = (int)input('years', 1);
        try { DomainService::renew($d, $years, !Auth::isAdmin() || !empty($_POST['charge'])); }
        catch (\Throwable $e) { $this->fail($e->getMessage()); }
        $this->ok("Domena podaljšana za $years " . ($years === 1 ? 'leto' : 'let') . '.');
    }

    public function sync(string $id): never
    {
        $d = $this->find($id);
        try { DomainService::sync($d); } catch (\Throwable $e) { $this->fail('Sinhronizacija ni uspela: ' . $e->getMessage()); }
        $this->ok('Podatki osveženi pri registrarju.');
    }
}
