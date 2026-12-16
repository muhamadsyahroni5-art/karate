<?php

namespace App\Models;

use App\Enums\AssessmentPhase;
use App\Enums\AssessmentStatus;
use Database\Factories\AssessmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Assessment extends Model
{
    /** @use HasFactory<AssessmentFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'athlete_id',
        'assessed_by',
        'period',
        'phase',
        'status',
        'overall_score',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period' => 'date',
            'phase' => AssessmentPhase::class,
            'status' => AssessmentStatus::class,
            'overall_score' => 'decimal:2',
        ];
    }

    public function athlete(): BelongsTo
    {
        return $this->belongsTo(Athlete::class)->withTrashed();
    }

    public function assessedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by')->withTrashed();
    }

    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }

    public function isFinal(): bool
    {
        return $this->status === AssessmentStatus::Final;
    }
}
