<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Crypto;
use App\Core\Http;
use App\Registrars\RegistrarFactory;

/** Omrežna diagnostika povezave z registrarjem: DNS, TCP, TLS, javni IP in podroben izpis API klica. */
final class Diagnostics
{
    /** API naslovi gonilnikov: [produkcija, sandbox] */
    public const ENDPOINTS = [
        'opensrs' => ['https://rr-n1-tor.opensrs.net:55443', 'https://horizon.opensrs.net:55443'],
        'namecheap' => ['https://api.namecheap.com/xml.response', 'https://api.sandbox.namecheap.com/xml.response'],
        'godaddy' => ['https://api.godaddy.com', 'https://api.ote-godaddy.com'],
        'cloudflare' => ['https://api.cloudflare.com', 'https://api.cloudflare.com'],
        'namecom' => ['https://api.name.com', 'https://api.dev.name.com'],
        'porkbun' => ['https://api.porkbun.com', 'https://api.porkbun.com'],
        'dynadot' => ['https://api.dynadot.com', 'https://api.dynadot.com'],
        'gandi' => ['https://api.gandi.net', 'https://api.sandbox.gandi.net'],
        'resellerclub' => ['https://httpapi.com', 'https://test.httpapi.com'],
        'enom' => ['https://reseller.enom.com', 'https://resellertest.enom.com'],
    ];

    /** Vsak korak: ['title', 'ok' => true|false|null, 'summary', 'lines' => list<string>] */
    public static function run(array $registrar): array
    {
        $steps = [];
        $creds = $registrar['credentials'] ? (json_decode(Crypto::decrypt($registrar['credentials']), true) ?: []) : [];
        $url = self::ENDPOINTS[$registrar['driver']][(int)(bool)$registrar['sandbox']] ?? null;

        $curl = curl_version();
        $steps[] = ['title' => 'Okolje strežnika', 'ok' => null, 'summary' => 'PHP ' . PHP_VERSION, 'lines' => [
            'PHP: ' . PHP_VERSION . ' (' . PHP_OS_FAMILY . ', ' . PHP_SAPI . ')',
            'cURL: ' . $curl['version'] . ', TLS: ' . $curl['ssl_version'],
            'OpenSSL: ' . (defined('OPENSSL_VERSION_TEXT') ? OPENSSL_VERSION_TEXT : 'ni'),
            'Šifriranje: ' . Crypto::backend(),
            'Proxy (okolje): ' . (getenv('HTTPS_PROXY') ?: getenv('https_proxy') ?: getenv('HTTP_PROXY') ?: 'ni nastavljen'),
            'Način: ' . ($registrar['sandbox'] ? 'sandbox / testno okolje' : 'produkcija'),
        ]];

        $ip = Http::publicIp();
        $steps[] = ['title' => 'Javni IP strežnika', 'ok' => $ip !== null, 'summary' => $ip ?? 'ni ugotovljen',
            'lines' => [$ip ? "Ta IP vpišite na seznam dovoljenih IP-jev pri registrarju: $ip" : 'Ni bilo mogoče ugotoviti javnega IP (api.ipify.org / icanhazip.com nedosegljiva).',
                'Opomba: če ima gostovanje več IP-jev, je odhodni IP lahko drugačen od IP-ja spletne strani.']];

        $steps[] = self::tcp('www.google.com', 443, 'Kontrolni test: odhodna povezava na vrata 443');

        if (!$url) {
            $steps[] = ['title' => 'API naslov', 'ok' => null, 'summary' => 'Ta gonilnik nima zunanjega API-ja', 'lines' => []];
            return $steps;
        }
        $host = (string)parse_url($url, PHP_URL_HOST);
        $port = (int)(parse_url($url, PHP_URL_PORT) ?: 443);

        $ips = @gethostbynamel($host) ?: [];
        $steps[] = ['title' => "DNS: $host", 'ok' => (bool)$ips, 'summary' => $ips ? implode(', ', $ips) : 'ime ni razrešeno',
            'lines' => $ips ? array_map(fn($i) => "A $i", $ips) : ['Strežnik ne more razrešiti imena – težava z DNS na gostovanju.']];

        $tcp = self::tcp($host, $port, "TCP povezava: $host:$port");
        $steps[] = $tcp;
        if ($tcp['ok']) $steps[] = self::tls($host, $port);

        // pravi API klic s podrobnim izpisom
        Http::$trace = [];
        $error = null; $msg = null;
        $t0 = microtime(true);
        try { $msg = RegistrarFactory::fromRow($registrar)->testConnection(); }
        catch (\Throwable $e) { $error = $e->getMessage(); }
        $trace = Http::$trace; Http::$trace = null;
        $lines = ['Rezultat: ' . ($error ? "NAPAKA – $error" : $msg), sprintf('Skupni čas: %.0f ms', (microtime(true) - $t0) * 1000)];
        foreach ($trace as $i => $t) {
            $lines[] = '';
            $lines[] = sprintf('── Zahteva %d: %s %s', $i + 1, $t['method'], $t['url']);
            $lines[] = sprintf('HTTP status: %s · IP %s:%s · DNS %.0f ms · TCP %.0f ms · TLS %.0f ms · skupaj %.0f ms', $t['status'] ?: '—', $t['ip'] ?: '—', $t['port'] ?: '—', $t['time_dns'] * 1000, $t['time_connect'] * 1000, $t['time_tls'] * 1000, $t['time_total'] * 1000);
            if ($t['errno']) $lines[] = "cURL napaka {$t['errno']}: {$t['error']}";
            $lines[] = '[cURL verbose]';
            foreach (explode("\n", trim($t['verbose'])) as $v) $lines[] = $v;
            if ($t['body'] !== '') { $lines[] = '[odgovor strežnika]'; foreach (explode("\n", trim($t['body'])) as $b) $lines[] = $b; }
        }
        $steps[] = ['title' => 'API klic (test povezave)', 'ok' => $error === null, 'summary' => $error ? 'neuspešno' : 'uspešno', 'lines' => self::redact($lines, $creds)];
        return $steps;
    }

