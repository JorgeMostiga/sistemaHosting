<?php

namespace App\Support;

/**
 * Helpers de formato para las vistas (expuestos también vía @money en Blade).
 */
class Format
{
    /** S/ 1,234.50 — moneda de config/catalog.php. */
    public static function money(float|int|string|null $amount): string
    {
        return config('catalog.currency_symbol', 'S/').' '.number_format((float) ($amount ?? 0), 2, '.', ',');
    }

    /** Recursos del catálogo: null = ilimitado. */
    public static function limit(int|float|string|null $value, string $suffix = ''): string
    {
        if ($value === null) {
            return 'Ilimitado';
        }

        $number = rtrim(rtrim(number_format((float) $value, 1, '.', ','), '0'), '.');

        return $number.($suffix !== '' ? ' '.$suffix : '');
    }

    public static function yesNo(bool $value): string
    {
        return $value ? 'Sí' : 'No';
    }
}
