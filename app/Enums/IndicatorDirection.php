<?php

namespace App\Enums;

enum IndicatorDirection: string
{
    case HigherIsBetter = 'higher_is_better';
    case LowerIsBetter = 'lower_is_better';

    public function label(): string
    {
        return match ($this) {
            self::HigherIsBetter => 'Semakin besar semakin baik',
            self::LowerIsBetter => 'Semakin kecil semakin baik',
        };
    }
}
