<?php

namespace App\Enums;

enum ReviewStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de revisión',
            self::Approved => 'Aprobada',
            self::Rejected => 'Rechazada',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::Pending => 'text-bg-secondary',
            self::Approved => 'text-bg-success',
            self::Rejected => 'text-bg-danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Approved => 'bi-check-circle',
            self::Rejected => 'bi-x-circle',
        };
    }
}
