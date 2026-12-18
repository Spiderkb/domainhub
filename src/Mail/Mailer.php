<?php
declare(strict_types=1);
namespace App\Mail;

use App\Core\Settings;

/**
 * Pošiljanje e-pošte brez zunanjih knjižnic.
 * Gonilniki: smtp (STARTTLS / SSL, AUTH LOGIN), mail (PHP mail()), log (zapis v storage/mail.log za razvoj).
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $html, ?string $text = null): void
    {
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) throw new \RuntimeException("Neveljaven prejemnik: $to");
        $fromEmail = Settings::get('mail_from_email') ?: 'noreply@' . (parse_url((string)config('app_url'), PHP_URL_HOST) ?: 'localhost');
        $fromName = Settings::get('mail_from_name') ?: (string)config('app_name');
        $text ??= trim(html_entity_decode(strip_tags(preg_replace('#<(br|/p|/tr|/h\d|/div)\s*/?>#i', "\n", $html)), ENT_QUOTES, 'UTF-8'));
        $message = self::build($fromEmail, $fromName, $to, $subject, $html, $text);

        match (Settings::get('mail_driver', 'log')) {
            'smtp' => self::smtp($fromEmail, $to, $message),
            'mail' => self::phpMail($to, $message),
            default => self::log($to, $subject, $message),
        };
    }

    private static function encodeHeader(string $v): string
    {
        return preg_match('/[^\x20-\x7E]/', $v) ? '=?UTF-8?B?' . base64_encode($v) . '?=' : $v;
    }

    private static function build(string $fromEmail, string $fromName, string $to, string $subject, string $html, string $text): array
    {
        $boundary = 'b' . bin2hex(random_bytes(12));
        $domain = substr(strrchr($fromEmail, '@'), 1) ?: 'localhost';
        $headers = [
            'Date' => date('r'),
            'From' => self::encodeHeader($fromName) . " <$fromEmail>",
            'To' => "<$to>",
            'Subject' => self::encodeHeader($subject),
            'Message-ID' => '<' . bin2hex(random_bytes(16)) . "@$domain>",
            'MIME-Version' => '1.0',
            'Content-Type' => "multipart/alternative; boundary=\"$boundary\"",
        ];
        if ($reply = Settings::get('support_email')) $headers['Reply-To'] = "<$reply>";
        $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($text))
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html))
            . "--$boundary--\r\n";
        return ['headers' => $headers, 'body' => $body];
    }

    private static function log(string $to, string $subject, array $m): void
    {
        $line = sprintf("[%s] To: %s | %s\n", date('Y-m-d H:i:s'), $to, $subject);
        file_put_contents(BASE_PATH . '/storage/mail.log', $line, FILE_APPEND | LOCK_EX);
        // celotno zadnje sporočilo za predogled med razvojem
        file_put_contents(BASE_PATH . '/storage/mail-last.eml', implode("\r\n", array_map(fn($k, $v) => "$k: $v", array_keys($m['headers']), $m['headers'])) . "\r\n\r\n" . $m['body']);
    }

    private static function phpMail(string $to, array $m): void
    {
        $h = $m['headers'];
        $subject = $h['Subject'];
        unset($h['To'], $h['Subject']);
        $hdr = implode("\r\n", array_map(fn($k, $v) => "$k: $v", array_keys($h), $h));
        if (!mail($to, $subject, $m['body'], $hdr)) throw new \RuntimeException('PHP mail() ni uspel');
    }

    private static function smtp(string $from, string $to, array $m): void
    {
        $host = Settings::get('smtp_host') ?: throw new \RuntimeException('SMTP strežnik ni nastavljen');
        $port = (int)(Settings::get('smtp_port') ?: 587);
        $enc = Settings::get('smtp_encryption', 'tls'); // tls (STARTTLS), ssl, none
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true]]);
        $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . "$host:$port";
        $s = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
        if (!$s) throw new \RuntimeException("SMTP povezava ni uspela: $errstr");
        stream_set_timeout($s, 20);

        $read = function () use ($s): string {
            $data = '';
            while (($line = fgets($s, 515)) !== false) { $data .= $line; if (isset($line[3]) && $line[3] === ' ') break; }
            return $data;
        };
        $cmd = function (string $c, array $ok) use ($s, $read): string {
            if ($c !== '') fwrite($s, $c . "\r\n");
            $r = $read();
            if (!in_array((int)substr($r, 0, 3), $ok, true)) {
                $shown = str_starts_with($c, 'AUTH') || strlen($c) > 60 ? '(auth)' : $c;
                throw new \RuntimeException("SMTP napaka pri $shown: " . trim($r));
            }
            return $r;
        };
        $ehloHost = parse_url((string)config('app_url'), PHP_URL_HOST) ?: 'localhost';
        try {
            $cmd('', [220]);
            $cmd("EHLO $ehloHost", [250]);
            if ($enc === 'tls') {
                $cmd('STARTTLS', [220]);
                if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new \RuntimeException('STARTTLS ni uspel');
                $cmd("EHLO $ehloHost", [250]);
            }
            if ($user = Settings::get('smtp_username')) {
                $cmd('AUTH LOGIN', [334]);
                $cmd(base64_encode($user), [334]);
                $cmd(base64_encode((string)Settings::get('smtp_password')), [235]);
            }
            $cmd("MAIL FROM:<$from>", [250]);
            $cmd("RCPT TO:<$to>", [250, 251]);
            $cmd('DATA', [354]);
            $hdr = implode("\r\n", array_map(fn($k, $v) => "$k: $v", array_keys($m['headers']), $m['headers']));
            // dot-stuffing
            $data = preg_replace('/^\./m', '..', $hdr . "\r\n\r\n" . $m['body']);
            $cmd($data . "\r\n.", [250]);
            $cmd('QUIT', [221]);
        } finally {
            fclose($s);
        }
    }
}
