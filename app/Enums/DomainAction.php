<?php

namespace App\Enums;

enum DomainAction: string
{
    case Register = 'register';
    case Transfer = 'transfer';
    case Renew = 'renew';

    public function label(): string
    {
        return match ($this) {
            self::Register => 'Registro',
            self::Transfer => 'Transferencia',
            self::Renew => 'Renovación',
        };
    }
}
