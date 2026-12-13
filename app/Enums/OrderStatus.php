<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Provisioning = 'provisioning';
    case Active = 'active';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de pago',
            self::Paid => 'Pagada',
            self::Provisioning => 'En aprovisionamiento',
            self::Active => 'Activa',
            self::Cancelled => 'Cancelada',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'text-bg-secondary',
            self::Paid => 'text-bg-info',
            self::Provisioning => 'text-bg-warning',
            self::Active => 'text-bg-success',
            self::Cancelled => 'text-bg-danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Paid => 'bi-cash-coin',
            self::Provisioning => 'bi-gear-wide-connected',
            self::Active => 'bi-check-circle',
            self::Cancelled => 'bi-x-circle',
        };
    }

    /** Paso (1-4) dentro del flujo pending → paid → provisioning → active. */
    public function step(): int
    {
        return match ($this) {
            self::Pending => 1,
            self::Paid => 2,
            self::Provisioning => 3,
            self::Active => 4,
            self::Cancelled => 0,
        };
    }
}
