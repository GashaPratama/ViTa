<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MealPlan extends Model
{
    protected $fillable = [
        'user_id',
        'plan_date',
        'meal_type',
        'menu_name',
        'calories',
        'estimated_cost',
        'nutrition_notes',
    ];

    protected function casts(): array
    {
        return [
            'plan_date' => 'date',
            'calories' => 'integer',
            'estimated_cost' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
