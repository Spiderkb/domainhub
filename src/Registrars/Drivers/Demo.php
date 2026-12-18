<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** Simuliran registrar za preizkus vmesnika brez pravih API ključev. Podatki v storage/demo-registry.json. */
final class Demo extends AbstractRegistrar
{
    public static function meta(): array
    {
        return [
            'name' => 'Demo registrar',
            'website' => '#',
            'color' => '#64748b',
            'description' => 'Simulacija za testiranje. Ne izvaja pravih registracij.',
            'fields' => [],
            'capabilities' => ['register', 'renew', 'transfer', 'nameservers', 'lock', 'autorenew', 'epp', 'dns', 'sync'],
        ];
    }

    private function file(): string { return BASE_PATH . '/storage/demo-registry.json'; }
    private function load(): array { return is_file($this->file()) ? (json_decode((string)file_get_contents($this->file()), true) ?: []) : []; }
    private function save(array $d): void { file_put_contents($this->file(), json_encode($d, JSON_PRETTY_PRINT), LOCK_EX); }

    private function mutate(string $domain, callable $fn): array
    {
        $all = $this->load();
        if (!isset($all[$domain])) throw new RegistrarException("Demo: domena $domain ne obstaja");
        $all[$domain] = $fn($all[$domain]);
        $this->save($all);
        return $all[$domain];
    }

    public function testConnection(): string { return 'Demo registrar je vedno na voljo.'; }

    public function checkAvailability(array $domains): array
    {
        $all = $this->load();
        return array_map(function ($d) use ($all) {
            [$sld] = self::split($d);
            $taken = isset($all[$d]) || strlen($sld) <= 3 || in_array($sld, ['google', 'facebook', 'amazon', 'test', 'example'], true) || crc32($d) % 4 === 0;
            return ['domain' => $d, 'available' => !$taken, 'premium' => !$taken && strlen($sld) <= 5, 'price' => null];
        }, $domains);
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        $all = $this->load();
        if (isset($all[$domain])) throw new RegistrarException('Demo: domena je že registrirana');
        $all[$domain] = [
            'expires_at' => date('Y-m-d', strtotime("+$years years")), 'nameservers' => $nameservers ?: ['ns1.demo-dns.net', 'ns2.demo-dns.net'],
            'locked' => true, 'auto_renew' => false, 'auth' => strtoupper(bin2hex(random_bytes(6))),
            'dns' => [['type' => 'A', 'host' => '@', 'value' => '192.0.2.10', 'ttl' => 3600, 'priority' => null], ['type' => 'CNAME', 'host' => 'www', 'value' => $domain, 'ttl' => 3600, 'priority' => null]],
        ];
        $this->save($all);
        return ['order_id' => 'DEMO-' . random_int(100000, 999999), 'expires_at' => $all[$domain]['expires_at']];
    }

    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $d = $this->mutate($domain, fn($d) => ['expires_at' => date('Y-m-d', strtotime($d['expires_at'] . " +$years years"))] + $d);
        return ['expires_at' => $d['expires_at']];
    }

    public function transfer(string $domain, string $authCode, array $contact): array
    {
        if (strlen($authCode) < 6) throw new RegistrarException('Demo: neveljavna EPP koda');
        return $this->register($domain, 1, $contact, []);
    }

    public function getInfo(string $domain): array
    {
        $d = $this->load()[$domain] ?? throw new RegistrarException("Demo: domena $domain ne obstaja");
        return ['expires_at' => $d['expires_at'], 'status' => strtotime($d['expires_at']) < time() ? 'expired' : 'active', 'nameservers' => $d['nameservers'], 'locked' => $d['locked'], 'auto_renew' => $d['auto_renew']];
    }

    public function listDomains(): array
    {
        $out = [];
        foreach ($this->load() as $name => $d) $out[] = ['domain' => $name, 'expires_at' => $d['expires_at'], 'status' => 'active'];
        return $out;
    }

    public function setNameservers(string $domain, array $nameservers): void { $this->mutate($domain, fn($d) => ['nameservers' => array_values($nameservers)] + $d); }
    public function setLock(string $domain, bool $locked): void { $this->mutate($domain, fn($d) => ['locked' => $locked] + $d); }
    public function setAutoRenew(string $domain, bool $enabled): void { $this->mutate($domain, fn($d) => ['auto_renew' => $enabled] + $d); }
    public function getAuthCode(string $domain): string { return $this->load()[$domain]['auth'] ?? ''; }
    public function getDns(string $domain): array { return $this->load()[$domain]['dns'] ?? []; }
    public function setDns(string $domain, array $records): void { $this->mutate($domain, fn($d) => ['dns' => array_values($records)] + $d); }
}
