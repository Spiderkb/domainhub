<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/**
 * Cloudflare Registrar (cenovni registrar brez pribitka).
 * API omogoča upravljanje obstoječih domen in DNS; nove registracije potekajo prek nadzorne plošče Cloudflare.
 * https://developers.cloudflare.com/api/resources/registrar/
 */
final class Cloudflare extends AbstractRegistrar
{
    private const BASE = 'https://api.cloudflare.com/client/v4';

    public static function meta(): array
    {
        return [
            'name' => 'Cloudflare Registrar',
            'website' => 'https://www.cloudflare.com/products/registrar/',
            'color' => '#f38020',
            'description' => 'Domene po nabavni ceni. Registrar API (beta): iskanje, registracija, zaklep, auto-renew, DNS.',
            'fields' => [
                ['key' => 'api_token', 'label' => 'API Token', 'type' => 'password', 'help' => 'Dovoljenja: Account Registrar (Edit), Zone DNS (Edit). Račun potrebuje plačilno metodo in privzeti kontakt registranta.'],
                ['key' => 'account_id', 'label' => 'Account ID', 'type' => 'text'],
            ],
            'capabilities' => ['register', 'lock', 'autorenew', 'dns', 'sync'],
        ];
    }

    private function req(string $method, string $path, ?array $body = null, array $query = []): mixed
    {
        $res = Http::json($method, self::BASE . $path, ['Authorization' => 'Bearer ' . $this->cred('api_token')], $body, $query);
        $data = $res->json();
        if (!$res->ok() || empty($data['success'])) {
            throw new RegistrarException('Cloudflare: ' . ($data['errors'][0]['message'] ?? "HTTP {$res->status}"));
        }
        return $data['result'];
    }

    private function acc(): string { return '/accounts/' . $this->cred('account_id') . '/registrar/domains'; }

    private function zoneId(string $domain): string
    {
        $z = $this->req('GET', '/zones', null, ['name' => $domain]);
        return $z[0]['id'] ?? throw new RegistrarException("Cloudflare: cona za $domain ne obstaja");
    }

    public function testConnection(): string
    {
        $this->req('GET', '/user/tokens/verify');
        $this->req('GET', $this->acc());
        return 'Žeton Cloudflare je veljaven.';
    }

    private function accBase(): string { return '/accounts/' . $this->cred('account_id') . '/registrar'; }

    public function checkAvailability(array $domains): array
    {
        $out = [];
        foreach (array_chunk(array_values($domains), 20) as $chunk) {
            $r = $this->req('POST', $this->accBase() . '/domain-check', ['domains' => $chunk]);
            foreach ($r['domains'] ?? [] as $d) {
                $out[] = ['domain' => $d['name'], 'available' => !empty($d['registrable']), 'premium' => ($d['tier'] ?? 'standard') !== 'standard', 'price' => isset($d['pricing']['registration_cost']) ? (float)$d['pricing']['registration_cost'] : null];
            }
        }
        return $out;
    }

    /** Cloudflare registrira za 1 leto; nadaljnja leta prek samodejnega podaljšanja. */
    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        if ($years > 1) throw new RegistrarException('Cloudflare prek API-ja registrira samo za 1 leto. Izberite 1 leto in vklopite samodejno podaljšanje.');
        $body = ['domain_name' => $domain, 'auto_renew' => false, 'contacts' => ['registrant' => [
            'email' => $contact['email'], 'phone' => $contact['phone'],
            'postal_info' => ['name' => self::fullName($contact), 'organization' => $contact['company'] ?? '', 'address' => [
                'street' => $contact['address'], 'city' => $contact['city'], 'state' => $contact['state'] ?: $contact['city'],
                'postal_code' => $contact['zip'], 'country_code' => strtoupper($contact['country']),
            ]],
        ]]];
        $r = $this->req('POST', $this->accBase() . '/registrations', $body);
        if (($r['state'] ?? '') === 'failed') throw new RegistrarException('Cloudflare: ' . ($r['error']['message'] ?? 'registracija ni uspela'));
        return ['order_id' => (string)($r['domain_name'] ?? $domain), 'expires_at' => self::date($r['context']['registration']['expires_at'] ?? null) ?? date('Y-m-d', strtotime('+1 year'))];
    }

    public function getInfo(string $domain): array
    {
        $d = $this->req('GET', $this->acc() . '/' . $domain);
        return [
            'expires_at' => self::date($d['expires_at'] ?? null),
            'status' => 'active',
            'nameservers' => $d['name_servers'] ?? [],
            'locked' => $d['locked'] ?? null,
            'auto_renew' => $d['auto_renew'] ?? null,
        ];
    }

    public function listDomains(): array
    {
        return array_map(fn($d) => ['domain' => $d['name'] ?? $d['id'], 'expires_at' => self::date($d['expires_at'] ?? null), 'status' => 'active'], $this->req('GET', $this->acc()));
    }

    public function setLock(string $domain, bool $locked): void { $this->req('PUT', $this->acc() . '/' . $domain, ['locked' => $locked]); }
    public function setAutoRenew(string $domain, bool $enabled): void { $this->req('PUT', $this->acc() . '/' . $domain, ['auto_renew' => $enabled]); }

    public function getDns(string $domain): array
    {
        $zid = $this->zoneId($domain);
        $rows = $this->req('GET', "/zones/$zid/dns_records", null, ['per_page' => 500]);
        return array_map(function ($r) use ($domain) {
            $host = $r['name'] === $domain ? '@' : preg_replace('/\.' . preg_quote($domain, '/') . '$/', '', $r['name']);
            return ['type' => $r['type'], 'host' => $host, 'value' => $r['content'], 'ttl' => (int)$r['ttl'], 'priority' => $r['priority'] ?? null];
        }, $rows);
    }

    public function setDns(string $domain, array $records): void
    {
        $zid = $this->zoneId($domain);
        foreach ($this->req('GET', "/zones/$zid/dns_records", null, ['per_page' => 500]) as $old) {
            if (in_array($old['type'], ['NS', 'SOA'], true)) continue;
            $this->req('DELETE', "/zones/$zid/dns_records/{$old['id']}");
        }
        foreach ($records as $r) {
            $body = ['type' => $r['type'], 'name' => $r['host'] === '@' ? $domain : $r['host'], 'content' => $r['value'], 'ttl' => (int)($r['ttl'] ?: 1)];
            if ($r['type'] === 'MX') $body['priority'] = (int)($r['priority'] ?? 10);
            $this->req('POST', "/zones/$zid/dns_records", $body);
        }
    }
}
