<?php

namespace App\Models;

use App\Enums\Discipline;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RadarProfile extends Model
{
    use HasFactory;

    protected $fillable = ['dojo_id', 'name', 'discipline', 'is_default'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discipline' => Discipline::class,
            'is_default' => 'boolean',
        ];
    }

    public function dojo(): BelongsTo
    {
        return $this->belongsTo(Dojo::class);
    }

    public function axes(): HasMany
    {
        return $this->hasMany(RadarProfileIndicator::class)->orderBy('axis_order');
    }

    public function indicators(): BelongsToMany
    {
        return $this->belongsToMany(Indicator::class, 'radar_profile_indicators')
            ->withPivot(['axis_label', 'axis_order'])
            ->orderBy('radar_profile_indicators.axis_order');
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }
}
