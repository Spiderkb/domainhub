<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** OpenSRS (Tucows) – XCP XML API. https://domains.opensrs.guide/ */
final class OpenSrs extends AbstractRegistrar
{
    public static function meta(): array
    {
        return [
            'name' => 'OpenSRS',
            'website' => 'https://opensrs.com',
            'color' => '#0b5fff',
            'description' => 'Tucows reseller platforma (XCP XML API, vrata 55443).',
            'notes' => 'API sprejema le klice z dovoljenih IP-jev: v nadzorni plošči OpenSRS (RCP) → Account settings → API settings → IP access rules dodajte javni IP strežnika. Testno okolje (horizon.opensrs.net) ima ločen račun, ključ in seznam IP-jev. Gostovanje mora dovoliti odhodni promet na vrata 55443.',
            'fields' => [
                ['key' => 'username', 'label' => 'Reseller uporabniško ime', 'type' => 'text'],
                ['key' => 'api_key', 'label' => 'Private API key', 'type' => 'password'],
                ['key' => 'reg_username', 'label' => 'Uporabniško ime za profile domen', 'type' => 'text', 'help' => 'Ustvari se profil za upravljanje domene (zahteva SW_REGISTER).'],
                ['key' => 'reg_password', 'label' => 'Geslo za profile domen', 'type' => 'password'],
            ],
            'capabilities' => ['register', 'renew', 'transfer', 'nameservers', 'lock', 'autorenew', 'epp', 'dns', 'sync'],
        ];
    }

    private function endpoint(): string
    {
        return $this->sandbox ? 'https://horizon.opensrs.net:55443' : 'https://rr-n1-tor.opensrs.net:55443';
    }

    private function call(string $action, string $object, array $attributes = [], array $extra = []): array
    {
        $payload = ['protocol' => 'XCP', 'action' => $action, 'object' => $object, 'attributes' => $attributes] + $extra;
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="no"?><!DOCTYPE OPS_envelope SYSTEM "ops.dtd">'
            . '<OPS_envelope><header><version>0.9</version></header><body><data_block>'
            . self::encode($payload) . '</data_block></body></OPS_envelope>';
        $key = $this->cred('api_key');
        $res = Http::request('POST', $this->endpoint(), [
            'Content-Type' => 'text/xml',
            'X-Username' => $this->cred('username'),
            'X-Signature' => md5(md5($xml . $key) . $key),
        ], $xml);
        if (!$res->ok()) throw new RegistrarException("OpenSRS HTTP {$res->status}");
        $doc = self::xml($res->body);
        $data = self::decode($doc->body->data_block->children()[0]);
        if (empty($data['is_success'])) {
            throw new RegistrarException('OpenSRS: ' . ($data['response_text'] ?? 'neznana napaka') . ' (' . ($data['response_code'] ?? '?') . ')');
        }
        return $data;
    }

    private static function encode(mixed $v): string
    {
        if (is_array($v)) {
            $isList = array_is_list($v) && $v !== [];
            $out = $isList ? '<dt_array>' : '<dt_assoc>';
            foreach ($v as $k => $item) $out .= '<item key="' . htmlspecialchars((string)$k, ENT_XML1) . '">' . self::encode($item) . '</item>';
            return $out . ($isList ? '</dt_array>' : '</dt_assoc>');
        }
        if (is_bool($v)) $v = $v ? '1' : '0';
        return htmlspecialchars((string)$v, ENT_XML1);
    }

    private static function decode(\SimpleXMLElement $node): mixed
    {
        $name = $node->getName();
        if ($name === 'dt_assoc' || $name === 'dt_array') {
            $out = [];
            foreach ($node->item as $item) {
                $children = $item->children();
                $out[(string)$item['key']] = count($children) ? self::decode($children[0]) : (string)$item;
            }
            return $out;
        }
        if ($name === 'dt_scalar') return (string)$node;
        return (string)$node;
    }

    private static function contactSet(array $c): array
    {
        $contact = [
            'first_name' => $c['first_name'], 'last_name' => $c['last_name'],
            'org_name' => $c['company'] ?: self::fullName($c), 'email' => $c['email'], 'phone' => $c['phone'],
            'address1' => $c['address'], 'city' => $c['city'], 'state' => $c['state'] ?: $c['city'],
            'postal_code' => $c['zip'], 'country' => strtoupper($c['country']),
        ];
        return ['owner' => $contact, 'admin' => $contact, 'billing' => $contact, 'tech' => $contact];
    }

    public function testConnection(): string
    {
        $this->call('GET_BALANCE', 'BALANCE');
        return 'Povezava z OpenSRS uspešna.';
    }

