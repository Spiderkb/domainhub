<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** Name.com API v4. https://docs.name.com/ */
final class NameCom extends AbstractRegistrar
{
    public static function meta(): array
    {
        return [
            'name' => 'Name.com',
            'website' => 'https://www.name.com',
            'color' => '#4bb05c',
            'description' => 'Preprost REST API z Basic Auth (uporabnik + API žeton).',
            'fields' => [
                ['key' => 'username', 'label' => 'Uporabniško ime', 'type' => 'text', 'help' => 'Za sandbox dodajte pripono -test.'],
                ['key' => 'token', 'label' => 'API žeton', 'type' => 'password'],
            ],
            'capabilities' => ['register', 'renew', 'transfer', 'nameservers', 'lock', 'autorenew', 'epp', 'dns', 'sync'],
        ];
    }

    private function req(string $method, string $path, ?array $body = null, array $query = []): array
    {
        $base = $this->sandbox ? 'https://api.dev.name.com' : 'https://api.name.com';
        $auth = 'Basic ' . base64_encode($this->cred('username') . ':' . $this->cred('token'));
        $res = Http::json($method, $base . $path, ['Authorization' => $auth], $body, $query);
        $data = $res->json() ?? [];
        if (!$res->ok()) throw new RegistrarException('Name.com: ' . ($data['message'] ?? "HTTP {$res->status}") . (isset($data['details']) ? ' – ' . $data['details'] : ''));
        return $data;
    }

    private static function contact(array $c): array
    {
        return ['firstName' => $c['first_name'], 'lastName' => $c['last_name'], 'companyName' => $c['company'] ?? '', 'address1' => $c['address'], 'city' => $c['city'], 'state' => $c['state'] ?: $c['city'], 'zip' => $c['zip'], 'country' => strtoupper($c['country']), 'phone' => $c['phone'], 'email' => $c['email']];
    }

    public function testConnection(): string
    {
        $this->req('GET', '/v4/hello');
        return 'Povezava z Name.com uspešna.';
    }

    public function checkAvailability(array $domains): array
    {
        $r = $this->req('POST', '/v4/domains:checkAvailability', ['domainNames' => array_values($domains)]);
        return array_map(fn($d) => ['domain' => $d['domainName'], 'available' => !empty($d['purchasable']), 'premium' => !empty($d['premium']), 'price' => $d['purchasePrice'] ?? null], $r['results'] ?? []);
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        $c = self::contact($contact);
        $body = ['domain' => ['domainName' => $domain, 'contacts' => ['registrant' => $c, 'admin' => $c, 'tech' => $c, 'billing' => $c]], 'years' => $years];
        if ($nameservers) $body['domain']['nameservers'] = array_values($nameservers);
        $r = $this->req('POST', '/v4/domains', $body);
        return ['order_id' => (string)($r['order'] ?? ''), 'expires_at' => self::date($r['domain']['expireDate'] ?? null)];
    }

    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $r = $this->req('POST', "/v4/domains/$domain:renew", ['years' => $years]);
        return ['expires_at' => self::date($r['domain']['expireDate'] ?? null)];
    }

    public function transfer(string $domain, string $authCode, array $contact): array
    {
        $r = $this->req('POST', '/v4/transfers', ['domainName' => $domain, 'authCode' => $authCode]);
        return ['order_id' => (string)($r['order'] ?? '')];
    }

    public function getInfo(string $domain): array
    {
        $d = $this->req('GET', "/v4/domains/$domain");
        return ['expires_at' => self::date($d['expireDate'] ?? null), 'status' => 'active', 'nameservers' => $d['nameservers'] ?? [], 'locked' => $d['locked'] ?? null, 'auto_renew' => $d['autorenewEnabled'] ?? null];
    }

    public function listDomains(): array
    {
        $out = []; $page = 1;
        do {
            $r = $this->req('GET', '/v4/domains', null, ['perPage' => 1000, 'page' => $page]);
            foreach ($r['domains'] ?? [] as $d) $out[] = ['domain' => $d['domainName'], 'expires_at' => self::date($d['expireDate'] ?? null), 'status' => 'active'];
            $page = $r['nextPage'] ?? null;
        } while ($page);
        return $out;
    }

    public function setNameservers(string $domain, array $nameservers): void { $this->req('POST', "/v4/domains/$domain:setNameservers", ['nameservers' => array_values($nameservers)]); }
    public function setLock(string $domain, bool $locked): void { $this->req('POST', "/v4/domains/$domain:" . ($locked ? 'lock' : 'unlock')); }
    public function setAutoRenew(string $domain, bool $enabled): void { $this->req('POST', "/v4/domains/$domain:" . ($enabled ? 'enableAutorenew' : 'disableAutorenew')); }
    public function getAuthCode(string $domain): string { return (string)($this->req('GET', "/v4/domains/$domain:getAuthCode")['authCode'] ?? ''); }

    public function getDns(string $domain): array
    {
        $r = $this->req('GET', "/v4/domains/$domain/records", null, ['perPage' => 1000]);
        return array_map(fn($x) => ['type' => $x['type'], 'host' => $x['host'] ?? '@', 'value' => $x['answer'], 'ttl' => (int)($x['ttl'] ?? 300), 'priority' => $x['priority'] ?? null, 'id' => $x['id']], $r['records'] ?? []);
    }

    public function setDns(string $domain, array $records): void
    {
        foreach ($this->getDns($domain) as $old) $this->req('DELETE', "/v4/domains/$domain/records/{$old['id']}");
        foreach ($records as $r) {
            $body = ['host' => $r['host'] === '@' ? '' : $r['host'], 'type' => $r['type'], 'answer' => $r['value'], 'ttl' => max(300, (int)$r['ttl'])];
            if ($r['type'] === 'MX') $body['priority'] = (int)($r['priority'] ?? 10);
            $this->req('POST', "/v4/domains/$domain/records", $body);
        }
    }
}
