<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** eNom (Tucows) Reseller API. https://api.enom.com/docs */
final class Enom extends AbstractRegistrar
{
    public static function meta(): array
    {
        return [
            'name' => 'eNom',
            'website' => 'https://www.enom.com',
            'color' => '#00a0df',
            'description' => 'Veleprodajni registrar (Tucows), interface.asp API.',
            'fields' => [
                ['key' => 'uid', 'label' => 'Reseller ID (uid)', 'type' => 'text'],
                ['key' => 'pw', 'label' => 'API žeton / geslo', 'type' => 'password'],
            ],
            'capabilities' => ['register', 'renew', 'transfer', 'nameservers', 'lock', 'autorenew', 'dns', 'sync'],
        ];
    }

    private function call(string $command, array $params = []): \SimpleXMLElement
    {
        $url = $this->sandbox ? 'https://resellertest.enom.com/interface.asp' : 'https://reseller.enom.com/interface.asp';
        $res = Http::request('POST', $url, ['Content-Type' => 'application/x-www-form-urlencoded'], ['uid' => $this->cred('uid'), 'pw' => $this->cred('pw'), 'command' => $command, 'responsetype' => 'xml'] + $params);
        $xml = self::xml($res->body);
        if ((int)$xml->ErrCount > 0) throw new RegistrarException('eNom: ' . (string)($xml->errors->Err1 ?? 'napaka'));
        return $xml;
    }

    private function sldTld(string $domain): array { [$s, $t] = self::split($domain); return ['SLD' => $s, 'TLD' => $t]; }

    public function testConnection(): string
    {
        $r = $this->call('GetBalance');
        return 'Povezava z eNom uspešna. Stanje: ' . (string)$r->AvailableBalance;
    }

    public function checkAvailability(array $domains): array
    {
        $out = [];
        foreach ($domains as $d) {
            $r = $this->call('Check', $this->sldTld($d));
            $out[] = ['domain' => $d, 'available' => (string)$r->RRPCode === '210'];
        }
        return $out;
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        $p = $this->sldTld($domain) + ['NumYears' => $years];
        foreach (array_values($nameservers) as $i => $n) $p['NS' . ($i + 1)] = $n;
        if (!$nameservers) $p['UseDNS'] = 'default';
        $p += [
            'RegistrantFirstName' => $contact['first_name'], 'RegistrantLastName' => $contact['last_name'], 'RegistrantOrganizationName' => $contact['company'] ?? '',
            'RegistrantAddress1' => $contact['address'], 'RegistrantCity' => $contact['city'], 'RegistrantStateProvince' => $contact['state'] ?: $contact['city'],
            'RegistrantPostalCode' => $contact['zip'], 'RegistrantCountry' => strtoupper($contact['country']), 'RegistrantEmailAddress' => $contact['email'], 'RegistrantPhone' => $contact['phone'],
        ];
        $r = $this->call('Purchase', $p);
        return ['order_id' => (string)$r->OrderID, 'expires_at' => date('Y-m-d', strtotime("+$years years"))];
    }

    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $this->call('Extend', $this->sldTld($domain) + ['NumYears' => $years]);
        return ['expires_at' => $this->getInfo($domain)['expires_at'] ?? null];
    }

    public function transfer(string $domain, string $authCode, array $contact): array
    {
        $r = $this->call('TP_CreateOrder', ['OrderType' => 'Autoverification', 'DomainCount' => 1, 'SLD1' => self::split($domain)[0], 'TLD1' => self::split($domain)[1], 'AuthInfo1' => $authCode, 'UseContacts' => 1]);
        return ['order_id' => (string)$r->transferorder->transferorderid];
    }

    public function getInfo(string $domain): array
    {
        $r = $this->call('GetDomainInfo', $this->sldTld($domain));
        $ns = [];
        foreach ($r->GetDomainInfo->services->entry ?? [] as $e) {
            if ((string)$e['name'] === 'dnsserver') foreach ($e->configuration->dns ?? [] as $d) $ns[] = (string)$d;
        }
        $lock = $this->call('GetRegLock', $this->sldTld($domain));
        $renew = $this->call('GetRenew', $this->sldTld($domain));
        return [
            'expires_at' => self::date((string)$r->GetDomainInfo->status->expiration), 'status' => 'active', 'nameservers' => $ns,
            'locked' => (string)$lock->{'reg-lock'} === '1', 'auto_renew' => (string)$renew->{'auto-renew'} === '1',
        ];
    }

    public function listDomains(): array
    {
        $r = $this->call('GetDomains', ['Tab' => 'IOwn', 'Display' => 100]);
        $out = [];
        foreach ($r->GetDomains->{'domain-list'}->domain ?? [] as $d) {
            $out[] = ['domain' => (string)$d->sld . '.' . (string)$d->tld, 'expires_at' => self::date((string)$d->{'expiration-date'}), 'status' => 'active'];
        }
        return $out;
    }

    public function setNameservers(string $domain, array $nameservers): void
    {
        $p = $this->sldTld($domain);
        foreach (array_values($nameservers) as $i => $n) $p['NS' . ($i + 1)] = $n;
        $this->call('ModifyNS', $p);
    }

    public function setLock(string $domain, bool $locked): void { $this->call('SetRegLock', $this->sldTld($domain) + ['UnlockRegistrar' => $locked ? '0' : '1']); }
    public function setAutoRenew(string $domain, bool $enabled): void { $this->call('SetRenew', $this->sldTld($domain) + ['RenewFlag' => $enabled ? '1' : '0']); }

    public function getDns(string $domain): array
    {
        $r = $this->call('GetHosts', $this->sldTld($domain));
        $out = [];
        foreach ($r->host ?? [] as $h) $out[] = ['type' => (string)$h->type, 'host' => (string)$h->name, 'value' => (string)$h->address, 'ttl' => 3600, 'priority' => (string)$h->type === 'MX' ? (int)$h->mxpref : null];
        return $out;
    }

    public function setDns(string $domain, array $records): void
    {
        $p = $this->sldTld($domain);
        foreach (array_values($records) as $i => $r) {
            $n = $i + 1;
            $p["HostName$n"] = $r['host']; $p["RecordType$n"] = $r['type']; $p["Address$n"] = $r['value'];
            if ($r['type'] === 'MX') $p["MXPref$n"] = $r['priority'] ?? 10;
        }
        $this->call('SetHosts', $p);
    }
}
