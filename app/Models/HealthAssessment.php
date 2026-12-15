<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthAssessment extends Model
{
    protected $fillable = [
        'user_id',
        'bmi_value',
        'bmi_status',
        'sleep_hours',
        'screen_hours',
        'fatigue_score',
        'meal_pattern_status',
        'recommended_calories',
        'ai_summary',
    ];

    protected function casts(): array
    {
        return [
            'bmi_value' => 'decimal:2',
            'sleep_hours' => 'decimal:2',
            'screen_hours' => 'decimal:2',
            'fatigue_score' => 'integer',
            'recommended_calories' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
