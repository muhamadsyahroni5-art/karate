<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\RpeSource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionAttendance extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'training_session_id',
        'athlete_id',
        'status',
        'rpe',
        'rpe_reported_at',
        'rpe_source',
        'srpe_load',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AttendanceStatus::class,
            'rpe' => 'integer',
            'rpe_reported_at' => 'datetime',
            'rpe_source' => RpeSource::class,
            'srpe_load' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SessionAttendance $attendance): void {
            if ($attendance->status !== AttendanceStatus::Present) {
                $attendance->rpe = null;
                $attendance->rpe_reported_at = null;
                $attendance->rpe_source = null;
                $attendance->srpe_load = null;

                return;
            }

            if ($attendance->rpe === null) {
                $attendance->rpe_reported_at = null;
                $attendance->rpe_source = null;
                $attendance->srpe_load = null;

                return;
            }

            $attendance->rpe_source ??= RpeSource::Staff;

            if ($attendance->rpe_reported_at === null) {
                $attendance->rpe_reported_at = now();
            }

            $duration = TrainingSession::whereKey($attendance->training_session_id)->value('duration_min');
            $attendance->srpe_load = (int) $duration * (int) $attendance->rpe;
        });
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }
}
