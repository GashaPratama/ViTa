<?php

namespace App\Services;

use App\Models\GymRecommendation;
use App\Models\User;
use Illuminate\Support\Collection;

class ApprovalRecommendationGrouper
{
    /**
     * @param  Collection<int, GymRecommendation>  $recommendations
     * @return Collection<int, array{recommendation: GymRecommendation, items: Collection<int, GymRecommendation>, is_routine: bool, item_ids: list<int>, day_summary: string, days_count: int}>
     */
    public function groups(Collection $recommendations): Collection
    {
        $dayOrder = array_flip(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']);
        $dayLabels = [
            'Monday' => 'Senin',
            'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday' => 'Kamis',
            'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
            'Sunday' => 'Minggu',
        ];

        return $recommendations
            ->groupBy(fn (GymRecommendation $item): string => json_encode([
                $item->workout_type,
                $item->start_time !== null ? substr($item->start_time, 0, 5) : null,
                $item->duration_minutes,
                $item->activity_category,
            ], JSON_THROW_ON_ERROR))
            ->flatMap(function (Collection $items) use ($dayOrder, $dayLabels): Collection {
                $items = $items
                    ->sortBy(fn (GymRecommendation $item): int => $dayOrder[$item->day_of_week] ?? 99)
                    ->values();
                $days = $items->pluck('day_of_week')->unique()->values();

                if ($days->count() <= 1 || $days->count() !== $items->count()) {
                    return $items->map(fn (GymRecommendation $item): array => [
                        'recommendation' => $item,
                        'items' => collect([$item]),
                        'is_routine' => false,
                        'item_ids' => [$item->id],
                        'day_summary' => $dayLabels[$item->day_of_week] ?? $item->day_of_week,
                        'days_count' => 1,
                    ]);
                }

                $first = $items->first();
                $daySummary = match (true) {
                    $days->count() === 7 => 'Setiap Hari (Senin – Minggu)',
                    $days->all() === ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] => 'Hari Kerja (Senin – Jumat)',
                    default => $days->map(fn (string $day): string => $dayLabels[$day] ?? $day)->implode(', '),
                };

                return collect([[
                    'recommendation' => $first,
                    'items' => $items,
                    'is_routine' => true,
                    'item_ids' => $items->pluck('id')->all(),
                    'day_summary' => $daySummary,
                    'days_count' => $days->count(),
                ]]);
            })
            ->sortBy(fn (array $group): string => sprintf(
                '%02d|%s|%010d',
                $dayOrder[$group['recommendation']->day_of_week] ?? 99,
                $group['recommendation']->start_time ?? '99:99',
                $group['recommendation']->id,
            ))
            ->values();
    }

    public function pendingCount(User $user): int
    {
        $recommendations = $user->gymRecommendations()
            ->where('status', 'pending')
            ->get([
                'id',
                'workout_type',
                'start_time',
                'duration_minutes',
                'activity_category',
                'day_of_week',
            ]);

        return $this->groups($recommendations)->count();
    }
}
