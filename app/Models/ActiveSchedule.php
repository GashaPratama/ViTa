<?php

namespace App\Models;

use App\Services\WeeklySchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ActiveSchedule extends Model
{
    protected $fillable = [
        'user_id',
        'gym_recommendation_id',
        'title',
        'focus_area',
        'location',
        'day_of_week',
        'start_time',
        'duration_minutes',
        'category',
        'is_completed',
        'completed_at',
        'missed_at',
        'scheduled_at',
        'wa_notified_at',
        'health_note',
    ];

    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
            'missed_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'wa_notified_at' => 'datetime',
            'health_note' => 'encrypted',
        ];
    }

    #[Scope]
    protected function unfinished(Builder $query): void
    {
        $query->whereNull('missed_at')
            ->where(function (Builder $query): void {
                $query->whereNotIn('category', ['gym', 'deep_work', 'leisure'])
                    ->orWhere(function (Builder $query): void {
                        $query->where('is_completed', false)->whereNull('completed_at');
                    });
            });
    }

    #[Scope]
    protected function finished(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('is_completed', true)->orWhereNotNull('completed_at');
        });
    }

    #[Scope]
    protected function archived(Builder $query): void
    {
        $query->where(function (Builder $query): void {
            $query->where('is_completed', true)->orWhereNotNull('completed_at')->orWhereNotNull('missed_at');
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gymRecommendation(): BelongsTo
    {
        return $this->belongsTo(GymRecommendation::class);
    }

    public function completedThisWeek(): bool
    {
        return $this->completed_at !== null
            && $this->completed_at->betweenIncluded(now()->startOfWeek(), now()->endOfWeek());
    }

    public function isMissedToday(): bool
    {
        if ($this->start_time === null) {
            return false;
        }

        $now = now(config('app.timezone'));

        $occurrence = $this->plannedOccurrence();

        return $occurrence->isSameDay($now) && $occurrence->lessThan($now);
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

    public function plannedOccurrence(): CarbonImmutable
    {
        if ($this->scheduled_at !== null) {
            return CarbonImmutable::instance($this->scheduled_at);
        }

        $baseTimestamp = $this->updated_at ?? $this->created_at ?? now(config('app.timezone'));
        $reference = CarbonImmutable::instance($baseTimestamp)
            ->setTimezone(config('app.timezone'))
            ->startOfDay()
            ->subSecond();

        return WeeklySchedule::nextOccurrence($this->day_of_week, $this->start_time, $reference);
    }

    public function currentOccurrence(?CarbonInterface $reference = null): CarbonImmutable
    {
        if ($this->scheduled_at !== null) {
            return CarbonImmutable::instance($this->scheduled_at);
        }

        $now = $reference === null
            ? CarbonImmutable::now(config('app.timezone'))
            : CarbonImmutable::instance($reference)->setTimezone(config('app.timezone'));

        return WeeklySchedule::nextOccurrence(
            $this->day_of_week,
            $this->start_time,
            $now->startOfWeek(CarbonInterface::MONDAY)->subSecond(),
        );
    }

    public function nextOccurrence(?CarbonInterface $reference = null): CarbonImmutable
    {
        return $this->currentOccurrence($reference)->addWeek();
    }

    public function estimatedWorkValue(): ?int
    {
        $recommendation = $this->gymRecommendation;
        $task = $recommendation?->workTask;

        if ($this->category !== 'deep_work' || $this->duration_minutes === null || $recommendation?->user_id !== $this->user_id
            || $task === null || $task->user_id !== $this->user_id || (float) $task->estimated_hours <= 0) {
            return null;
        }

        $taskMinutes = (float) $task->estimated_hours * 60;

        return (int) round($task->economic_value * min($this->duration_minutes / $taskMinutes, 1));
    }
}
