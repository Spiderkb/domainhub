<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Activity;
use App\Core\DB;
use App\Registrars\AbstractRegistrar;
use App\Registrars\RegistrarException;
use App\Registrars\RegistrarFactory;

final class DomainService
{
    public const MAX_YEARS = 10;

    public static function normalize(string $name): string
    {
        $name = strtolower(trim($name));
        $name = preg_replace('#^https?://#', '', $name);
        $name = preg_replace('#^www\.#', '', $name);
        $name = explode('/', $name)[0];
        if (function_exists('idn_to_ascii') && preg_match('/[^\x00-\x7F]/', $name)) {
            $name = idn_to_ascii($name, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: $name;
        }
        return $name;
    }

    public static function isValid(string $domain): bool
    {
        return (bool)preg_match('/^(?=.{4,253}$)([a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $domain);
    }

    public static function tldOf(string $domain): string { return substr($domain, strpos($domain, '.') + 1); }

    public static function tld(string $tld): ?array
    {
        return DB::one('SELECT * FROM tlds WHERE tld = ? AND enabled = 1', [$tld]);
    }

    /** Registrar za TLD: dodeljen v ceniku, sicer privzeti. */
    public static function registrarForTld(string $tld): array
    {
        $row = DB::one('SELECT r.* FROM tlds t JOIN registrars r ON r.id = t.registrar_id WHERE t.tld = ? AND r.enabled = 1', [$tld])
            ?? DB::one('SELECT * FROM registrars WHERE enabled = 1 AND is_default = 1')
            ?? DB::one('SELECT * FROM registrars WHERE enabled = 1 ORDER BY id LIMIT 1');
        if (!$row) throw new RegistrarException('Noben registrar ni omogočen. Administrator mora nastaviti vsaj enega.');
        return $row;
    }

    public static function driverFor(array $domain): AbstractRegistrar
    {
        if (!$domain['registrar_id']) throw new RegistrarException('Domena nima dodeljenega registrarja.');
        return RegistrarFactory::byId((int)$domain['registrar_id']);
    }

    public static function contactFor(array $user): array
    {
        $c = [];
        foreach (['first_name', 'last_name', 'company', 'email', 'phone', 'address', 'city', 'state', 'zip', 'country'] as $k) $c[$k] = (string)($user[$k] ?? '');
        foreach (['first_name', 'last_name', 'email', 'phone', 'address', 'city', 'zip', 'country'] as $req) {
            if ($c[$req] === '') throw new RegistrarException('Kontaktni podatki niso popolni (manjka: ' . $req . '). Dopolnite profil.');
        }
        return $c;
    }

    public static function defaultNameservers(): array
    {
        $v = (string)DB::value("SELECT value FROM settings WHERE name = 'default_nameservers'");
        return array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', $v))));
    }

    /**
     * Iskanje: "mojadomena" → preveri vse izpostavljene TLD-je; "mojadomena.si" → ta TLD + predlogi.
     * @return list<array{domain:string, tld:string, available:?bool, premium:bool, price:?float, renew:?float, error:?string}>
     */
    public static function search(string $query): array
    {
        $q = self::normalize($query);
        $sld = preg_replace('/[^a-z0-9-]/', '', explode('.', $q)[0]);
        if ($sld === '' || strlen($sld) > 63) return [];
        $tlds = DB::all('SELECT * FROM tlds WHERE enabled = 1 ORDER BY featured DESC, register_price ASC');
        $wanted = str_contains($q, '.') ? self::tldOf($q) : null;
        usort($tlds, fn($a, $b) => ($b['tld'] === $wanted) <=> ($a['tld'] === $wanted));
        $tlds = array_slice(array_values(array_filter($tlds, fn($t) => $t['tld'] === $wanted || $t['featured'])), 0, 10);
        if (!$tlds) return [];

        // združi po registrarju, da en klic preveri več domen
        $groups = [];
        foreach ($tlds as $t) {
            try { $reg = self::registrarForTld($t['tld']); } catch (RegistrarException $e) { $groups['none'][] = [$t, null]; continue; }
            $groups[$reg['id']]['reg'] = $reg;
            $groups[$reg['id']]['items'][] = $t;
        }
        $results = [];
        foreach ($groups as $gid => $g) {
            if ($gid === 'none') {
                foreach ($g as [$t]) $results[] = self::result("$sld.{$t['tld']}", $t, null, 'Ni registrarja');
                continue;
            }
            $names = array_map(fn($t) => "$sld.{$t['tld']}", $g['items']);
            try {
                $checks = RegistrarFactory::fromRow($g['reg'])->checkAvailability($names);
                $byName = [];
                foreach ($checks as $c) $byName[strtolower($c['domain'])] = $c;
                foreach ($g['items'] as $t) {
                    $n = "$sld.{$t['tld']}";
                    $results[] = self::result($n, $t, $byName[$n] ?? null, isset($byName[$n]) ? null : 'Ni odgovora');
                }
            } catch (\Throwable $e) {
                foreach ($g['items'] as $t) $results[] = self::result("$sld.{$t['tld']}", $t, null, 'Preverjanje ni uspelo');
                Activity::log('search.error', $g['reg']['label'] . ': ' . $e->getMessage());
            }
        }
        $order = array_flip(array_map(fn($t) => $t['tld'], $tlds));
        usort($results, fn($a, $b) => $order[$a['tld']] <=> $order[$b['tld']]);
        return $results;
    }

    private static function result(string $domain, array $tld, ?array $check, ?string $error): array
    {
        $premium = (bool)($check['premium'] ?? false);
        return [
            'domain' => $domain, 'tld' => $tld['tld'], 'available' => $check ? (bool)$check['available'] : null,
            'premium' => $premium, 'price' => $premium ? null : (float)$tld['register_price'], 'renew' => (float)$tld['renew_price'], 'error' => $error,
        ];
    }

    public static function charge(int $userId, float $amount, string $type, string $description, ?int $domainId = null): int
    {
        return DB::transaction(function () use ($userId, $amount, $type, $description, $domainId) {
            $bal = (float)DB::value('SELECT balance FROM users WHERE id = ?', [$userId]);
            if ($amount < 0 && $bal + $amount < -0.001) throw new RegistrarException('Nezadostno dobroimetje. Potrebno: ' . money(-$amount) . ', na voljo: ' . money($bal));
            $new = round($bal + $amount, 2);
            DB::update('users', ['balance' => $new], 'id = ?', [$userId]);
            return DB::insert('transactions', ['user_id' => $userId, 'domain_id' => $domainId, 'type' => $type, 'amount' => $amount, 'balance_after' => $new, 'description' => $description, 'created_at' => date('Y-m-d H:i:s')]);
        });
    }

    public static function register(array $user, string $domain, int $years, array $nameservers = []): int
    {
        $domain = self::normalize($domain);
        if (!self::isValid($domain)) throw new RegistrarException('Neveljavno ime domene.');
        $years = max(1, min(self::MAX_YEARS, $years));
        if (DB::value('SELECT id FROM domains WHERE name = ?', [$domain])) throw new RegistrarException('Domena je že v sistemu.');
        $tld = self::tld(self::tldOf($domain)) ?? throw new RegistrarException('Končnica ni na voljo.');
        $price = round((float)$tld['register_price'] + (float)$tld['renew_price'] * ($years - 1), 2);
        $reg = self::registrarForTld($tld['tld']);
        $contact = self::contactFor($user);
        $nameservers = $nameservers ?: self::defaultNameservers();

        // najprej rezerviraj sredstva, ob napaki vrni
        $txId = self::charge((int)$user['id'], -$price, 'debit', "Registracija $domain ($years let)");
        try {
            $r = RegistrarFactory::fromRow($reg)->register($domain, $years, $contact, $nameservers);
        } catch (\Throwable $e) {
            self::charge((int)$user['id'], $price, 'refund', "Vračilo – registracija $domain ni uspela");
            Activity::log('domain.register_failed', "$domain: " . $e->getMessage(), (int)$user['id']);
            throw $e;
        }
        $id = DB::insert('domains', [
            'user_id' => $user['id'], 'registrar_id' => $reg['id'], 'name' => $domain, 'status' => 'active',
            'registered_at' => date('Y-m-d'), 'expires_at' => $r['expires_at'] ?? date('Y-m-d', strtotime("+$years years")),
            'locked' => 1, 'nameservers' => json_encode($nameservers), 'order_id' => $r['order_id'] ?? null, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        DB::update('transactions', ['domain_id' => $id], 'id = ?', [$txId]);
        Activity::log('domain.register', "Registrirana $domain za $years let pri {$reg['label']}", (int)$user['id'], $id);
        return $id;
    }

    public static function transfer(array $user, string $domain, string $authCode): int
    {
        $domain = self::normalize($domain);
        if (!self::isValid($domain)) throw new RegistrarException('Neveljavno ime domene.');
        if ($authCode === '') throw new RegistrarException('EPP / avtorizacijska koda je obvezna.');
        if (DB::value('SELECT id FROM domains WHERE name = ?', [$domain])) throw new RegistrarException('Domena je že v sistemu.');
        $tld = self::tld(self::tldOf($domain)) ?? throw new RegistrarException('Končnica ni na voljo.');
        $price = (float)$tld['transfer_price'];
        $reg = self::registrarForTld($tld['tld']);
        $contact = self::contactFor($user);
        $txId = $price > 0 ? self::charge((int)$user['id'], -$price, 'debit', "Prenos $domain") : null;
        try {
            $r = RegistrarFactory::fromRow($reg)->transfer($domain, $authCode, $contact);
        } catch (\Throwable $e) {
            if ($price > 0) self::charge((int)$user['id'], $price, 'refund', "Vračilo – prenos $domain ni uspel");
            throw $e;
        }
        $id = DB::insert('domains', ['user_id' => $user['id'], 'registrar_id' => $reg['id'], 'name' => $domain, 'status' => 'transfer', 'order_id' => $r['order_id'] ?? null, 'created_at' => date('Y-m-d H:i:s')]);
        if ($txId) DB::update('transactions', ['domain_id' => $id], 'id = ?', [$txId]);
        Activity::log('domain.transfer', "Zahtevan prenos $domain k {$reg['label']}", (int)$user['id'], $id);
        return $id;
    }

    public static function renew(array $domain, int $years, bool $charge = true): void
    {
        $years = max(1, min(self::MAX_YEARS, $years));
        $tld = DB::one('SELECT * FROM tlds WHERE tld = ?', [self::tldOf($domain['name'])]);
        $price = round((float)($tld['renew_price'] ?? 0) * $years, 2);
        $uid = (int)$domain['user_id'];
        if ($charge && $uid && $price > 0) self::charge($uid, -$price, 'debit', "Podaljšanje {$domain['name']} ($years let)", (int)$domain['id']);
        try {
            $r = self::driverFor($domain)->renew($domain['name'], $years, $domain['expires_at']);
        } catch (\Throwable $e) {
            if ($charge && $uid && $price > 0) self::charge($uid, $price, 'refund', "Vračilo – podaljšanje {$domain['name']} ni uspelo", (int)$domain['id']);
            throw $e;
        }
        $exp = $r['expires_at'] ?? date('Y-m-d', strtotime(($domain['expires_at'] ?: 'today') . " +$years years"));
        DB::update('domains', ['expires_at' => $exp, 'status' => 'active'], 'id = ?', [$domain['id']]);
        Activity::log('domain.renew', "Podaljšana {$domain['name']} za $years let (do $exp)", null, (int)$domain['id']);
    }

    /** Osveži podatke ene domene pri registrarju. */
    public static function sync(array $domain): array
    {
        $info = self::driverFor($domain)->getInfo($domain['name']);
        $data = ['last_synced_at' => date('Y-m-d H:i:s')];
        if (!empty($info['expires_at'])) $data['expires_at'] = $info['expires_at'];
        if (!empty($info['status'])) $data['status'] = $info['status'];
        if (!empty($info['nameservers'])) $data['nameservers'] = json_encode(array_values($info['nameservers']));
        if (isset($info['locked'])) $data['locked'] = $info['locked'] ? 1 : 0;
        if (isset($info['auto_renew'])) $data['auto_renew'] = $info['auto_renew'] ? 1 : 0;
        DB::update('domains', $data, 'id = ?', [$domain['id']]);
        return $info;
    }

    /** Uvozi vse domene iz računa pri registrarju. Vrne [novih, posodobljenih]. */
    public static function importFromRegistrar(int $registrarId): array
    {
        $list = RegistrarFactory::byId($registrarId)->listDomains();
        $new = $upd = 0;
        foreach ($list as $d) {
            $name = strtolower($d['domain']);
            $existing = DB::one('SELECT id FROM domains WHERE name = ?', [$name]);
            $data = ['registrar_id' => $registrarId, 'expires_at' => $d['expires_at'] ?? null, 'status' => $d['status'] ?? 'active', 'last_synced_at' => date('Y-m-d H:i:s')];
            if ($existing) { DB::update('domains', $data, 'id = ?', [$existing['id']]); $upd++; }
            else { DB::insert('domains', $data + ['name' => $name, 'created_at' => date('Y-m-d H:i:s')]); $new++; }
        }
        Activity::log('registrar.import', "Uvoz domen: $new novih, $upd posodobljenih");
        return [$new, $upd];
    }

    public static function stats(?int $userId = null): array
    {
        $w = $userId ? 'WHERE user_id = ' . (int)$userId : '';
        $and = $userId ? 'AND user_id = ' . (int)$userId : '';
        $soon = date('Y-m-d', strtotime('+30 days'));
        $today = date('Y-m-d');
        return [
            'total' => (int)DB::value("SELECT COUNT(*) FROM domains $w"),
            'active' => (int)DB::value("SELECT COUNT(*) FROM domains WHERE status = 'active' $and"),
            'expiring' => (int)DB::value("SELECT COUNT(*) FROM domains WHERE expires_at BETWEEN ? AND ? $and", [$today, $soon]),
            'expired' => (int)DB::value("SELECT COUNT(*) FROM domains WHERE expires_at < ? $and", [$today]),
        ];
    }

    /** Število domen, ki potečejo, po mesecih za naslednjih 12 mesecev. */
    public static function expiryTimeline(?int $userId = null): array
    {
        $out = [];
        for ($i = 0; $i < 12; $i++) {
            $start = date('Y-m-01', strtotime("first day of +$i month"));
            $end = date('Y-m-t', strtotime($start));
            $sql = 'SELECT COUNT(*) FROM domains WHERE expires_at BETWEEN ? AND ?' . ($userId ? ' AND user_id = ' . (int)$userId : '');
            $out[] = ['label' => $start, 'count' => (int)DB::value($sql, [$start, $end])];
        }
        return $out;
    }
}
