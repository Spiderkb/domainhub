<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Core\HttpResponse;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** GoDaddy Domains REST API v1. https://developer.godaddy.com/doc/endpoint/domains */
final class GoDaddy extends AbstractRegistrar
{
    public static function meta(): array
    {
        return [
            'name' => 'GoDaddy',
            'website' => 'https://www.godaddy.com',
            'color' => '#1bdbdb',
            'description' => 'Največji registrar na svetu. Sandbox = OTE okolje.',
            'fields' => [
                ['key' => 'api_key', 'label' => 'API Key', 'type' => 'text'],
                ['key' => 'api_secret', 'label' => 'API Secret', 'type' => 'password'],
                ['key' => 'shopper_id', 'label' => 'Shopper ID (neobvezno)', 'type' => 'text', 'optional' => true],
            ],
            'capabilities' => ['register', 'renew', 'transfer', 'nameservers', 'lock', 'autorenew', 'epp', 'dns', 'sync'],
        ];
    }

    private function req(string $method, string $path, ?array $body = null, array $query = []): mixed
    {
        $base = $this->sandbox ? 'https://api.ote-godaddy.com' : 'https://api.godaddy.com';
        $h = ['Authorization' => 'sso-key ' . $this->cred('api_key') . ':' . $this->cred('api_secret')];
        if (!empty($this->credentials['shopper_id'])) $h['X-Shopper-Id'] = $this->credentials['shopper_id'];
        $res = Http::json($method, $base . $path, $h, $body, $query);
        return $this->handle($res);
    }

    private function handle(HttpResponse $res): mixed
    {
        $data = $res->json();
        if (!$res->ok()) throw new RegistrarException('GoDaddy: ' . ($data['message'] ?? "HTTP {$res->status}"));
        return $data;
    }

    private static function contact(array $c): array
    {
        return [
            'nameFirst' => $c['first_name'], 'nameLast' => $c['last_name'], 'organization' => $c['company'] ?? '',
            'email' => $c['email'], 'phone' => $c['phone'],
            'addressMailing' => ['address1' => $c['address'], 'city' => $c['city'], 'state' => $c['state'] ?: $c['city'], 'postalCode' => $c['zip'], 'country' => strtoupper($c['country'])],
        ];
    }

    public function testConnection(): string
    {
        $this->req('GET', '/v1/domains', null, ['limit' => 1]);
        return 'Povezava z GoDaddy uspešna.';
    }

    public function checkAvailability(array $domains): array
    {
        $r = $this->req('POST', '/v1/domains/available', array_values($domains), ['checkType' => 'FAST']);
        return array_map(fn($d) => [
            'domain' => $d['domain'], 'available' => (bool)$d['available'],
            'price' => isset($d['price']) ? $d['price'] / 1_000_000 : null,
        ], $r['domains'] ?? []);
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        [, $tld] = self::split($domain);
        $agreement = $this->req('GET', '/v1/domains/agreements', null, ['tlds' => $tld, 'privacy' => 'false']);
        $keys = array_column($agreement, 'agreementKey');
        $c = self::contact($contact);
        $body = [
            'domain' => $domain, 'period' => $years, 'renewAuto' => false, 'privacy' => false,
            'consent' => ['agreedAt' => gmdate('Y-m-d\TH:i:s\Z'), 'agreedBy' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', 'agreementKeys' => $keys],
            'contactRegistrant' => $c, 'contactAdmin' => $c, 'contactTech' => $c, 'contactBilling' => $c,
        ];
        if ($nameservers) $body['nameServers'] = array_values($nameservers);
        $r = $this->req('POST', '/v1/domains/purchase', $body);
        return ['order_id' => (string)($r['orderId'] ?? ''), 'expires_at' => date('Y-m-d', strtotime("+$years years"))];
    }

    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $this->req('POST', "/v1/domains/$domain/renew", ['period' => $years]);
        return ['expires_at' => $this->getInfo($domain)['expires_at'] ?? null];
    }

    public function transfer(string $domain, string $authCode, array $contact): array
    {
        [, $tld] = self::split($domain);
        $agreement = $this->req('GET', '/v1/domains/agreements', null, ['tlds' => $tld, 'privacy' => 'false', 'forTransfer' => 'true']);
        $r = $this->req('POST', "/v1/domains/$domain/transfer", [
            'authCode' => $authCode, 'period' => 1, 'renewAuto' => false, 'privacy' => false,
            'consent' => ['agreedAt' => gmdate('Y-m-d\TH:i:s\Z'), 'agreedBy' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1', 'agreementKeys' => array_column($agreement, 'agreementKey')],
        ]);
        return ['order_id' => (string)($r['orderId'] ?? '')];
    }

    public function getInfo(string $domain): array
    {
        $d = $this->req('GET', "/v1/domains/$domain");
        return [
            'expires_at' => self::date($d['expires'] ?? null),
            'status' => strtolower($d['status'] ?? 'active') === 'active' ? 'active' : strtolower($d['status']),
            'nameservers' => $d['nameServers'] ?? [],
            'locked' => $d['locked'] ?? null,
            'auto_renew' => $d['renewAuto'] ?? null,
        ];
    }

    public function listDomains(): array
    {
        $r = $this->req('GET', '/v1/domains', null, ['limit' => 1000]);
        return array_map(fn($d) => ['domain' => $d['domain'], 'expires_at' => self::date($d['expires'] ?? null), 'status' => strtolower($d['status'] ?? 'active') === 'active' ? 'active' : strtolower($d['status'])], $r);
    }

    public function setNameservers(string $domain, array $nameservers): void { $this->req('PATCH', "/v1/domains/$domain", ['nameServers' => array_values($nameservers)]); }
    public function setLock(string $domain, bool $locked): void { $this->req('PATCH', "/v1/domains/$domain", ['locked' => $locked]); }
    public function setAutoRenew(string $domain, bool $enabled): void { $this->req('PATCH', "/v1/domains/$domain", ['renewAuto' => $enabled]); }
    public function getAuthCode(string $domain): string { return (string)($this->req('GET', "/v1/domains/$domain")['authCode'] ?? ''); }

    public function getDns(string $domain): array
    {
        return array_map(fn($r) => ['type' => $r['type'], 'host' => $r['name'], 'value' => $r['data'], 'ttl' => (int)($r['ttl'] ?? 3600), 'priority' => $r['priority'] ?? null], $this->req('GET', "/v1/domains/$domain/records"));
    }

    public function setDns(string $domain, array $records): void
    {
        $body = array_map(fn($r) => array_filter(['type' => $r['type'], 'name' => $r['host'], 'data' => $r['value'], 'ttl' => max(600, (int)$r['ttl']), 'priority' => $r['type'] === 'MX' ? (int)($r['priority'] ?? 10) : null], fn($v) => $v !== null), $records);
        $this->req('PUT', "/v1/domains/$domain/records", array_values($body));
    }
}
