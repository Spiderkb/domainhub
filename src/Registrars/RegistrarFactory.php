<?php
declare(strict_types=1);
namespace App\Registrars;

use App\Core\Crypto;
use App\Core\DB;

final class RegistrarFactory
{
    /** Vsi podprti gonilniki: ključ => razred */
    public const DRIVERS = [
        'opensrs'      => Drivers\OpenSrs::class,
        'namecheap'    => Drivers\Namecheap::class,
        'godaddy'      => Drivers\GoDaddy::class,
        'cloudflare'   => Drivers\Cloudflare::class,
        'namecom'      => Drivers\NameCom::class,
        'porkbun'      => Drivers\Porkbun::class,
        'dynadot'      => Drivers\Dynadot::class,
        'gandi'        => Drivers\Gandi::class,
        'resellerclub' => Drivers\ResellerClub::class,
        'enom'         => Drivers\Enom::class,
        'demo'         => Drivers\Demo::class,
    ];

    public static function meta(string $key): array
    {
        $cls = self::DRIVERS[$key] ?? throw new RegistrarException("Neznan registrar: $key");
        return $cls::meta() + ['key' => $key];
    }

    public static function all(): array
    {
        $out = [];
        foreach (self::DRIVERS as $k => $cls) $out[$k] = $cls::meta() + ['key' => $k];
        return $out;
    }

    /** Ustvari gonilnik iz vrstice tabele `registrars`. */
    public static function fromRow(array $row): AbstractRegistrar
    {
        $cls = self::DRIVERS[$row['driver']] ?? throw new RegistrarException('Neznan registrar: ' . $row['driver']);
        $creds = $row['credentials'] ? json_decode(Crypto::decrypt($row['credentials']), true) : [];
        return new $cls(is_array($creds) ? $creds : [], (bool)$row['sandbox']);
    }

    public static function byId(int $id): AbstractRegistrar
    {
        $row = DB::one('SELECT * FROM registrars WHERE id = ?', [$id]) ?? throw new RegistrarException('Registrar ne obstaja');
        return self::fromRow($row);
    }
}
