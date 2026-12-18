<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** Porkbun JSON API v3. https://porkbun.com/api/json/v3/documentation */
final class Porkbun extends AbstractRegistrar
{
    private const BASE = 'https://api.porkbun.com/api/json/v3';

    public static function meta(): array
    {
        return [
            'name' => 'Porkbun',
            'website' => 'https://porkbun.com',
            'color' => '#ef7878',
            'description' => 'Ugodne cene, JSON API (API dostop vklopite za vsako domeno posebej).',
            'fields' => [
                ['key' => 'api_key', 'label' => 'API Key (pk1_…)', 'type' => 'text'],
                ['key' => 'secret_key', 'label' => 'Secret API Key (sk1_…)', 'type' => 'password'],
            ],
            'capabilities' => ['register', 'renew', 'transfer', 'nameservers', 'autorenew', 'dns', 'sync'],
        ];
    }

    private function req(string $path, array $body = []): array
    {
        $body = ['apikey' => $this->cred('api_key'), 'secretapikey' => $this->cred('secret_key')] + $body;
        $res = Http::json('POST', self::BASE . $path, [], $body);
        $data = $res->json() ?? [];
        if (($data['status'] ?? '') !== 'SUCCESS') throw new RegistrarException('Porkbun: ' . ($data['message'] ?? "HTTP {$res->status}"));
        return $data;
    }

    public function testConnection(): string
    {
        $r = $this->req('/ping');
        return 'Povezava s Porkbun uspešna (IP ' . ($r['yourIp'] ?? '?') . ').';
    }

    public function checkAvailability(array $domains): array
    {
        $out = [];
        foreach ($domains as $d) {
            $r = $this->req('/domain/checkDomain/' . $d)['response'] ?? [];
            $out[] = ['domain' => $d, 'available' => ($r['avail'] ?? 'no') === 'yes', 'premium' => ($r['premium'] ?? 'no') === 'yes', 'price' => isset($r['price']) ? (float)$r['price'] : null];
        }
        return $out;
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        // Porkbun uporablja kontaktne podatke računa; cena v centih mora ustrezati ceniku.
        // točno ceno (v centih) dobimo s poskusnim klicem (dryRun), nato registriramo
        $quote = $this->req('/domain/create/' . $domain, ['cost' => 0, 'dryRun' => true, 'agreeToTerms' => 'yes']);
        $r = $this->req('/domain/create/' . $domain, ['cost' => (int)($quote['cost'] ?? 0), 'agreeToTerms' => 'yes']);
        if ($years > 1) $this->renew($domain, $years - 1);
        if ($nameservers) $this->setNameservers($domain, $nameservers);
        return ['order_id' => (string)($r['orderId'] ?? ''), 'expires_at' => date('Y-m-d', strtotime("+$years years"))];
    }

    /** Porkbun podaljša za minimalno obdobje (1 leto) na klic; cena v centih mora ustrezati ceniku. */
    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $exp = null;
        for ($i = 0; $i < $years; $i++) {
            $quote = $this->req('/domain/renew/' . $domain, ['cost' => 0, 'dryRun' => true]);
            $r = $this->req('/domain/renew/' . $domain, ['cost' => (int)($quote['cost'] ?? 0)]);
            $exp = self::date($r['expirationDate'] ?? null);
        }
        return ['expires_at' => $exp];
    }

    public function transfer(string $domain, string $authCode, array $contact): array
    {
        $quote = $this->req('/domain/transfer/' . $domain, ['authCode' => $authCode, 'cost' => 0, 'dryRun' => true]);
        $r = $this->req('/domain/transfer/' . $domain, ['authCode' => $authCode, 'cost' => (int)($quote['cost'] ?? 0)]);
        return ['order_id' => (string)($r['orderId'] ?? '')];
    }

    public function getInfo(string $domain): array
    {
        foreach ($this->listRaw() as $d) {
            if (strcasecmp($d['domain'], $domain) === 0) {
                $ns = $this->req('/domain/getNs/' . $domain)['ns'] ?? [];
                return ['expires_at' => self::date($d['expireDate'] ?? null), 'status' => strtolower($d['status'] ?? 'active') === 'active' ? 'active' : strtolower($d['status']), 'nameservers' => $ns, 'locked' => null, 'auto_renew' => isset($d['autoRenew']) ? (bool)(int)$d['autoRenew'] : null];
            }
        }
        throw new RegistrarException("Porkbun: domena $domain ni v računu");
    }

    private function listRaw(): array
    {
        $out = []; $start = 0;
        do {
            $batch = $this->req('/domain/listAll', ['start' => (string)$start])['domains'] ?? [];
            $out = [...$out, ...$batch];
            $start += 1000;
        } while (count($batch) === 1000);
        return $out;
    }

    public function listDomains(): array
    {
        return array_map(fn($d) => ['domain' => $d['domain'], 'expires_at' => self::date($d['expireDate'] ?? null), 'status' => strtolower($d['status'] ?? 'active') === 'active' ? 'active' : strtolower($d['status'])], $this->listRaw());
    }

    public function setNameservers(string $domain, array $nameservers): void { $this->req('/domain/updateNs/' . $domain, ['ns' => array_values($nameservers)]); }
    public function setAutoRenew(string $domain, bool $enabled): void { $this->req('/domain/updateAutoRenew/' . $domain, ['status' => $enabled ? 'on' : 'off']); }

    public function getDns(string $domain): array
    {
        $r = $this->req('/dns/retrieve/' . $domain)['records'] ?? [];
        return array_map(function ($x) use ($domain) {
            $host = $x['name'] === $domain ? '@' : preg_replace('/\.' . preg_quote($domain, '/') . '$/', '', $x['name']);
            return ['type' => $x['type'], 'host' => $host, 'value' => $x['content'], 'ttl' => (int)$x['ttl'], 'priority' => isset($x['prio']) && $x['prio'] !== '0' ? (int)$x['prio'] : null, 'id' => $x['id']];
        }, $r);
    }

    public function setDns(string $domain, array $records): void
    {
        foreach ($this->getDns($domain) as $old) {
            if ($old['type'] === 'NS') continue;
            $this->req("/dns/delete/$domain/{$old['id']}");
        }
        foreach ($records as $r) {
            $body = ['name' => $r['host'] === '@' ? '' : $r['host'], 'type' => $r['type'], 'content' => $r['value'], 'ttl' => (string)max(600, (int)$r['ttl'])];
            if ($r['type'] === 'MX') $body['prio'] = (string)($r['priority'] ?? 10);
            $this->req('/dns/create/' . $domain, $body);
        }
    }
}
