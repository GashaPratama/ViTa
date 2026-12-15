<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthProfile extends Model
{
    protected $attributes = [
        'profile_version' => 0,
        'personalized_profile_version' => 0,
    ];

    protected $fillable = [
        'user_id',
        'age',
        'weight_kg',
        'height_cm',
        'wake_time',
        'sleep_time',
        'screen_start',
        'screen_end',
        'breakfast_time',
        'lunch_time',
        'dinner_time',
        'daily_food_budget',
        'fitness_goal',
    ];

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'weight_kg' => 'decimal:2',
            'height_cm' => 'decimal:2',
            'daily_food_budget' => 'integer',
            'profile_version' => 'integer',
            'personalized_profile_version' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
