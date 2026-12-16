<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IndicatorNorm extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'indicator_id',
        'gender',
        'age_min',
        'age_max',
        'weight_class',
        'worst_value',
        'best_value',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'age_min' => 'integer',
            'age_max' => 'integer',
            'worst_value' => 'decimal:2',
            'best_value' => 'decimal:2',
        ];
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class);
    }
}