    public function checkAvailability(array $domains): array
    {
        $out = [];
        foreach ($domains as $d) {
            $r = $this->call('LOOKUP', 'DOMAIN', ['domain' => $d]);
            $out[] = ['domain' => $d, 'available' => ($r['attributes']['status'] ?? '') === 'available'];
        }
        return $out;
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        $ns = [];
        foreach (array_values($nameservers) as $i => $n) $ns[] = ['name' => $n, 'sortorder' => (string)($i + 1)];
        $r = $this->call('SW_REGISTER', 'DOMAIN', [
            'domain' => $domain, 'period' => (string)$years, 'reg_type' => 'new',
            'reg_username' => $this->cred('reg_username'), 'reg_password' => $this->cred('reg_password'),
            'handle' => 'process', 'custom_tech_contact' => '0', 'custom_nameservers' => $ns ? '1' : '0',
            'nameserver_list' => $ns, 'contact_set' => self::contactSet($contact), 'auto_renew' => '0',
        ]);
        return ['order_id' => (string)($r['attributes']['id'] ?? ''), 'expires_at' => date('Y-m-d', strtotime("+$years years"))];
    }

    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $currentExpiry ??= $this->getInfo($domain)['expires_at'] ?? null;
        $year = $currentExpiry ? date('Y', strtotime($currentExpiry)) : date('Y');
        $r = $this->call('RENEW', 'DOMAIN', ['domain' => $domain, 'period' => (string)$years, 'currentexpirationyear' => $year, 'handle' => 'process', 'auto_renew' => '0']);
        return ['expires_at' => self::date($r['attributes']['registration expiration date'] ?? null)];
    }

    public function transfer(string $domain, string $authCode, array $contact): array
    {
        $r = $this->call('SW_REGISTER', 'DOMAIN', [
            'domain' => $domain, 'period' => '1', 'reg_type' => 'transfer', 'auth_info' => $authCode,
            'reg_username' => $this->cred('reg_username'), 'reg_password' => $this->cred('reg_password'),
            'handle' => 'process', 'custom_tech_contact' => '0', 'contact_set' => self::contactSet($contact),
        ]);
        return ['order_id' => (string)($r['attributes']['id'] ?? '')];
    }

    private function get(string $domain, string $type): array
    {
        return $this->call('GET', 'DOMAIN', ['type' => $type], ['domain' => $domain])['attributes'] ?? [];
    }

    public function getInfo(string $domain): array
    {
        $a = $this->get($domain, 'all_info');
        $ns = array_map(fn($n) => $n['name'] ?? '', $a['nameserver_list'] ?? []);
        $lock = $this->get($domain, 'status');
        return [
            'expires_at' => self::date($a['expiredate'] ?? null),
            'status' => 'active',
            'nameservers' => array_values(array_filter($ns)),
            'locked' => isset($lock['lock_state']) ? $lock['lock_state'] === '1' : null,
            'auto_renew' => isset($a['auto_renew']) ? $a['auto_renew'] === '1' : null,
        ];
    }

    public function listDomains(): array
    {
        $r = $this->call('GET_DOMAINS_BY_EXPIREDATE', 'DOMAIN', ['exp_from' => date('Y-m-d', strtotime('-1 month')), 'exp_to' => date('Y-m-d', strtotime('+11 years')), 'limit' => '1000']);
        return array_values(array_map(fn($d) => ['domain' => $d['name'], 'expires_at' => self::date($d['expiredate'] ?? null), 'status' => 'active'], $r['attributes']['exp_domains'] ?? []));
    }

    public function setNameservers(string $domain, array $nameservers): void
    {
        $this->call('ADVANCED_UPDATE_NAMESERVERS', 'DOMAIN', ['op_type' => 'assign', 'assign_ns' => array_values($nameservers)], ['domain' => $domain]);
    }

    public function setLock(string $domain, bool $locked): void
    {
        $this->call('MODIFY', 'DOMAIN', ['data' => 'status', 'lock_state' => $locked ? '1' : '0'], ['domain' => $domain]);
    }

    public function setAutoRenew(string $domain, bool $enabled): void
    {
        $this->call('MODIFY', 'DOMAIN', ['data' => 'expire_action', 'auto_renew' => $enabled ? '1' : '0', 'let_expire' => '0'], ['domain' => $domain]);
    }

    public function getAuthCode(string $domain): string
    {
        return (string)($this->get($domain, 'domain_auth_info')['domain_auth_info'] ?? '');
    }

    public function getDns(string $domain): array
    {
        $r = $this->call('GET_DNS_ZONE', 'DOMAIN', ['domain' => $domain]);
        $out = [];
        foreach (($r['attributes']['records'] ?? []) as $type => $rows) {
            foreach ($rows as $row) {
                $value = $row['ip_address'] ?? $row['hostname'] ?? $row['text'] ?? '';
                $out[] = ['type' => strtoupper($type), 'host' => $row['subdomain'] ?: '@', 'value' => $value, 'ttl' => 3600, 'priority' => isset($row['priority']) ? (int)$row['priority'] : null];
            }
        }
        return $out;
    }

    public function setDns(string $domain, array $records): void
    {
        $map = ['A' => 'ip_address', 'AAAA' => 'ipv6_address', 'CNAME' => 'hostname', 'MX' => 'hostname', 'TXT' => 'text'];
        $grouped = [];
        foreach ($records as $r) {
            $field = $map[$r['type']] ?? null;
            if (!$field) continue;
            $row = ['subdomain' => $r['host'] === '@' ? '' : $r['host'], $field => $r['value']];
            if ($r['type'] === 'MX') $row['priority'] = (string)($r['priority'] ?? 10);
            $grouped[$r['type']][] = $row;
        }
        $this->call('SET_DNS_ZONE', 'DOMAIN', ['domain' => $domain, 'records' => $grouped]);
    }
}
