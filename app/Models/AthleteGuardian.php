<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AthleteGuardian extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['athlete_id', 'user_id', 'relationship', 'consent_given_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'consent_given_at' => 'datetime',
        ];
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
