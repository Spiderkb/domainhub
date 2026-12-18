<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** Namecheap XML API. https://www.namecheap.com/support/api/methods/ */
final class Namecheap extends AbstractRegistrar
{
    public static function meta(): array
    {
        return [
            'name' => 'Namecheap',
            'website' => 'https://www.namecheap.com',
            'color' => '#de3723',
            'description' => 'Priljubljen registrar z XML API. Zahteva IP na beli listi.',
            'notes' => 'API vklopite v Profile → Tools → Namecheap API Access in dodajte javni IP strežnika na seznam dovoljenih. Sandbox ima ločen račun (sandbox.namecheap.com).',
            'fields' => [
                ['key' => 'api_user', 'label' => 'API uporabnik', 'type' => 'text'],
                ['key' => 'api_key', 'label' => 'API ključ', 'type' => 'password'],
                ['key' => 'client_ip', 'label' => 'IP strežnika (whitelist)', 'type' => 'text', 'help' => 'IPv4 naslov strežnika, ki je dodan na belo listo v Namecheap.'],
            ],
            'capabilities' => ['register', 'renew', 'transfer', 'nameservers', 'lock', 'dns', 'sync'],
        ];
    }

    private function call(string $command, array $params = []): \SimpleXMLElement
    {
        $url = $this->sandbox ? 'https://api.sandbox.namecheap.com/xml.response' : 'https://api.namecheap.com/xml.response';
        $base = ['ApiUser' => $this->cred('api_user'), 'ApiKey' => $this->cred('api_key'), 'UserName' => $this->cred('api_user'), 'ClientIp' => $this->cred('client_ip'), 'Command' => $command];
        $res = Http::request('POST', $url, ['Content-Type' => 'application/x-www-form-urlencoded'], $base + $params);
        $xml = self::xml($res->body);
        if ((string)$xml['Status'] !== 'OK') {
            $err = (string)($xml->Errors->Error ?? 'neznana napaka');
            throw new RegistrarException("Namecheap: $err");
        }
        return $xml->CommandResponse;
    }

    private static function contactParams(array $c): array
    {
        $out = [];
        foreach (['Registrant', 'Tech', 'Admin', 'AuxBilling'] as $p) {
            $out += [
                "{$p}FirstName" => $c['first_name'], "{$p}LastName" => $c['last_name'], "{$p}OrganizationName" => $c['company'] ?? '',
                "{$p}Address1" => $c['address'], "{$p}City" => $c['city'], "{$p}StateProvince" => $c['state'] ?: $c['city'],
                "{$p}PostalCode" => $c['zip'], "{$p}Country" => strtoupper($c['country']), "{$p}Phone" => $c['phone'], "{$p}EmailAddress" => $c['email'],
            ];
        }
        return $out;
    }

    public function testConnection(): string
    {
        $r = $this->call('namecheap.users.getBalances');
        $b = $r->UserGetBalancesResult;
        return 'Povezava uspešna. Stanje: ' . (string)$b['AvailableBalance'] . ' ' . (string)$b['Currency'];
    }

