<?php

namespace App\Models;

use Database\Factories\WorkTaskFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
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
        'deadline_date',
        'deadline_time',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'estimated_hours' => 'decimal:1',
            'economic_value' => 'integer',
            'deadline_date' => 'date',
        ];
    }

    #[Scope]
    protected function orderByDeadline(Builder $query): void
    {
        $query->orderByRaw('CASE WHEN deadline_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline_date')
            ->orderByRaw('CASE WHEN deadline_time IS NULL THEN 1 ELSE 0 END')
            ->orderBy('deadline_time');
    }

    public function deadlineLabel(): ?string
    {
        $date = $this->deadline_date;
        $time = $this->deadline_time === null ? null : substr($this->deadline_time, 0, 5);

        if ($date === null && $time === null) {
            return null;
        }

        $label = $date === null
            ? 'Tanggal belum ditentukan'
            : ($date->isToday() ? 'Hari Ini' : $date->copy()->locale('id')->isoFormat('dddd, D MMM'));

        return $time === null ? $label : $label.' · '.$time;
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
