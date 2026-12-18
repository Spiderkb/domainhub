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
            curl_close($ch);
            throw new \App\Registrars\RegistrarException("Napaka povezave: $err");
        }
        $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return new HttpResponse($status, (string)$resp);
    }

    public static function json(string $method, string $url, array $headers = [], ?array $payload = null, array $query = []): HttpResponse
    {
        $headers += ['Accept' => 'application/json'];
        $body = null;
        if ($payload !== null) { $headers['Content-Type'] = 'application/json'; $body = json_encode($payload, JSON_UNESCAPED_SLASHES); }
        return self::request($method, $url, $headers, $body, $query);
    }
}
