<?php
declare(strict_types=1);
namespace App\Core;

/**
 * Šifriranje API poverilnic in drugih skrivnosti.
 *
 * Privzeto OpenSSL AES-256-GCM (na voljo skoraj povsod). Če je nameščen libsodium, se uporabi
 * XSalsa20-Poly1305. Oba načina sta overjena (zaznata spremembo podatkov).
 * Oblika zapisa:  "g1:" + base64(iv[12] . tag[16] . ciphertext)   – OpenSSL AES-256-GCM
 *                 base64(nonce[24] . ciphertext)                    – libsodium (brez predpone, združljivo s starejšimi zapisi)
 */
final class Crypto
{
    private const GCM_PREFIX = 'g1:';

    private static function key(): string
    {
        $key = base64_decode((string)Config::get('app_key'), true);
        if ($key === false || strlen($key) !== 32) throw new \RuntimeException('Neveljaven app_key v config.php');
        return $key;
    }

    public static function generateKey(): string { return base64_encode(random_bytes(32)); }

    public static function hasSodium(): bool { return function_exists('sodium_crypto_secretbox'); }
    public static function hasOpenSsl(): bool { return function_exists('openssl_encrypt') && in_array('aes-256-gcm', openssl_get_cipher_methods(), true); }
    public static function available(): bool { return self::hasSodium() || self::hasOpenSsl(); }

    public static function backend(): string { return self::hasSodium() ? 'libsodium (XSalsa20-Poly1305)' : (self::hasOpenSsl() ? 'OpenSSL (AES-256-GCM)' : 'ni na voljo'); }

    public static function encrypt(string $plain): string
    {
        if (self::hasSodium()) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, self::key()));
        }
        if (self::hasOpenSsl()) {
            $iv = random_bytes(12);
            $tag = '';
            $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag, '', 16);
            if ($cipher === false) throw new \RuntimeException('Šifriranje ni uspelo');
            return self::GCM_PREFIX . base64_encode($iv . $tag . $cipher);
        }
        throw new \RuntimeException('Za šifriranje je potrebna razširitev PHP sodium ali openssl.');
    }

    public static function decrypt(string $cipher): string
    {
        if (str_starts_with($cipher, self::GCM_PREFIX)) {
            $raw = base64_decode(substr($cipher, strlen(self::GCM_PREFIX)), true);
            if ($raw === false || strlen($raw) < 28 || !self::hasOpenSsl()) return '';
            $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
            return $plain === false ? '' : $plain;
        }
        if (!self::hasSodium()) return '';
        $raw = base64_decode($cipher, true);
        if ($raw === false || strlen($raw) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) return '';
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), self::key());
        return $plain === false ? '' : $plain;
    }
}