    private static function tcp(string $host, int $port, string $title): array
    {
        $t0 = microtime(true);
        $s = @stream_socket_client("tcp://$host:$port", $errno, $errstr, 8);
        $ms = (microtime(true) - $t0) * 1000;
        if ($s) { fclose($s); return ['title' => $title, 'ok' => true, 'summary' => sprintf('odprto (%.0f ms)', $ms), 'lines' => []]; }
        $hint = match (true) {
            stripos($errstr, 'refused') !== false => 'Povezava zavrnjena (RST): odhodna vrata blokira požarni zid gostovanja ali ciljni strežnik zavrača vaš IP.',
            stripos($errstr, 'timed out') !== false || $errno === 110 => 'Časovna omejitev: paketi se tiho zavržejo – običajno požarni zid gostovanja ali ciljni seznam dovoljenih IP-jev.',
            default => 'Povezave ni bilo mogoče vzpostaviti.',
        };
        return ['title' => $title, 'ok' => false, 'summary' => sprintf('NI povezave po %.0f ms', $ms), 'lines' => ["Napaka $errno: $errstr", $hint]];
    }

    private static function tls(string $host, int $port): array
    {
        $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $t0 = microtime(true);
        $s = @stream_socket_client("ssl://$host:$port", $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
        $ms = (microtime(true) - $t0) * 1000;
        if (!$s) {
            $ssl = [];
            while ($m = openssl_error_string()) $ssl[] = $m;
            return ['title' => "TLS rokovanje: $host:$port", 'ok' => false, 'summary' => 'neuspešno', 'lines' => array_merge(["Napaka $errno: $errstr"], $ssl, ['Možni vzroki: zastarel paket CA certifikatov, prestrezanje prometa (proxy) ali zavrnjen IP.'])];
        }
        $cert = openssl_x509_parse(stream_context_get_params($s)['options']['ssl']['peer_certificate'] ?? '') ?: [];
        $meta = stream_get_meta_data($s);
        fclose($s);
        return ['title' => "TLS rokovanje: $host:$port", 'ok' => true, 'summary' => sprintf('uspešno (%.0f ms)', $ms), 'lines' => [
            'Protokol: ' . ($meta['crypto']['protocol'] ?? '?') . ', šifra: ' . ($meta['crypto']['cipher_name'] ?? '?'),
            'Certifikat: ' . ($cert['subject']['CN'] ?? '?') . ', izdajatelj: ' . ($cert['issuer']['O'] ?? $cert['issuer']['CN'] ?? '?'),
            'Velja do: ' . (isset($cert['validTo_time_t']) ? date('d. m. Y', $cert['validTo_time_t']) : '?'),
        ]];
    }

    /** Odstrani poverilnice iz izpisa. */
    private static function redact(array $lines, array $creds): array
    {
        $secrets = array_filter(array_map('strval', array_values($creds)), fn($v) => strlen($v) >= 4);
        return array_map(function ($l) use ($secrets) {
            foreach ($secrets as $sec) $l = str_replace($sec, '***', $l);
            return preg_replace('/^(> )?(Authorization|Proxy-Authorization|X-Signature|X-Username|Stripe-Signature):.*/im', '$1$2: ***', (string)$l);
        }, $lines);
    }
}
