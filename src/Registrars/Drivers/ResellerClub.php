<?php
declare(strict_types=1);
namespace App\Registrars\Drivers;

use App\Core\Http;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;

/** ResellerClub / LogicBoxes HTTP API. https://manage.resellerclub.com/kb/answer/744 */
final class ResellerClub extends AbstractRegistrar
{
    public static function meta(): array
    {
        return [
            'name' => 'ResellerClub',
            'website' => 'https://www.resellerclub.com',
            'color' => '#f7931e',
            'description' => 'LogicBoxes platforma (tudi NetEarthOne, Openprovider partnerji ipd.).',
            'fields' => [
                ['key' => 'auth_userid', 'label' => 'Reseller ID', 'type' => 'text'],
                ['key' => 'api_key', 'label' => 'API ključ', 'type' => 'password'],
                ['key' => 'customer_id', 'label' => 'Privzeti Customer ID', 'type' => 'text', 'help' => 'Kupec, pod katerim se registrirajo domene.'],
                ['key' => 'contact_id', 'label' => 'Privzeti Contact ID', 'type' => 'text', 'help' => 'Uporabi se za registranta, admin, tech in billing.'],
            ],
            'capabilities' => ['register', 'renew', 'transfer', 'nameservers', 'lock', 'epp', 'sync'],
        ];
    }

    /** LogicBoxes zahteva ponavljajoče se parametre (ns=a&ns=b), zato sestavimo poizvedbo ročno. */
    private function call(string $method, string $path, array $params = []): mixed
    {
        $base = $this->sandbox ? 'https://test.httpapi.com/api/' : 'https://httpapi.com/api/';
        $params = ['auth-userid' => $this->cred('auth_userid'), 'api-key' => $this->cred('api_key')] + $params;
        $parts = [];
        foreach ($params as $k => $v) {
            foreach ((array)$v as $item) $parts[] = rawurlencode((string)$k) . '=' . rawurlencode((string)$item);
        }
        $qs = implode('&', $parts);
        $res = $method === 'GET'
            ? Http::request('GET', $base . $path . '?' . $qs)
            : Http::request('POST', $base . $path, ['Content-Type' => 'application/x-www-form-urlencoded'], $qs);
        $data = $res->json();
        if (!$res->ok() || (is_array($data) && strtolower((string)($data['status'] ?? '')) === 'error')) {
            throw new RegistrarException('ResellerClub: ' . ($data['message'] ?? $data['error'] ?? "HTTP {$res->status}"));
        }
        return $data;
    }

    private function orderId(string $domain): string
    {
        return (string)$this->call('GET', 'domains/orderid.json', ['domain-name' => $domain]);
    }

    public function testConnection(): string
    {
        $this->call('GET', 'billing/reseller-balance.json', ['reseller-id' => $this->cred('auth_userid')]);
        return 'Povezava z ResellerClub uspešna.';
    }

    public function checkAvailability(array $domains): array
    {
        $out = [];
        foreach ($domains as $d) {
            [$sld, $tld] = self::split($d);
            $r = $this->call('GET', 'domains/available.json', ['domain-name' => $sld, 'tlds' => $tld]);
            $out[] = ['domain' => $d, 'available' => ($r[$d]['status'] ?? '') === 'available'];
        }
        return $out;
    }

    public function register(string $domain, int $years, array $contact, array $nameservers): array
    {
        $cid = $this->cred('contact_id');
        $r = $this->call('POST', 'domains/register.json', [
            'domain-name' => $domain, 'years' => $years, 'ns' => $nameservers ?: ['dns1.resellerclub.com', 'dns2.resellerclub.com'],
            'customer-id' => $this->cred('customer_id'), 'reg-contact-id' => $cid, 'admin-contact-id' => $cid,
            'tech-contact-id' => $cid, 'billing-contact-id' => $cid, 'invoice-option' => 'NoInvoice',
        ]);
        return ['order_id' => (string)($r['entityid'] ?? ''), 'expires_at' => date('Y-m-d', strtotime("+$years years"))];
    }

    public function renew(string $domain, int $years, ?string $currentExpiry = null): array
    {
        $info = $this->call('GET', 'domains/details-by-name.json', ['domain-name' => $domain, 'options' => 'OrderDetails']);
        $this->call('POST', 'domains/renew.json', ['order-id' => $info['orderid'], 'years' => $years, 'exp-date' => $info['endtime'], 'invoice-option' => 'NoInvoice']);
        return ['expires_at' => date('Y-m-d', strtotime('+' . $years . ' years', (int)$info['endtime']))];
    }

    public function transfer(string $domain, string $authCode, array $contact): array
    {
        $cid = $this->cred('contact_id');
        $r = $this->call('POST', 'domains/transfer.json', [
            'domain-name' => $domain, 'auth-code' => $authCode, 'customer-id' => $this->cred('customer_id'),
            'reg-contact-id' => $cid, 'admin-contact-id' => $cid, 'tech-contact-id' => $cid, 'billing-contact-id' => $cid, 'invoice-option' => 'NoInvoice',
        ]);
        return ['order_id' => (string)($r['entityid'] ?? '')];
    }

    public function getInfo(string $domain): array
    {
        $d = $this->call('GET', 'domains/details-by-name.json', ['domain-name' => $domain, 'options' => 'All']);
        $ns = [];
        for ($i = 1; $i <= 13; $i++) if (!empty($d["ns$i"])) $ns[] = $d["ns$i"];
        return [
            'expires_at' => self::date($d['endtime'] ?? null), 'status' => strtolower($d['currentstatus'] ?? 'active') === 'active' ? 'active' : strtolower($d['currentstatus']),
            'nameservers' => $ns, 'locked' => in_array('transferlock', (array)($d['orderstatus'] ?? []), true), 'auto_renew' => null,
        ];
    }

    public function listDomains(): array
    {
        $r = $this->call('GET', 'domains/search.json', ['no-of-records' => 500, 'page-no' => 1]);
        $out = [];
        foreach ($r as $k => $row) {
            if (!is_numeric($k)) continue;
            $out[] = ['domain' => $row['entity.description'], 'expires_at' => self::date($row['orders.endtime'] ?? null), 'status' => 'active'];
        }
        return $out;
    }

    public function setNameservers(string $domain, array $nameservers): void { $this->call('POST', 'domains/modify-ns.json', ['order-id' => $this->orderId($domain), 'ns' => array_values($nameservers)]); }

    public function setLock(string $domain, bool $locked): void
    {
        $this->call('POST', $locked ? 'domains/enable-theft-protection.json' : 'domains/disable-theft-protection.json', ['order-id' => $this->orderId($domain)]);
    }

    public function getAuthCode(string $domain): string
    {
        return (string)($this->call('GET', 'domains/details-by-name.json', ['domain-name' => $domain, 'options' => 'OrderDetails'])['domsecret'] ?? '');
    }
}
