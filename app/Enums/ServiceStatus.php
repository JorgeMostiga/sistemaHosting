<?php

namespace App\Enums;

enum ServiceStatus: string
{
    case Pending = 'pending';
    case Provisioning = 'provisioning';
    case Active = 'active';
    case Suspended = 'suspended';
    case Expired = 'expired';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Provisioning => 'En aprovisionamiento',
            self::Active => 'Activo',
            self::Suspended => 'Suspendido',
            self::Expired => 'Vencido',
            self::Cancelled => 'Cancelado',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'text-bg-secondary',
            self::Provisioning => 'text-bg-warning',
            self::Active => 'text-bg-success',
            self::Suspended => 'text-bg-danger',
            self::Expired => 'text-bg-dark',
            self::Cancelled => 'text-bg-secondary',
        };
    }

    /** Estados que ocupan el recurso (p. ej. un dominio ya contratado). */
    public static function occupying(): array
    {
        return [self::Provisioning->value, self::Active->value, self::Suspended->value];
    }
}
