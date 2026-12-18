<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** Dynadot API3 (JSON). https://www.dynadot.com/domain/api3.html */
final class Dynadot extends AbstractRegistrar
{
    public static function meta(): array
    {
        return [
            'name' => 'Dynadot',
            'website' => 'https://www.dynadot.com',
            'color' => '#2f7de1',
            'description' => 'API3 s ključem; uporablja privzete kontakte računa.',
            'fields' => [
                ['key' => 'api_key', 'label' => 'API ključ', 'type' => 'password'],
            ],
            'capabilities' => ['register', 'renew', 'nameservers', 'lock', 'autorenew', 'epp', 'dns', 'sync'],
        ];
    }

    private function call(string $command, array $params = []): array
    {
        $res = Http::request('GET', 'https://api.dynadot.com/api3.json', [], null, ['key' => $this->cred('api_key'), 'command' => $command] + $params);
        $data = $res->json();
        if (!is_array($data)) throw new RegistrarException("Dynadot: neveljaven odgovor (HTTP {$res->status})");
        $inner = reset($data);
        $code = (string)($inner['ResponseCode'] ?? $inner['ResponseHeader']['ResponseCode'] ?? '0');
        if ($code !== '0') throw new RegistrarException('Dynadot: ' . ($inner['Error'] ?? $inner['ResponseHeader']['Error'] ?? 'napaka'));
        return $inner;
    }

    public function testConnection(): string
    {
        $r = $this->call('get_account_balance');
        return 'Povezava z Dynadot uspešna.';
    }

    public function checkAvailability(array $domains): array
    {
        $p = ['show_price' => '1', 'currency' => 'EUR'];
        foreach (array_values($domains) as $i => $d) $p["domain$i"] = $d;
        $r = $this->call('search', $p);
        return array_map(fn($x) => ['domain' => $x['DomainName'], 'available' => ($x['Available'] ?? 'no') === 'yes', 'price' => isset($x['Price']) ? (float)preg_replace('/[^0-9.]/', '', $x['Price']) : null], $r['SearchResults'] ?? []);
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        $this->call('register', ['domain' => $domain, 'duration' => $years, 'currency' => 'EUR']);
        if ($nameservers) $this->setNameservers($domain, $nameservers);
        return ['expires_at' => date('Y-m-d', strtotime("+$years years"))];
    }

    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $r = $this->call('renew', ['domain' => $domain, 'duration' => $years, 'currency' => 'EUR']);
        return ['expires_at' => self::date($r['RenewContent']['Expiration'] ?? $r['Expiration'] ?? null)];
    }

    public function getInfo(string $domain): array
    {
        $r = $this->call('domain_info', ['domain' => $domain]);
        $d = $r['DomainInfo'] ?? [];
        $ns = array_column($d['NameServerSettings']['NameServers'] ?? [], 'ServerName');
        return [
            'expires_at' => self::date($d['Expiration'] ?? null), 'status' => 'active',
            'nameservers' => array_values(array_filter($ns)),
            'locked' => isset($d['Locked']) ? $d['Locked'] === 'yes' : null,
            'auto_renew' => isset($d['RenewOption']) ? $d['RenewOption'] === 'auto-renew' : null,
        ];
    }

    public function listDomains(): array
    {
        $r = $this->call('list_domain');
        return array_map(fn($d) => ['domain' => $d['Name'], 'expires_at' => self::date($d['Expiration'] ?? null), 'status' => 'active'], $r['MainDomains'] ?? []);
    }

    public function setNameservers(string $domain, array $nameservers): void
    {
        $p = ['domain' => $domain];
        foreach (array_values($nameservers) as $i => $n) $p["ns$i"] = $n;
        $this->call('set_ns', $p);
    }

    public function setLock(string $domain, bool $locked): void
    {
        $locked ? $this->call('lock_domain', ['domain' => $domain]) : $this->call('set_unlock_domain', ['domain' => $domain]);
    }

    public function setAutoRenew(string $domain, bool $enabled): void { $this->call('set_renew_option', ['domain' => $domain, 'renew_option' => $enabled ? 'auto' : 'donot']); }

    public function getAuthCode(string $domain): string { return (string)($this->call('get_transfer_auth_code', ['domain' => $domain])['AuthCode'] ?? ''); }

    public function getDns(string $domain): array
    {
        $r = $this->call('get_dns', ['domain' => $domain]);
        $out = [];
        foreach (($r['GetDns']['NameServerSettings']['MainDomains'] ?? []) as $x) $out[] = ['type' => strtoupper($x['RecordType']), 'host' => '@', 'value' => $x['Value'], 'ttl' => 3600, 'priority' => isset($x['Value2']) ? (int)$x['Value2'] : null];
        foreach (($r['GetDns']['NameServerSettings']['SubDomains'] ?? []) as $x) $out[] = ['type' => strtoupper($x['RecordType']), 'host' => $x['Subhost'], 'value' => $x['Value'], 'ttl' => 3600, 'priority' => isset($x['Value2']) ? (int)$x['Value2'] : null];
        return $out;
    }

    public function setDns(string $domain, array $records): void
    {
        $p = ['domain' => $domain]; $m = 0; $s = 0;
        foreach ($records as $r) {
            if ($r['host'] === '@' || $r['host'] === '') {
                $p["main_record_type$m"] = strtolower($r['type']); $p["main_record$m"] = $r['value'];
                if ($r['type'] === 'MX') $p["main_recordx$m"] = $r['priority'] ?? 10;
                $m++;
            } else {
                $p["subdomain$s"] = $r['host']; $p["sub_record_type$s"] = strtolower($r['type']); $p["sub_record$s"] = $r['value'];
                if ($r['type'] === 'MX') $p["sub_recordx$s"] = $r['priority'] ?? 10;
                $s++;
            }
        }
        $this->call('set_dns2', $p);
    }
}
