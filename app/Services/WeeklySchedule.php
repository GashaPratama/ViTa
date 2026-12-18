<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class WeeklySchedule
{
    public static function nextOccurrence(string $dayOfWeek, ?string $startTime, ?CarbonInterface $reference = null): CarbonImmutable
    {
        $days = [
            'Monday' => 0, 'Tuesday' => 1, 'Wednesday' => 2, 'Thursday' => 3,
            'Friday' => 4, 'Saturday' => 5, 'Sunday' => 6,
        ];

        if (! array_key_exists($dayOfWeek, $days)) {
            throw new InvalidArgumentException('Hari jadwal tidak dikenal: '.$dayOfWeek);
        }

        $now = $reference === null
            ? CarbonImmutable::now(config('app.timezone'))
            : CarbonImmutable::instance($reference)->setTimezone(config('app.timezone'));
        $resolvedTime = $startTime !== null && trim($startTime) !== '' ? $startTime : '23:59';
        $start = $now->startOfWeek(CarbonInterface::MONDAY)->addDays($days[$dayOfWeek])->setTimeFromTimeString($resolvedTime);

        return $start->greaterThan($now) ? $start : $start->addWeek();
    }
}
