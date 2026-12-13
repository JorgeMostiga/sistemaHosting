<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Failed = 'failed';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Confirmed => 'Confirmado',
            self::Failed => 'Fallido',
            self::Refunded => 'Reembolsado',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'text-bg-warning',
            self::Confirmed => 'text-bg-success',
            self::Failed => 'text-bg-danger',
            self::Refunded => 'text-bg-secondary',
        };
    }
}
