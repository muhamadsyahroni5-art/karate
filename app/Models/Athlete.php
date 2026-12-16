<?php

namespace App\Models;

use App\Enums\AthleteStatus;
use App\Enums\Discipline;
use App\Enums\Gender;
use Carbon\CarbonInterface;
use Database\Factories\AthleteFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Athlete extends Model
{
    /** @use HasFactory<AthleteFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'dojo_id',
        'user_id',
        'coach_id',
        'full_name',
        'birth_date',
        'gender',
        'weight_kg',
        'belt_rank',
        'discipline',
        'status',
        'load_spike_threshold',
        'load_spike_min_load',
        'photo_path',
    ];

    /**
     * @var list<string>
     */
    protected $appends = ['age', 'photo_url'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'weight_kg' => 'decimal:2',
            'gender' => Gender::class,
            'discipline' => Discipline::class,
            'status' => AthleteStatus::class,
            'load_spike_threshold' => 'float',
            'load_spike_min_load' => 'integer',
        ];
    }

    public function dojo(): BelongsTo
    {
        return $this->belongsTo(Dojo::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function coach(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coach_id');
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(AthleteGuardian::class);
    }

    public function guardianUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'athlete_guardians', 'athlete_id', 'user_id')
            ->withPivot(['relationship', 'consent_given_at']);
    }

    public function isMinor(?CarbonInterface $date = null): bool
    {
        return $this->ageAt($date) < 18;
    }

    public function hasGuardianConsent(): bool
    {
        return $this->guardians()
            ->whereNotNull('consent_given_at')
            ->exists();
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(AthleteTarget::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(SessionAttendance::class);
    }

    public function wellnessLogs(): HasMany
    {
        return $this->hasMany(WellnessLog::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(AthleteEvent::class);
    }

    public function coachNotes(): HasMany
    {
        return $this->hasMany(CoachNote::class);
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(Alert::class);
    }

    public function reports(): HasMany
    {
        return $this->hasMany(MonthlyReport::class);
    }

    public function ageAt(?CarbonInterface $date = null): int
    {
        $date ??= now();

        return (int) $this->birth_date->diffInYears($date);
    }

    /**
     * @return Attribute<int, never>
     */
    protected function age(): Attribute
    {
        return Attribute::get(fn (): int => $this->ageAt());
    }

    /**
     * @return Attribute<?string, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null);
    }

    public function isGuardian(User $user): bool
    {
        return $this->guardianUsers()->whereKey($user->id)->exists();
    }

    public function latestFinalAssessment(?CarbonInterface $date = null): ?Assessment
    {
        $query = $this->assessments()->where('status', 'final');

        if ($date) {
            $query->where('period', '<=', $date->copy()->startOfMonth()->toDateString());
        }

        return $query->orderByDesc('period')->first();
    }
}
