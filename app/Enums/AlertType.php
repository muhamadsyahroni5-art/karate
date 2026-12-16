<?php

namespace App\Enums;

enum AlertType: string
{
    case LoadSpike = 'load_spike';
    case ScoreDecline = 'score_decline';
    case MissingAssessment = 'missing_assessment';

    public function label(): string
    {
        return match ($this) {
            self::LoadSpike => 'Lonjakan beban latihan',
            self::ScoreDecline => 'Penurunan skor',
            self::MissingAssessment => 'Penilaian belum diisi',
        };
    }
}
