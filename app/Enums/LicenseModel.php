<?php

namespace App\Enums;

enum LicenseModel: string
{
    case OneTime = 'one_time';
    case Subscription = 'subscription';

    public function label(): string
    {
        return match ($this) {
            self::OneTime => 'Pago único',
            self::Subscription => 'Suscripción',
        };
    }
}
