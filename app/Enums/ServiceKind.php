<?php

namespace App\Enums;

/** Tipo de servicio contratado (instancia en el área de cliente). */
enum ServiceKind: string
{
    case Hosting = 'hosting';
    case Vps = 'vps';
    case Dedicated = 'dedicated';
    case Domain = 'domain';
    case System = 'system';
    case WebDev = 'web_dev';

    public function label(): string
    {
        return match ($this) {
            self::Hosting => 'Hosting',
            self::Vps => 'VPS',
            self::Dedicated => 'Servidor dedicado',
            self::Domain => 'Dominio',
            self::System => 'Sistema',
            self::WebDev => 'Proyecto web',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Hosting => 'bi-hdd-stack',
            self::Vps => 'bi-cpu',
            self::Dedicated => 'bi-hdd-rack',
            self::Domain => 'bi-globe2',
            self::System => 'bi-box-seam',
            self::WebDev => 'bi-code-slash',
        };
    }

    public static function fromProductType(ProductType $type): self
    {
        return match ($type) {
            ProductType::Hosting => self::Hosting,
            ProductType::Vps => self::Vps,
            ProductType::Dedicated => self::Dedicated,
            ProductType::Domains => self::Domain,
            ProductType::Systems => self::System,
            ProductType::WebDev => self::WebDev,
        };
    }

    /** @return array<int, string> */
    public static function infrastructure(): array
    {
        return [self::Hosting->value, self::Vps->value, self::Dedicated->value];
    }
}
