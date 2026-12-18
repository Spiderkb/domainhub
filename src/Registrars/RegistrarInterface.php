<?php
declare(strict_types=1);
namespace App\Registrars;

/**
 * Enoten vmesnik za vse ponudnike registracije domen.
 *
 * Kontakt ($contact) je asociativno polje s ključi:
 * first_name, last_name, company, email, phone (+386.40123456), address, city, state, zip, country (ISO-2)
 *
 * DNS zapis: ['type' => 'A', 'host' => '@', 'value' => '1.2.3.4', 'ttl' => 3600, 'priority' => null]
 */
interface RegistrarInterface
{
    public const CAP_REGISTER = 'register';
    public const CAP_RENEW = 'renew';
    public const CAP_TRANSFER = 'transfer';
    public const CAP_NAMESERVERS = 'nameservers';
    public const CAP_LOCK = 'lock';
    public const CAP_AUTORENEW = 'autorenew';
    public const CAP_EPP = 'epp';
    public const CAP_DNS = 'dns';
    public const CAP_SYNC = 'sync';

    /** Metapodatki: name, website, fields (poverilnice), capabilities, sandbox */
    public static function meta(): array;

    /** Vrne kratko opisno sporočilo ob uspehu, sicer vrže RegistrarException. */
    public function testConnection(): string;

    /** @return list<array{domain:string, available:bool, premium?:bool, price?:?float}> */
    public function checkAvailability(array $domains): array;

    /** @return array{order_id?:string, expires_at?:?string} */
    public function register(string $domain, int $years, array $contact, array $nameservers): array;

    /** @return array{expires_at?:?string} */
    public function renew(string $domain, int $years, ?string $currentExpiry = null): array;

    public function transfer(string $domain, string $authCode, array $contact): array;

    /** @return array{expires_at?:?string, status?:string, nameservers?:list<string>, locked?:?bool, auto_renew?:?bool} */
    public function getInfo(string $domain): array;

    /** @return list<array{domain:string, expires_at?:?string, status?:string}> */
    public function listDomains(): array;

    public function setNameservers(string $domain, array $nameservers): void;
    public function setLock(string $domain, bool $locked): void;
    public function setAutoRenew(string $domain, bool $enabled): void;
    public function getAuthCode(string $domain): string;

    /** @return list<array{type:string, host:string, value:string, ttl:int, priority:?int}> */
    public function getDns(string $domain): array;
    public function setDns(string $domain, array $records): void;
}
