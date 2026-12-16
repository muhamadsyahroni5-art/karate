<?php

namespace App\Models;

use App\Enums\DisciplineScope;
use App\Enums\IndicatorDirection;
use App\Enums\InputType;
use Database\Factories\IndicatorFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Indicator extends Model
{
    /** @use HasFactory<IndicatorFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'code',
        'name',
        'unit',
        'guidance',
        'direction',
        'input_type',
        'discipline_scope',
        'default_weight',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direction' => IndicatorDirection::class,
            'input_type' => InputType::class,
            'discipline_scope' => DisciplineScope::class,
            'default_weight' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(IndicatorCategory::class, 'category_id');
    }

    public function norms(): HasMany
    {
        return $this->hasMany(IndicatorNorm::class);
    }

    public function radarProfileIndicators(): HasMany
    {
        return $this->hasMany(RadarProfileIndicator::class);
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(AthleteTarget::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isUsed(): bool
    {
        return $this->scores()->exists() || $this->targets()->exists() || $this->radarProfileIndicators()->exists();
    }
}
