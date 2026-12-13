<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Transfer = 'transfer';
    case Yape = 'yape';
    case Plin = 'plin';

    public function label(): string
    {
        return match ($this) {
            self::Transfer => 'Transferencia bancaria',
            self::Yape => 'Yape',
            self::Plin => 'Plin',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Transfer => 'bi-bank',
            self::Yape => 'bi-phone',
            self::Plin => 'bi-phone-vibrate',
        };
    }

    /** @return array<int, string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
