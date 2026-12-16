<?php

namespace App\Enums;

enum InputType: string
{
    case Measured = 'measured';
    case CoachRating = 'coach_rating';
    case Questionnaire = 'questionnaire';
    case Computed = 'computed';

    public function label(): string
    {
        return match ($this) {
            self::Measured => 'Terukur',
            self::CoachRating => 'Penilaian pelatih',
            self::Questionnaire => 'Kuesioner',
            self::Computed => 'Dihitung otomatis',
        };
    }
}
