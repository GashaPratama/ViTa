<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SchedulePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_work_page_uses_today_approved_focus_and_describes_active_recovery(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $user = User::factory()->create();
        $other = User::factory()->create();
        $user->activeSchedules()->createMany([
            ['title' => 'Fokus hari ini', 'day_of_week' => 'Tuesday', 'start_time' => '09:00', 'duration_minutes' => 150, 'category' => 'deep_work'],
            ['title' => 'Fokus lain hari', 'day_of_week' => 'Wednesday', 'start_time' => '09:00', 'duration_minutes' => 60, 'category' => 'deep_work'],
            ['title' => 'Fokus selesai', 'day_of_week' => 'Tuesday', 'start_time' => '12:00', 'duration_minutes' => 30, 'category' => 'deep_work', 'is_completed' => true],
            ['title' => 'Latihan aktif', 'day_of_week' => 'Friday', 'start_time' => '10:00', 'duration_minutes' => 30, 'category' => 'gym'],
        ]);
        $other->activeSchedules()->create([
            'title' => 'Agenda lain', 'day_of_week' => 'Tuesday', 'start_time' => '09:00', 'duration_minutes' => 180, 'category' => 'deep_work',
        ]);
        $other->activeSchedules()->create([
            'title' => 'Pemulihan orang lain', 'day_of_week' => 'Tuesday', 'start_time' => '12:00', 'duration_minutes' => 60, 'category' => 'gym',
        ]);

        $this->actingAs($user)->get(route('schedules.work'))->assertOk()
            ->assertViewHas('todayFocusMinutes', 150)
            ->assertViewHas('activeRecoveryCount', 1)
            ->assertSee('2,5 / 6,0 jam')
            ->assertSee('3 jam 30 menit')
            ->assertSee('1 sesi pemulihan aktif')
            ->assertSee('bukan penilaian kesehatan')
            ->assertDontSee('Batas aman');
    }

    public function test_adding_a_task_offers_opt_in_agent_analysis_without_sending_a_request(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('schedules.work'))->post(route('work-tasks.store'), [
            'title' => 'Tugas baru', 'estimated_hours' => 2.5, 'priority' => 'high', 'deadline_time' => '15:00',
        ])->assertRedirect(route('schedules.work'));
        $task = $user->workTasks()->firstOrFail();
        $this->assertSame('Tugas baru', $task->title);
        $this->assertSame($task->id, session('offer_workload_analysis'));
        $this->get(route('schedules.work'))->assertOk()
            ->assertSee('Minta VITA analisis beban dan pemulihan')
            ->assertSee('ID '.$task->id)
            ->assertSee('dikirim ke penyedia AI');
        Http::assertNothingSent();
    }

    public function test_work_page_shows_active_work_and_approved_focus_without_valuation(): void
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
            ->assertOk()->assertViewHas('weeklyFocusMinutes', 0)->assertDontSee('Fokus terkait')
            ->assertSee('Belum ada sesi pemulihan aktif')
            ->assertDontSee('Minta VITA analisis beban dan pemulihan');

        $this->post(route('gym-approvals.approve', $recommendation))->assertRedirect();
        $this->get(route('schedules.work'))
            ->assertOk()
            ->assertViewHas('activeWorkHours', 5.0)
            ->assertViewHas('weeklyFocusMinutes', 60)
            ->assertSee('Fokus terkait')
            ->assertSee('Data belum cukup')
            ->assertDontSee('name="economic_value"', false)
            ->assertDontSee('Rp150.000');
    }

    public function test_work_and_approval_metrics_use_only_owned_active_work_and_current_week_recovery(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $user = User::factory()->create();
        $other = User::factory()->create();
        WorkTask::factory()->for($user)->create(['estimated_hours' => 1.5, 'status' => 'pending']);
        WorkTask::factory()->for($user)->create(['estimated_hours' => 2, 'status' => 'scheduled']);
        WorkTask::factory()->for($user)->create(['estimated_hours' => 8, 'status' => 'completed']);
        WorkTask::factory()->for($other)->create(['estimated_hours' => 9, 'status' => 'pending']);
        $user->activeSchedules()->createMany([
            ['title' => 'Fokus', 'day_of_week' => 'Tuesday', 'start_time' => '09:00', 'duration_minutes' => 90, 'category' => 'deep_work'],
            ['title' => 'Olahraga selesai', 'day_of_week' => 'Tuesday', 'start_time' => '11:00', 'duration_minutes' => 30, 'category' => 'gym', 'is_completed' => true, 'completed_at' => now()],
            ['title' => 'Olahraga belum selesai', 'day_of_week' => 'Wednesday', 'start_time' => '11:00', 'duration_minutes' => 40, 'category' => 'gym'],
            ['title' => 'Olahraga minggu lalu', 'day_of_week' => 'Monday', 'start_time' => '11:00', 'duration_minutes' => 50, 'category' => 'gym', 'is_completed' => true, 'completed_at' => now()->subWeek()],
        ]);
        $other->activeSchedules()->create([
            'title' => 'Fokus orang lain', 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 180, 'category' => 'deep_work',
        ]);
        $user->gymRecommendations()->create([
            'day_of_week' => 'Tuesday', 'start_time' => '14:00', 'duration_minutes' => 60,
            'workout_type' => 'Draf fokus', 'activity_category' => 'deep_work',
            'ai_reasoning' => 'Waktu fokus.', 'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('schedules.work'))
            ->assertOk()
            ->assertViewHas('activeWorkHours', 3.5)
            ->assertViewHas('weeklyFocusMinutes', 90)
            ->assertViewHas('weeklyRecoveryMinutes', 30)
            ->assertSee('Data belum cukup')
            ->assertDontSee('Batas Aman');

        $this->get(route('approvals.index'))
            ->assertOk()
            ->assertViewHas('weeklyFocusMinutes', 90)
            ->assertViewHas('weeklyRecoveryMinutes', 30)
            ->assertSee('Beban fokus draf: 1,00 jam')
            ->assertSee('Data belum cukup');
    }

    public function test_sport_completion_is_permanent_user_scoped_and_preserves_optional_health_note(): void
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
        $this->patch(route('schedules.complete', $schedule), ['health_note' => 'Otot terasa pegal'])->assertRedirect();
        $this->assertSame('Otot terasa pegal', $schedule->fresh()->health_note);
        $this->assertNotSame('Otot terasa pegal', DB::table('active_schedules')->where('id', $schedule->id)->value('health_note'));
        $this->patch(route('schedules.complete', $schedule), ['health_note' => 'Tertimpa'])->assertSessionHasErrors('schedule');
        $this->assertSame('Otot terasa pegal', $schedule->fresh()->health_note);
        $this->get(route('schedules.sport'))->assertOk()->assertSee('Otot terasa pegal')->assertDontSee('Istirahat')
            ->assertViewHas('sportSchedules', fn ($schedules) => $schedules->isEmpty())
            ->assertViewHas('sportHistory', fn ($history) => $history->count() === 1);

        $this->travelTo('2026-12-21 10:00:00');
        $this->get(route('schedules.sport'))->assertOk()->assertSee('Otot terasa pegal')
            ->assertViewHas('sportSchedules', fn ($schedules) => $schedules->isEmpty());
    }

    public function test_work_completion_is_permanent_and_does_not_complete_the_task(): void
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
        $this->get(route('schedules.work'))->assertOk()
            ->assertViewHas('workSchedules', fn ($schedules) => $schedules->isEmpty())
            ->assertViewHas('weeklyFocusMinutes', 0)
            ->assertViewHas('workHistory', fn ($history) => $history->count() === 1);

        $this->travelTo('2026-12-21 10:00:00');
        $this->get(route('schedules.work'))->assertOk()->assertSee('Fokus mingguan')
            ->assertViewHas('workSchedules', fn ($schedules) => $schedules->isEmpty());
    }

    public function test_legacy_completed_schedules_are_history_and_not_in_calendar_or_dashboard(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $user = User::factory()->create();
        foreach ([
            ['title' => 'Selesai tanpa tanggal', 'is_completed' => true, 'completed_at' => null],
            ['title' => 'Selesai dengan tanggal', 'is_completed' => false, 'completed_at' => now()->subWeek()],
        ] as $values) {
            $user->activeSchedules()->create($values + [
                'day_of_week' => 'Tuesday', 'start_time' => '09:00', 'duration_minutes' => 30, 'category' => 'gym',
            ]);
        }
        $this->actingAs($user)->get(route('schedules.sport'))->assertOk()
            ->assertSee('Tanggal tidak tersedia')->assertViewHas('sportSchedules', fn ($schedules) => $schedules->isEmpty())
            ->assertViewHas('sportHistory', fn ($history) => $history->count() === 2);
        $this->get(route('schedules.sport.calendar'))->assertOk()->assertDontSee('Selesai tanpa tanggal')->assertDontSee('Selesai dengan tanggal');
        $this->get(route('dashboard'))->assertOk()->assertDontSee('Selesai tanpa tanggal')->assertDontSee('Selesai dengan tanggal');
    }

    public function test_health_note_is_optional_validated_and_not_allowed_for_work(): void
    {
        $user = User::factory()->create();
        $gym = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '09:00', 'duration_minutes' => 30, 'category' => 'gym',
        ]);
        $work = $user->activeSchedules()->create([
            'title' => 'Kerja', 'day_of_week' => 'Tuesday', 'start_time' => '10:00', 'duration_minutes' => 30, 'category' => 'deep_work',
        ]);
        $this->actingAs($user)->patch(route('schedules.complete', $gym), ['health_note' => str_repeat('x', 1001)])
            ->assertSessionHasErrors('health_note');
        $this->patch(route('schedules.complete', $work), ['health_note' => 'Catatan'])->assertSessionHasErrors('health_note');
        $this->assertFalse($gym->fresh()->is_completed);
        $this->assertFalse($work->fresh()->is_completed);
        $this->patch(route('schedules.complete', $gym))->assertSessionHasNoErrors();
        $this->assertNull($gym->fresh()->health_note);
    }

    public function test_history_escapes_notes_and_excludes_other_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $user->activeSchedules()->create([
            'title' => 'Latihan saya', 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 30, 'category' => 'gym', 'is_completed' => true,
            'health_note' => '<script>alert(1)</script>',
        ]);
        $other->activeSchedules()->create([
            'title' => 'Latihan orang lain', 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 30, 'category' => 'gym', 'is_completed' => true,
            'health_note' => 'Catatan orang lain',
        ]);

        $this->actingAs($user)->get(route('schedules.sport'))->assertOk()
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Latihan orang lain')->assertDontSee('Catatan orang lain');
    }

    public function test_work_block_without_a_linked_task_remains_visible_without_valuation(): void
    {
        $owner = User::factory()->create();
        $owner->activeSchedules()->create([
            'title' => 'Blok lama', 'day_of_week' => 'Tuesday', 'start_time' => '09:00',
            'duration_minutes' => 60, 'category' => 'deep_work',
        ]);

        $this->actingAs($owner)->get(route('schedules.work'))
            ->assertOk()->assertSee('Blok lama')->assertDontSee('Nilai blok');
    }

    public function test_long_work_block_displays_duration_instead_of_valuation(): void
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
            ->assertOk()->assertSee('180 menit')->assertDontSee('Rp200.000');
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
