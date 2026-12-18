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
        $resp = curl_exec($ch);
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
        return match ($errno) {
            CURLE_COULDNT_CONNECT, CURLE_OPERATION_TIMEDOUT, CURLE_RECV_ERROR, CURLE_GOT_NOTHING => $msg . " Najpogostejša vzroka: (1) požarni zid gostovanja blokira odhodna vrata $port – prosite ponudnika gostovanja, da odpre odhodni TCP promet na $host:$port; (2) javni IP strežnika ni na seznamu dovoljenih IP-jev v nastavitvah API pri ponudniku.",
            CURLE_COULDNT_RESOLVE_HOST => $msg . ' Strežnik ne more razrešiti imena gostitelja – preverite DNS na gostovanju.',
            CURLE_SSL_CONNECT_ERROR, CURLE_PEER_FAILED_VERIFICATION, CURLE_SSL_CACERT_BADFILE => $msg . ' Težava s TLS/SSL – posodobite paket CA certifikatov (ca-certificates) na strežniku.',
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
