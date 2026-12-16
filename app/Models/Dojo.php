<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dojo extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'city'];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function athletes(): HasMany
    {
        return $this->hasMany(Athlete::class);
    }

    public function trainingSessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class);
    }

    public function radarProfiles(): HasMany
    {
        return $this->hasMany(RadarProfile::class);
    }
}
