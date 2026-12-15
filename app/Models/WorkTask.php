<?php

namespace App\Models;

use Database\Factories\WorkTaskFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkTask extends Model
{
    /** @use HasFactory<WorkTaskFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'estimated_hours',
        'economic_value',
        'priority',
        'deadline_time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'estimated_hours' => 'decimal:1',
            'economic_value' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(GymRecommendation::class);
    }
}
