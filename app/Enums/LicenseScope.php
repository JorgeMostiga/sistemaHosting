<?php

namespace App\Enums;

enum LicenseScope: string
{
    case SingleSite = 'single_site';
    case MultiSite = 'multi_site';
    case SourceCode = 'source_code';

    public function label(): string
    {
        return match ($this) {
            self::SingleSite => 'Licencia para 1 sitio',
            self::MultiSite => 'Licencia multisitio',
            self::SourceCode => 'Licencia con código fuente',
        };
    }
}
