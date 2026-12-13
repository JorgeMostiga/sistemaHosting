<?php

namespace App\Enums;

enum ProductType: string
{
    case Hosting = 'hosting';
    case Domains = 'domains';
    case Vps = 'vps';
    case Dedicated = 'dedicated';
    case WebDev = 'web_dev';
    case Systems = 'systems';

    public function label(): string
    {
        return match ($this) {
            self::Hosting => 'Hosting',
            self::Domains => 'Dominios',
            self::Vps => 'VPS',
            self::Dedicated => 'Servidores Dedicados',
            self::WebDev => 'Desarrollo Web',
            self::Systems => 'Sistemas Listos',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Hosting => 'bi-hdd-stack',
            self::Domains => 'bi-globe2',
            self::Vps => 'bi-cpu',
            self::Dedicated => 'bi-hdd-rack',
            self::WebDev => 'bi-code-slash',
            self::Systems => 'bi-box-seam',
        };
    }
}
