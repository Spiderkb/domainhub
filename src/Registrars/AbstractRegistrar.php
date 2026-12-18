<?php
declare(strict_types=1);
namespace App\Registrars;

abstract class AbstractRegistrar implements RegistrarInterface
{
    public function __construct(protected array $credentials = [], protected bool $sandbox = false) {}

    public static function supports(string $capability): bool
    {
        return in_array($capability, static::meta()['capabilities'], true);
    }

    protected function cred(string $key): string
    {
        $v = trim((string)($this->credentials[$key] ?? ''));
        if ($v === '') throw new RegistrarException('Manjka poverilnica: ' . $key);
        return $v;
    }

    protected function unsupported(string $op): never
    {
        throw UnsupportedOperation::for(static::meta()['name'], $op);
    }

    /** example.co.uk → ['example', 'co.uk'] */
    protected static function split(string $domain): array
    {
        $domain = strtolower(trim($domain, ". \t"));
        $pos = strpos($domain, '.');
        if ($pos === false) throw new RegistrarException("Neveljavna domena: $domain");
        return [substr($domain, 0, $pos), substr($domain, $pos + 1)];
    }

    protected static function date(?string $v): ?string
    {
        if (!$v) return null;
        $ts = is_numeric($v) ? (int)$v : strtotime($v);
        if ($ts > 20000000000) $ts = intdiv($ts, 1000); // milisekunde
        return $ts ? date('Y-m-d', $ts) : null;
    }

    protected static function xml(string $body): \SimpleXMLElement
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        libxml_use_internal_errors($prev);
        if ($xml === false) throw new RegistrarException('Neveljaven XML odgovor ponudnika');
        return $xml;
    }

    protected static function fullName(array $c): string { return trim(($c['first_name'] ?? '') . ' ' . ($c['last_name'] ?? '')); }

    // privzete implementacije za nepodprte operacije
    public function register(string $domain, int $years, array $contact, array $nameservers): array { $this->unsupported('registracija'); }
    public function renew(string $domain, int $years, ?string $currentExpiry = null): array { $this->unsupported('podaljšanje'); }
    public function transfer(string $domain, string $authCode, array $contact): array { $this->unsupported('prenos'); }
    public function listDomains(): array { $this->unsupported('seznam domen'); }
    public function setNameservers(string $domain, array $nameservers): void { $this->unsupported('imenski strežniki'); }
    public function setLock(string $domain, bool $locked): void { $this->unsupported('zaklep'); }
    public function setAutoRenew(string $domain, bool $enabled): void { $this->unsupported('samodejno podaljšanje'); }
    public function getAuthCode(string $domain): string { $this->unsupported('EPP koda'); }
    public function getDns(string $domain): array { $this->unsupported('DNS'); }
    public function setDns(string $domain, array $records): void { $this->unsupported('DNS'); }
    public function checkAvailability(array $domains): array { $this->unsupported('preverjanje razpoložljivosti'); }
}