    public function checkAvailability(array $domains): array
    {
        $r = $this->call('namecheap.domains.check', ['DomainList' => implode(',', $domains)]);
        $out = [];
        foreach ($r->DomainCheckResult as $d) {
            $out[] = [
                'domain' => (string)$d['Domain'], 'available' => (string)$d['Available'] === 'true',
                'premium' => (string)$d['IsPremiumName'] === 'true',
                'price' => (string)$d['IsPremiumName'] === 'true' ? (float)$d['PremiumRegistrationPrice'] : null,
            ];
        }
        return $out;
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        $p = ['DomainName' => $domain, 'Years' => $years] + self::contactParams($contact);
        if ($nameservers) $p['Nameservers'] = implode(',', $nameservers);
        $r = $this->call('namecheap.domains.create', $p)->DomainCreateResult;
        return ['order_id' => (string)$r['OrderID'], 'expires_at' => date('Y-m-d', strtotime("+$years years"))];
    }

    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $r = $this->call('namecheap.domains.renew', ['DomainName' => $domain, 'Years' => $years])->DomainRenewResult;
        return ['expires_at' => self::date((string)($r->DomainDetails->ExpiredDate ?? '')) ];
    }

    public function transfer(string $domain, string $authCode, array $contact): array
    {
        $r = $this->call('namecheap.domains.transfer.create', ['DomainName' => $domain, 'Years' => 1, 'EPPCode' => $authCode])->DomainTransferCreateResult;
        return ['order_id' => (string)$r['OrderID']];
    }

    public function getInfo(string $domain): array
    {
        $r = $this->call('namecheap.domains.getInfo', ['DomainName' => $domain])->DomainGetInfoResult;
        $ns = [];
        foreach ($r->DnsDetails->Nameserver ?? [] as $n) $ns[] = (string)$n;
        [$sld, $tld] = self::split($domain);
        $lock = $this->call('namecheap.domains.getRegistrarLock', ['DomainName' => $domain])->DomainGetRegistrarLockResult;
        return [
            'expires_at' => self::date((string)$r->DomainDetails->ExpiredDate),
            'status' => strtolower((string)$r['Status']) === 'ok' ? 'active' : strtolower((string)$r['Status']),
            'nameservers' => $ns,
            'locked' => (string)$lock['RegistrarLockStatus'] === 'true',
            'auto_renew' => null,
        ];
    }

    public function listDomains(): array
    {
        $out = []; $page = 1;
        do {
            $r = $this->call('namecheap.domains.getList', ['PageSize' => 100, 'Page' => $page]);
            foreach ($r->DomainGetListResult->Domain ?? [] as $d) {
                $out[] = ['domain' => (string)$d['Name'], 'expires_at' => self::date((string)$d['Expires']), 'status' => (string)$d['IsExpired'] === 'true' ? 'expired' : 'active'];
            }
            $total = (int)($r->Paging->TotalItems ?? 0);
            $page++;
        } while (count($out) < $total && $page < 50);
        return $out;
    }

    public function setNameservers(string $domain, array $nameservers): void
    {
        [$sld, $tld] = self::split($domain);
        $this->call('namecheap.domains.dns.setCustom', ['SLD' => $sld, 'TLD' => $tld, 'Nameservers' => implode(',', $nameservers)]);
    }

    public function setLock(string $domain, bool $locked): void
    {
        $this->call('namecheap.domains.setRegistrarLock', ['DomainName' => $domain, 'LockAction' => $locked ? 'LOCK' : 'UNLOCK']);
    }

    public function getDns(string $domain): array
    {
        [$sld, $tld] = self::split($domain);
        $r = $this->call('namecheap.domains.dns.getHosts', ['SLD' => $sld, 'TLD' => $tld]);
        $out = [];
        foreach ($r->DomainDNSGetHostsResult->host ?? [] as $h) {
            $out[] = ['type' => (string)$h['Type'], 'host' => (string)$h['Name'], 'value' => (string)$h['Address'], 'ttl' => (int)$h['TTL'], 'priority' => $h['Type'] == 'MX' ? (int)$h['MXPref'] : null];
        }
        return $out;
    }

    public function setDns(string $domain, array $records): void
    {
        [$sld, $tld] = self::split($domain);
        $p = ['SLD' => $sld, 'TLD' => $tld];
        foreach (array_values($records) as $i => $r) {
            $n = $i + 1;
            $p["HostName$n"] = $r['host']; $p["RecordType$n"] = $r['type']; $p["Address$n"] = $r['value']; $p["TTL$n"] = $r['ttl'] ?? 1800;
            if ($r['type'] === 'MX') $p["MXPref$n"] = $r['priority'] ?? 10;
        }
        $this->call('namecheap.domains.dns.setHosts', $p);
    }
}
