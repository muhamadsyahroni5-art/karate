<?php

namespace App\Enums;

enum EventType: string
{
    case Injury = 'injury';
    case Competition = 'competition';
    case BeltExam = 'belt_exam';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Injury => 'Cedera',
            self::Competition => 'Kejuaraan',
            self::BeltExam => 'Ujian sabuk',
            self::Other => 'Lainnya',
        };
    }
}
