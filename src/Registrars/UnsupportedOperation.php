<?php
declare(strict_types=1);
namespace App\Registrars;

final class UnsupportedOperation extends RegistrarException
{
    public static function for(string $registrar, string $op): self
    {
        return new self("Registrar $registrar ne podpira operacije: $op");
    }
}
