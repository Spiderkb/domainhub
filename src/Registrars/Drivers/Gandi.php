<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** Gandi API v5 + LiveDNS. https://api.gandi.net/docs/ */
final class Gandi extends AbstractRegistrar
{
    public static function meta(): array
    {
        return [
            'name' => 'Gandi',
            'website' => 'https://www.gandi.net',
            'color' => '#6640fe',
            'description' => 'Evropski registrar z REST API v5 in LiveDNS (Personal Access Token).',
            'fields' => [
                ['key' => 'token', 'label' => 'Personal Access Token', 'type' => 'password'],
                ['key' => 'sharing_id', 'label' => 'Sharing ID organizacije (neobvezno)', 'type' => 'text', 'optional' => true],
            ],
            'capabilities' => ['register', 'renew', 'transfer', 'nameservers', 'lock', 'autorenew', 'epp', 'dns', 'sync'],
        ];
    }

    private function req(string $method, string $path, ?array $body = null, array $query = []): mixed
    {
        $base = $this->sandbox ? 'https://api.sandbox.gandi.net/v5' : 'https://api.gandi.net/v5';
        if (!empty($this->credentials['sharing_id'])) $query['sharing_id'] = $this->credentials['sharing_id'];
        $res = Http::json($method, $base . $path, ['Authorization' => 'Bearer ' . $this->cred('token')], $body, $query);
        $data = $res->json();
        if (!$res->ok()) throw new RegistrarException('Gandi: ' . ($data['message'] ?? $data['errors'][0]['description'] ?? "HTTP {$res->status}"));
        return $data;
    }

    private static function owner(array $c): array
    {
        return ['given' => $c['first_name'], 'family' => $c['last_name'], 'email' => $c['email'], 'phone' => $c['phone'], 'streetaddr' => $c['address'], 'city' => $c['city'], 'zip' => $c['zip'], 'country' => strtoupper($c['country']), 'type' => empty($c['company']) ? 'individual' : 'company', 'orgname' => $c['company'] ?: null];
    }

    public function testConnection(): string
    {
        $this->req('GET', '/domain/domains', null, ['per_page' => 1]);
        return 'Povezava z Gandi uspešna.';
    }

    public function checkAvailability(array $domains): array
    {
        $out = [];
        foreach ($domains as $d) {
            $r = $this->req('GET', '/domain/check', null, ['name' => $d, 'currency' => 'EUR']);
            $p = $r['products'][0] ?? [];
            $out[] = ['domain' => $d, 'available' => ($p['status'] ?? '') === 'available', 'price' => $p['prices'][0]['price_after_taxes'] ?? null];
        }
        return $out;
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        $body = ['fqdn' => $domain, 'duration' => $years, 'owner' => array_filter(self::owner($contact), fn($v) => $v !== null)];
        if ($nameservers) $body['nameservers'] = array_values($nameservers);
        $this->req('POST', '/domain/domains', $body);
        return ['expires_at' => date('Y-m-d', strtotime("+$years years"))];
    }

    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $this->req('POST', "/domain/domains/$domain/renew", ['duration' => $years]);
        return ['expires_at' => $currentExpiry ? date('Y-m-d', strtotime("$currentExpiry +$years years")) : null];
    }

    public function transfer(string $domain, string $authCode, array $contact): array
    {
        $this->req('POST', '/domain/transferin', ['fqdn' => $domain, 'authinfo' => $authCode, 'owner' => array_filter(self::owner($contact), fn($v) => $v !== null)]);
        return [];
    }

    public function getInfo(string $domain): array
    {
        $d = $this->req('GET', "/domain/domains/$domain");
        return [
            'expires_at' => self::date($d['dates']['registry_ends_at'] ?? null), 'status' => 'active',
            'nameservers' => $d['nameservers'] ?? [],
            'locked' => in_array('clientTransferProhibited', $d['status'] ?? [], true),
            'auto_renew' => $d['autorenew']['enabled'] ?? null,
        ];
    }

    public function listDomains(): array
    {
        $r = $this->req('GET', '/domain/domains', null, ['per_page' => 500]);
        return array_map(fn($d) => ['domain' => $d['fqdn'], 'expires_at' => self::date($d['dates']['registry_ends_at'] ?? null), 'status' => 'active'], $r);
    }

    public function setNameservers(string $domain, array $nameservers): void { $this->req('PUT', "/domain/domains/$domain/nameservers", ['nameservers' => array_values($nameservers)]); }
    public function setLock(string $domain, bool $locked): void { $this->req('PATCH', "/domain/domains/$domain/status", ['clientTransferProhibited' => $locked]); }
    public function setAutoRenew(string $domain, bool $enabled): void { $this->req('PATCH', "/domain/domains/$domain/autorenew", ['enabled' => $enabled]); }
    public function getAuthCode(string $domain): string { return (string)($this->req('GET', "/domain/domains/$domain")['authinfo'] ?? ''); }

    public function getDns(string $domain): array
    {
        $out = [];
        foreach ($this->req('GET', "/livedns/domains/$domain/records") as $set) {
            foreach ($set['rrset_values'] as $v) {
                $prio = null;
                if ($set['rrset_type'] === 'MX' && preg_match('/^(\d+)\s+(.+)$/', $v, $m)) { $prio = (int)$m[1]; $v = $m[2]; }
                $out[] = ['type' => $set['rrset_type'], 'host' => $set['rrset_name'], 'value' => $v, 'ttl' => (int)$set['rrset_ttl'], 'priority' => $prio];
            }
        }
        return $out;
    }

    public function setDns(string $domain, array $records): void
    {
        $sets = [];
        foreach ($records as $r) {
            $k = $r['host'] . '|' . $r['type'];
            $sets[$k] ??= ['rrset_name' => $r['host'], 'rrset_type' => $r['type'], 'rrset_ttl' => max(300, (int)$r['ttl']), 'rrset_values' => []];
            $sets[$k]['rrset_values'][] = $r['type'] === 'MX' ? (($r['priority'] ?? 10) . ' ' . $r['value']) : $r['value'];
        }
        $this->req('PUT', "/livedns/domains/$domain/records", ['items' => array_values($sets)]);
    }
}
