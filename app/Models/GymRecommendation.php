<?php

namespace App\Models;

use App\Services\WeeklySchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GymRecommendation extends Model
{
    protected $fillable = [
        'user_id',
        'work_task_id',
        'projected_economic_value',
        'is_revision',
        'replaces_active_schedule_id',
        'day_of_week',
        'start_time',
        'duration_minutes',
        'workout_type',
        'focus_area',
        'location',
        'activity_category',
        'ai_reasoning',
        'status',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'projected_economic_value' => 'integer',
            'reviewed_at' => 'datetime',
            'is_revision' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activeSchedule(): HasOne
    {
        return $this->hasOne(ActiveSchedule::class);
    }

    public function replacedSchedule(): BelongsTo
    {
        return $this->belongsTo(ActiveSchedule::class, 'replaces_active_schedule_id');
    }

    public function workTask(): BelongsTo
    {
        return $this->belongsTo(WorkTask::class);
    }

    public function nextOccurrence(): CarbonImmutable
    {
        return WeeklySchedule::nextOccurrence($this->day_of_week, $this->start_time);
    }

    public function formattedTimeRange(): ?string
    {
        if ($this->start_time === null || trim($this->start_time) === '') {
            return null;
        }

        $startFormatted = substr($this->start_time, 0, 5);
        if ($this->duration_minutes !== null && $this->duration_minutes > 0) {
            $start = CarbonImmutable::createFromFormat('H:i', $startFormatted, config('app.timezone'));

            return $startFormatted.' - '.$start->addMinutes($this->duration_minutes)->format('H:i');
        }

        return $startFormatted;
    }
}
