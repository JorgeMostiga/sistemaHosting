<?php

namespace App\Enums;

enum TldCategory: string
{
    case Gtld = 'gtld';
    case Cctld = 'cctld';
    case NewGtld = 'new_gtld';

    public function label(): string
    {
        return match ($this) {
            self::Gtld => 'Genéricos (.com, .net, .org)',
            self::Cctld => 'Territoriales (.pe, .com.pe)',
            self::NewGtld => 'Nuevas extensiones (.io, .dev, .store)',
        };
    }
}
