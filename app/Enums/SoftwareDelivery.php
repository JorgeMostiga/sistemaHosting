<?php

namespace App\Enums;

enum SoftwareDelivery: string
{
    case Download = 'download';
    case Installation = 'installation';
    case Saas = 'saas';

    public function label(): string
    {
        return match ($this) {
            self::Download => 'Descarga del instalador',
            self::Installation => 'Instalación incluida en tu hosting',
            self::Saas => 'Cuenta SaaS (listo para usar)',
        };
    }
}
