<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkBalanceMetricsHitlTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_draft_work_task_is_not_counted_as_active_until_approved(): void
    {
        $this->travelTo('2026-12-15 08:00:00'); // Tuesday
        $user = User::factory()->create(['email_verified_at' => now()]);

        $task = WorkTask::factory()->for($user)->create([
            'title' => 'Integrasi Fitur VITA',
            'estimated_hours' => 4.0,
            'status' => 'pending',
        ]);

        $recommendation = $user->gymRecommendations()->create([
            'work_task_id' => $task->id,
            'day_of_week' => 'Tuesday',
            'start_time' => '10:00',
            'duration_minutes' => 240,
            'workout_type' => 'Integrasi Fitur VITA',
            'activity_category' => 'deep_work',
            'ai_reasoning' => 'Slot fokus 4 jam.',
            'status' => 'pending',
        ]);

        // Before approval: pending draft must NOT be counted as active work hours
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activeWorkHours', 0.0)
            ->assertSee('0,0 jam', false)
            ->assertSee('tugas aktif terjadwal')
            ->assertSee('Belum ada tugas aktif.');

        // Approve draft via Pusat Persetujuan (Human-in-the-Loop)
        $this->actingAs($user)
            ->post(route('gym-approvals.approve', $recommendation))
            ->assertRedirect();

        // After approval: task is scheduled and counted as 4,0 jam tugas aktif terjadwal
        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('activeWorkHours', 4.0)
            ->assertSee('4,0 jam', false)
            ->assertSee('Integrasi Fitur VITA');
    }
}
