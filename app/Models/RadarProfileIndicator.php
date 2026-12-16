<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RadarProfileIndicator extends Model
{
    public $timestamps = false;

    protected $fillable = ['radar_profile_id', 'indicator_id', 'axis_label', 'axis_order'];

    public function profile(): BelongsTo
    {
        return $this->belongsTo(RadarProfile::class, 'radar_profile_id');
    }

    public function indicator(): BelongsTo
    {
        return $this->belongsTo(Indicator::class);
    }
}
