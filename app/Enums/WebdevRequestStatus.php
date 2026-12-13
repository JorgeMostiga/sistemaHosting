<?php

namespace App\Enums;

enum WebdevRequestStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Quoted = 'quoted';
    case Won = 'won';
    case Lost = 'lost';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nueva',
            self::Contacted => 'Contactado',
            self::Quoted => 'Cotizada',
            self::Won => 'Ganada',
            self::Lost => 'Perdida',
        };
    }

    /** Clase Bootstrap para el badge en el panel (Fase 4). */
    public function badge(): string
    {
        return match ($this) {
            self::New => 'text-bg-primary',
            self::Contacted => 'text-bg-info',
            self::Quoted => 'text-bg-warning',
            self::Won => 'text-bg-success',
            self::Lost => 'text-bg-secondary',
        };
    }
}
