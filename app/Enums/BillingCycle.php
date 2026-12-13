<?php

namespace App\Enums;

enum BillingCycle: string
{
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Semiannual = 'semiannual';
    case Annual = 'annual';
    case Biennial = 'biennial';
    case Triennial = 'triennial';
    case OneTime = 'one_time';

    public function label(): string
    {
        return match ($this) {
            self::Monthly => 'Mensual',
            self::Quarterly => 'Trimestral',
            self::Semiannual => 'Semestral',
            self::Annual => 'Anual',
            self::Biennial => 'Bienal (2 años)',
            self::Triennial => 'Trienal (3 años)',
            self::OneTime => 'Pago único',
        };
    }

    /** Meses que cubre el ciclo; null si es pago único. */
    public function months(): ?int
    {
        return match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Semiannual => 6,
            self::Annual => 12,
            self::Biennial => 24,
            self::Triennial => 36,
            self::OneTime => null,
        };
    }

    public function isRecurring(): bool
    {
        return $this !== self::OneTime;
    }

    /** Sufijo corto para precios en tarjetas: "/mes", "/año", "" (pago único). */
    public function suffix(): string
    {
        return match ($this) {
            self::Monthly => '/mes',
            self::Quarterly => '/trimestre',
            self::Semiannual => '/semestre',
            self::Annual => '/año',
            self::Biennial => '/2 años',
            self::Triennial => '/3 años',
            self::OneTime => '',
        };
    }
}
