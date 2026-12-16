<?php

namespace App\Models;

use Database\Factories\TrainingSessionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class TrainingSession extends Model
{
    /** @use HasFactory<TrainingSessionFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'dojo_id',
        'coach_id',
        'session_date',
        'start_time',
        'session_type',
        'duration_min',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'duration_min' => 'integer',
        ];
    }

    public function endsAt(): ?Carbon
    {
        if ($this->start_time === null) {
            return null;
        }

        return $this->session_date->copy()
            ->setTimeFromTimeString($this->start_time)
            ->addMinutes($this->duration_min);
    }

    public function rpeAvailableAt(): ?Carbon
    {
        return $this->endsAt()?->copy()->addMinutes(30);
    }

    /**
     * Jendela pelaporan RPE oleh atlet: dibuka 30 menit setelah sesi selesai
     * dan ditutup 24 jam setelah sesi selesai. Untuk sesi lama yang belum
     * memiliki jam mulai, jendela memakai hari sesi sebagai perkiraan.
     *
     * @return array{opens_at: Carbon, closes_at: Carbon}
     */
    public function rpeWindow(): array
    {
        $end = $this->endsAt();

        if ($end === null) {
            $day = $this->session_date->copy();

            return [
                'opens_at' => $day->copy()->startOfDay(),
                'closes_at' => $day->copy()->endOfDay()->addDay(),
            ];
        }

        return [
            'opens_at' => $end->copy()->addMinutes(30),
            'closes_at' => $end->copy()->addHours(24),
        ];
    }

    public function isRpeWindowOpen(?Carbon $at = null): bool
    {
        $at ??= now();
        $window = $this->rpeWindow();

        return $at->betweenIncluded($window['opens_at'], $window['closes_at']);
    }

    public function startTimeLabel(): ?string
    {
        if ($this->start_time === null) {
            return null;
        }

        return Carbon::parse($this->start_time)->format('H:i');
    }

    public function dojo(): BelongsTo
    {
        return $this->belongsTo(Dojo::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id')->withTrashed();
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }

    public function coachNotes(): HasMany
    {
        return $this->hasMany(CoachNote::class);
    }
}
