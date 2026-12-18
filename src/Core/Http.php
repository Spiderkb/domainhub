<?php
declare(strict_types=1);
namespace App\Core;

final class HttpResponse
{
    public function __construct(public readonly int $status, public readonly string $body, public readonly array $headers = []) {}
    public function json(): mixed { return json_decode($this->body, true); }
    public function ok(): bool { return $this->status >= 200 && $this->status < 300; }
}

/** Minimalni cURL HTTP odjemalec za klice registrarjev. */
final class Http
{
    /** Če ni null, se vsak klic zabeleži (verbose cURL, čas, odgovor) – uporablja ga diagnostika. */
    public static ?array $trace = null;

    public static function request(string $method, string $url, array $headers = [], string|array|null $body = null, array $query = []): HttpResponse
    {
        if ($query) $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        $ch = curl_init($url);
        $hdr = [];
        foreach ($headers as $k => $v) $hdr[] = is_int($k) ? $v : "$k: $v";
        if (is_array($body)) $body = http_build_query($body);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => strtoupper($method),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $hdr,
            CURLOPT_TIMEOUT => (int)Config::get('http_timeout', 30),
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_USERAGENT => 'DomainHub/1.0 (+php)',
            CURLOPT_HEADER => false,
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $log = null;
        if (self::$trace !== null) {
            $log = fopen('php://temp', 'w+');
            curl_setopt_array($ch, [CURLOPT_VERBOSE => true, CURLOPT_STDERR => $log]);
        }
        $resp = curl_exec($ch);
        if ($log) {
            rewind($log);
            self::$trace[] = [
                'method' => strtoupper($method), 'url' => preg_replace('/([?&](key|apikey|api-key|ApiKey|pw|token|secretapikey)=)[^&]*/i', '$1***', $url),
                'status' => (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'errno' => curl_errno($ch), 'error' => curl_error($ch),
                'ip' => curl_getinfo($ch, CURLINFO_PRIMARY_IP), 'port' => curl_getinfo($ch, CURLINFO_PRIMARY_PORT),
                'time_dns' => curl_getinfo($ch, CURLINFO_NAMELOOKUP_TIME), 'time_connect' => curl_getinfo($ch, CURLINFO_CONNECT_TIME),
                'time_tls' => curl_getinfo($ch, CURLINFO_APPCONNECT_TIME), 'time_total' => curl_getinfo($ch, CURLINFO_TOTAL_TIME),
                'verbose' => (string)stream_get_contents($log), 'body' => is_string($resp) ? mb_substr($resp, 0, 4000) : '',
            ];
            fclose($log);
        }
        if ($resp === false) {
            $err = curl_error($ch);
            $errno = curl_errno($ch);
            curl_close($ch);
            throw new \App\Registrars\RegistrarException(self::explain($url, $errno, $err));
        }
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return new HttpResponse($status, (string)$resp);
    }

    /** Razumljivo sporočilo za pogoste omrežne napake (s predlogom rešitve). */
    private static function explain(string $url, int $errno, string $err): string
    {
        $host = (string)parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT) ?: (str_starts_with($url, 'https') ? 443 : 80);
        $msg = "Napaka povezave z $host:$port: $err.";
        $reset = stripos($err, 'reset') !== false;
        return match (true) {
            $reset || in_array($errno, [CURLE_COULDNT_CONNECT, CURLE_OPERATION_TIMEDOUT, CURLE_RECV_ERROR, CURLE_GOT_NOTHING], true) => $msg . " Najpogostejša vzroka: (1) požarni zid gostovanja blokira odhodna vrata $port – prosite ponudnika gostovanja, da odpre odhodni TCP promet na $host:$port; (2) javni IP strežnika ni na seznamu dovoljenih IP-jev v nastavitvah API pri ponudniku. Podroben izpis: Registrarji → registrar → Podrobna diagnostika povezave.",
            $errno === CURLE_COULDNT_RESOLVE_HOST => $msg . ' Strežnik ne more razrešiti imena gostitelja – preverite DNS na gostovanju.',
            in_array($errno, [CURLE_SSL_CONNECT_ERROR, CURLE_PEER_FAILED_VERIFICATION, CURLE_SSL_CACERT_BADFILE], true) => $msg . ' Težava s TLS/SSL – posodobite paket CA certifikatov (ca-certificates) na strežniku.',
            default => $msg,
        };
    }

    /** Javni (odhodni) IP strežnika – za vpis na sezname dovoljenih IP-jev pri registrarjih. */
    public static function publicIp(): ?string
    {
        foreach (['https://api.ipify.org', 'https://icanhazip.com'] as $u) {
            $ch = curl_init($u);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 3]);
            $ip = trim((string)curl_exec($ch));
            curl_close($ch);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
        return null;
    }

    public static function json(string $method, string $url, array $headers = [], ?array $payload = null, array $query = []): HttpResponse
    {
        $headers += ['Accept' => 'application/json'];
        $body = null;
        if ($payload !== null) { $headers['Content-Type'] = 'application/json'; $body = json_encode($payload, JSON_UNESCAPED_SLASHES); }
        return self::request($method, $url, $headers, $body, $query);
    }
}
