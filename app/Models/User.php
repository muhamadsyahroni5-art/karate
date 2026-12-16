<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'dojo_id',
        'name',
        'email',
        'password',
        'phone',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function dojo(): BelongsTo
    {
        return $this->belongsTo(Dojo::class);
    }

    public function athlete(): HasOne
    {
        return $this->hasOne(Athlete::class, 'user_id');
    }

    public function coachedAthletes(): HasMany
    {
        return $this->hasMany(Athlete::class, 'coach_id');
    }

    public function guardianships(): HasMany
    {
        return $this->hasMany(AthleteGuardian::class, 'user_id');
    }

    public function children(): BelongsToMany
    {
        return $this->belongsToMany(Athlete::class, 'athlete_guardians', 'user_id', 'athlete_id')
            ->withPivot('relationship');
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class, 'assessed_by');
    }

    public function coachNotes(): HasMany
    {
        return $this->hasMany(CoachNote::class, 'author_id');
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function primaryRole(): ?UserRole
    {
        $name = $this->roles->first()?->name;

        return $name ? UserRole::tryFrom($name) : null;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin->value);
    }

    public function isCoach(): bool
    {
        return $this->hasRole(UserRole::Coach->value);
    }

    public function isAthlete(): bool
    {
        return $this->hasRole(UserRole::Athlete->value);
    }

    public function isParent(): bool
    {
        return $this->hasRole(UserRole::Parent->value);
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isCoach();
    }
}
