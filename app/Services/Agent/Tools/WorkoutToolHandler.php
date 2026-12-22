<?php

namespace App\Services\Agent\Tools;

use App\Models\GymRecommendation;
use App\Models\User;

class WorkoutToolHandler
{
    public function __construct(
        private ActivityToolHandler $activityToolHandler,
        private ScheduleValidationHelper $scheduleValidation,
    ) {}

    /**
     * @param  array<string, mixed>  $arguments
     * @param  list<string>  $userStatements
     * @return array<string, mixed>
     */
    public function draftGymSchedule(
        User $user,
        array $arguments,
        array $userStatements = [],
        bool $isInitialPersonalization = false,
    ): array {
        return $this->activityToolHandler->draftSchedule(
            $user,
            $arguments,
            'gym',
            $userStatements,
            $isInitialPersonalization,
        );
    }

    public function missingSportDetailsQuestion(GymRecommendation $recommendation): ?string
    {
        return $this->scheduleValidation->missingSportDetailsQuestion($recommendation);
    }
}
