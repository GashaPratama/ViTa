<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchedulePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_page_counts_only_linked_approved_work_in_protected_income(): void
    {
        $user = User::factory()->create();
        $linked = WorkTask::factory()->for($user)->create(['title' => 'Tugas terkait', 'estimated_hours' => 3, 'economic_value' => 450000, 'status' => 'pending']);
        WorkTask::factory()->for($user)->create(['title' => 'Belum terjadwal', 'estimated_hours' => 2, 'economic_value' => 300000, 'status' => 'pending']);
        $recommendation = $user->gymRecommendations()->create([
            'work_task_id' => $linked->id, 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 60, 'workout_type' => 'Fokus terkait', 'activity_category' => 'deep_work',
            'ai_reasoning' => 'Prioritas tinggi.', 'status' => 'pending',
        ]);
        $this->actingAs($user)->get(route('schedules.work'))
            ->assertOk()->assertViewHas('protectedIncome', 0)->assertDontSee('Fokus terkait');

        $this->post(route('gym-approvals.approve', $recommendation))->assertRedirect();
        $this->get(route('schedules.work'))
            ->assertOk()
            ->assertViewHas('totalProjectValue', 750000)
            ->assertViewHas('protectedIncome', 450000)
            ->assertViewHas('productivityRate', 150000)
            ->assertSee('Fokus terkait')
            ->assertSee('Estimasi nilai blok: Rp150.000');
    }

    public function test_sport_completion_is_user_scoped_and_resets_the_following_week(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $schedule = $owner->activeSchedules()->create([
            'title' => 'Olahraga mingguan', 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        $otherCategory = $owner->activeSchedules()->create([
            'title' => 'Istirahat', 'day_of_week' => 'Tuesday', 'start_time' => '10:00',
            'duration_minutes' => 15, 'category' => 'eye_break',
        ]);

        $this->actingAs($other)->patch(route('schedules.complete', $schedule))->assertNotFound();
        $this->actingAs($owner)->patch(route('schedules.complete', $otherCategory))->assertNotFound();
        $this->patch(route('schedules.complete', $schedule))->assertRedirect();
        $this->get(route('schedules.sport'))->assertOk()->assertSee('Selesai minggu ini')->assertDontSee('Istirahat');

        $this->travelTo('2026-12-21 10:00:00');
        $this->get(route('schedules.sport'))->assertOk()->assertSee('Tandai selesai')->assertDontSee('Selesai minggu ini');
    }

    public function test_work_completion_is_user_scoped_weekly_and_does_not_complete_the_task(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $task = WorkTask::factory()->for($owner)->create(['status' => 'pending']);
        $recommendation = $owner->gymRecommendations()->create([
            'work_task_id' => $task->id, 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 60, 'workout_type' => 'Fokus mingguan', 'activity_category' => 'deep_work',
            'ai_reasoning' => 'Fokus sebelum tenggat.', 'status' => 'approved',
        ]);
        $schedule = $owner->activeSchedules()->create([
            'gym_recommendation_id' => $recommendation->id, 'title' => 'Fokus mingguan',
            'day_of_week' => 'Tuesday', 'start_time' => '09:00', 'duration_minutes' => 60, 'category' => 'deep_work',
        ]);

        $this->actingAs($other)->patch(route('schedules.complete', $schedule))->assertNotFound();
        $this->actingAs($owner)->patch(route('schedules.complete', $schedule))->assertRedirect();
        $this->assertSame('pending', $task->fresh()->status);
        $this->assertDatabaseHas('active_schedules', ['id' => $schedule->id, 'is_completed' => true, 'completed_at' => now()]);
        $this->get(route('schedules.work'))->assertOk()->assertSee('Selesai minggu ini');

        $this->travelTo('2026-12-21 10:00:00');
        $this->get(route('schedules.work'))->assertOk()->assertSee('Tandai selesai')->assertDontSee('Selesai minggu ini');
    }

    public function test_work_block_without_a_linked_task_does_not_invent_a_value(): void
    {
        $owner = User::factory()->create();
        $owner->activeSchedules()->create([
            'title' => 'Blok lama', 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 60, 'category' => 'deep_work',
        ]);

        $this->actingAs($owner)->get(route('schedules.work'))
            ->assertOk()->assertSee('Blok lama')->assertSee('Nilai blok belum tersedia');
    }

    public function test_work_block_estimate_does_not_exceed_the_linked_task_value(): void
    {
        $owner = User::factory()->create();
        $task = WorkTask::factory()->for($owner)->create(['estimated_hours' => 1, 'economic_value' => 200000]);
        $recommendation = $owner->gymRecommendations()->create([
            'work_task_id' => $task->id, 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 180, 'workout_type' => 'Blok panjang', 'activity_category' => 'deep_work',
            'ai_reasoning' => 'Perlu waktu tambahan.', 'status' => 'approved',
        ]);
        $owner->activeSchedules()->create([
            'gym_recommendation_id' => $recommendation->id, 'title' => 'Blok panjang',
            'day_of_week' => 'Tuesday', 'start_time' => '09:00', 'duration_minutes' => 180, 'category' => 'deep_work',
        ]);

        $this->actingAs($owner)->get(route('schedules.work'))
            ->assertOk()->assertSee('Estimasi nilai blok: Rp200.000');
    }

    public function test_approval_filters_and_sport_calendar_remain_user_scoped(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        foreach (['deep_work' => 'Draf kerja', 'gym' => 'Draf olahraga'] as $category => $title) {
            $owner->gymRecommendations()->create([
                'day_of_week' => 'Tuesday', 'start_time' => '09:00', 'duration_minutes' => 30,
                'workout_type' => $title, 'activity_category' => $category, 'ai_reasoning' => 'Alasan', 'status' => 'pending',
            ]);
        }
        $other->gymRecommendations()->create([
            'day_of_week' => 'Tuesday', 'start_time' => '10:00', 'duration_minutes' => 30,
            'workout_type' => 'Draf orang lain', 'activity_category' => 'gym', 'ai_reasoning' => 'Alasan', 'status' => 'pending',
        ]);
        foreach (['gym' => 'Olahraga milik saya', 'deep_work' => 'Kerja milik saya'] as $category => $title) {
            $owner->activeSchedules()->create([
                'title' => $title, 'day_of_week' => 'Monday', 'start_time' => '09:00',
                'duration_minutes' => 30, 'category' => $category,
            ]);
        }

        $this->actingAs($owner)->get(route('approvals.index', ['category' => 'deep_work']))
            ->assertOk()->assertSee('Draf kerja')->assertDontSee('Draf olahraga')->assertDontSee('Draf orang lain');
        $this->get(route('approvals.index', ['category' => 'gym']))
            ->assertOk()->assertSee('Draf olahraga')->assertDontSee('Draf kerja');
        $this->get(route('schedules.sport.calendar'))
            ->assertOk()->assertSee('Olahraga milik saya')->assertDontSee('Kerja milik saya');
    }

    public function test_schedule_pages_and_completion_require_authentication(): void
    {
        $user = User::factory()->create();
        $schedule = $user->activeSchedules()->create([
            'title' => 'Olahraga', 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        $this->get(route('schedules.work'))->assertRedirect(route('login'));
        $this->get(route('schedules.sport'))->assertRedirect(route('login'));
        $this->get(route('approvals.index'))->assertRedirect(route('login'));
        $this->patch(route('schedules.complete', $schedule))->assertRedirect(route('login'));
    }
}
