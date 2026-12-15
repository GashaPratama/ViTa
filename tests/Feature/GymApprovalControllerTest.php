<?php

namespace Tests\Feature;

use App\Models\GymRecommendation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GymApprovalControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_approval_center_distinguishes_activity_types_and_shows_reasoning(): void
    {
        $user = User::factory()->create();
        $gym = $this->createRecommendation($user);
        $user->gymRecommendations()->create([
            'day_of_week' => 'Tuesday',
            'start_time' => '10:00',
            'duration_minutes' => 60,
            'workout_type' => 'Fokus API',
            'activity_category' => 'deep_work',
            'ai_reasoning' => 'Tugas prioritas tinggi dijadwalkan sebelum tenggat.',
            'status' => 'pending',
        ]);
        $user->gymRecommendations()->create([
            'day_of_week' => 'Wednesday', 'start_time' => '10:00', 'duration_minutes' => 30,
            'workout_type' => 'Draf lama', 'ai_reasoning' => null, 'status' => 'pending',
        ]);

        $this->actingAs($user)->get(route('gym.index'))
            ->assertOk()
            ->assertSee('Blok Fokus Pekerjaan')
            ->assertSee('Jadwal Olahraga & Pemulihan')
            ->assertSee('Alasan Keputusan VITA')
            ->assertSee('Alasan belum tersedia.')
            ->assertSee($gym->ai_reasoning)
            ->assertSee('Tugas prioritas tinggi dijadwalkan sebelum tenggat.');
    }

    public function test_only_the_owner_can_approve_a_recommendation_and_edit_its_schedule(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);

        $this->actingAs($otherUser)
            ->post(route('gym-approvals.approve', $recommendation), [
                'day_of_week' => 'Friday',
                'start_time' => '17:30',
                'duration_minutes' => 35,
                'workout_type' => 'Mobility',
            ])
            ->assertNotFound();

        $this->actingAs($owner)
            ->post(route('gym-approvals.approve', $recommendation), [
                'day_of_week' => 'Friday',
                'start_time' => '17:30',
                'duration_minutes' => 35,
                'workout_type' => 'Mobility',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('gym_recommendations', [
            'id' => $recommendation->id,
            'user_id' => $owner->id,
            'day_of_week' => 'Friday',
            'duration_minutes' => 35,
            'workout_type' => 'Mobility',
            'status' => 'approved',
        ]);
        $this->assertSame('17:30', substr($recommendation->fresh()->start_time, 0, 5));
        $this->assertDatabaseHas('active_schedules', [
            'user_id' => $owner->id,
            'gym_recommendation_id' => $recommendation->id,
            'title' => 'Mobility',
            'day_of_week' => 'Friday',
        ]);
        $this->assertSame('17:30', substr(
            $owner->activeSchedules()->where('gym_recommendation_id', $recommendation->id)->value('start_time'),
            0,
            5,
        ));
        $this->assertDatabaseHas('agent_logs', [
            'user_id' => $owner->id,
            'trigger_source' => 'hitl_approval',
            'execution_status' => 'success',
        ]);
    }

    public function test_unauthenticated_requests_are_redirected_to_login(): void
    {
        $this->get(route('gym.index'))
            ->assertRedirect(route('login'));
    }

    public function test_rejecting_a_pending_recommendation_does_not_create_an_active_schedule(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);

        $this->actingAs($owner)
            ->post(route('gym-approvals.reject', $recommendation))
            ->assertRedirect();

        $this->assertDatabaseHas('gym_recommendations', [
            'id' => $recommendation->id,
            'status' => 'rejected',
        ]);
        $this->assertDatabaseCount('active_schedules', 0);
        $this->assertDatabaseHas('agent_logs', [
            'user_id' => $owner->id,
            'trigger_source' => 'hitl_approval',
            'user_prompt' => 'Menolak rekomendasi aktivitas #'.$recommendation->id.'.',
        ]);
    }

    public function test_json_approval_applies_edited_details_and_returns_the_owners_pending_count(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);
        $this->createRecommendation($owner);
        $this->createRecommendation(User::factory()->create());

        $this->actingAs($owner)->postJson(route('gym-approvals.approve', $recommendation), [
            'day_of_week' => 'Friday', 'start_time' => '16:00',
            'focus_area' => 'Back', 'location' => 'Gym Kampus',
        ])->assertOk()->assertExactJson([
            'success' => true,
            'message' => 'Rekomendasi disetujui dan ditambahkan ke jadwal aktif.',
            'pending_count' => 1,
        ]);

        $this->assertDatabaseHas('gym_recommendations', ['id' => $recommendation->id, 'status' => 'approved']);
        $this->assertDatabaseHas('active_schedules', [
            'gym_recommendation_id' => $recommendation->id, 'day_of_week' => 'Friday',
            'focus_area' => 'Back', 'location' => 'Gym Kampus',
        ]);
    }

    public function test_ajax_rejection_returns_json_and_remaining_pending_count(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);

        $this->actingAs($owner)->withHeaders([
            'X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html',
        ])->post(route('gym-approvals.reject', $recommendation))
            ->assertOk()->assertExactJson([
                'success' => true,
                'message' => 'Rekomendasi ditolak dan tidak ditambahkan ke jadwal aktif.',
                'pending_count' => 0,
            ]);

        $this->assertDatabaseHas('gym_recommendations', ['id' => $recommendation->id, 'status' => 'rejected']);
        $this->assertDatabaseCount('active_schedules', 0);
    }

    public function test_json_approval_reports_validation_and_ownership_errors_without_changes(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);

        $this->actingAs(User::factory()->create())
            ->postJson(route('gym-approvals.approve', $recommendation))
            ->assertNotFound();
        $this->actingAs($owner)->postJson(route('gym-approvals.approve', $recommendation), [
            'duration_minutes' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors('duration_minutes');

        $this->assertDatabaseHas('gym_recommendations', ['id' => $recommendation->id, 'status' => 'pending']);
        $this->assertDatabaseCount('active_schedules', 0);
    }

    public function test_approving_deep_work_recommendation_creates_deep_work_active_schedule(): void
    {
        $owner = User::factory()->create();
        $owner->workTasks()->create([
            'title' => 'Integrasi Payment Gateway',
            'estimated_hours' => 3.0,
            'economic_value' => 450000,
            'priority' => 'high',
            'deadline_time' => '16:00:00',
            'status' => 'pending',
        ]);
        $recommendation = $owner->gymRecommendations()->create([
            'day_of_week' => 'Tuesday',
            'start_time' => '09:30:00',
            'duration_minutes' => 60,
            'workout_type' => 'Fokus Integrasi Payment Gateway',
            'activity_category' => 'deep_work',
            'ai_reasoning' => 'Selesaikan tugas bernilai tinggi sebelum tenggat.',
            'status' => 'pending',
        ]);

        $this->actingAs($owner)
            ->post(route('gym-approvals.approve', $recommendation))
            ->assertRedirect();

        $this->assertDatabaseHas('active_schedules', [
            'user_id' => $owner->id,
            'gym_recommendation_id' => $recommendation->id,
            'category' => 'deep_work',
            'title' => 'Fokus Integrasi Payment Gateway',
        ]);
        $this->assertDatabaseHas('agent_logs', [
            'user_id' => $owner->id,
            'trigger_source' => 'hitl_approval',
            'user_prompt' => 'Menyetujui rekomendasi aktivitas #'.$recommendation->id.'.',
        ]);
    }

    public function test_approval_is_rejected_when_it_overlaps_an_active_schedule(): void
    {
        $owner = User::factory()->create();
        $owner->activeSchedules()->create([
            'title' => 'Blok kerja fokus',
            'day_of_week' => 'Tuesday',
            'start_time' => '10:00:00',
            'duration_minutes' => 60,
            'category' => 'deep_work',
        ]);
        $recommendation = $owner->gymRecommendations()->create([
            'day_of_week' => 'Tuesday',
            'start_time' => '09:00:00',
            'duration_minutes' => 45,
            'workout_type' => 'Latihan ringan',
            'ai_reasoning' => 'Sesi ringan.',
            'status' => 'pending',
        ]);

        $this->from(route('gym.index'))
            ->actingAs($owner)
            ->post(route('gym-approvals.approve', $recommendation), [
                'start_time' => '10:30',
            ])
            ->assertRedirect(route('gym.index'))
            ->assertSessionHasErrors('start_time');

        $this->assertDatabaseHas('gym_recommendations', [
            'id' => $recommendation->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('active_schedules', 1);
        $this->assertDatabaseCount('agent_logs', 0);
    }

    public function test_pending_draft_and_calendar_show_the_next_future_occurrence(): void
    {
        config()->set('app.timezone', 'Asia/Jakarta');
        $this->travelTo(Carbon::parse('2026-12-15 21:53:00', 'Asia/Jakarta'));
        $user = User::factory()->create();
        $this->createRecommendation($user);
        $user->gymRecommendations()->create([
            'day_of_week' => 'Monday', 'start_time' => '18:00', 'duration_minutes' => 30,
            'workout_type' => 'Pemulihan Senin', 'ai_reasoning' => 'Pemulihan mingguan.', 'status' => 'pending',
        ]);
        $user->gymRecommendations()->create([
            'day_of_week' => 'Tuesday', 'start_time' => '22:00', 'duration_minutes' => 30,
            'workout_type' => 'Pemulihan malam', 'ai_reasoning' => 'Pemulihan mingguan.', 'status' => 'pending',
        ]);
        $user->activeSchedules()->create([
            'title' => 'Olahraga mingguan',
            'day_of_week' => 'Tuesday',
            'start_time' => '18:00',
            'duration_minutes' => 30,
            'category' => 'gym',
        ]);

        $this->actingAs($user)->get(route('approvals.index'))
            ->assertOk()->assertSee('Selasa, 22 Des 2026')
            ->assertSee('Senin, 21 Des 2026')
            ->assertSee('Selasa, 15 Des 2026')
            ->assertSee('Jadwal berikutnya jika disetujui');
        $this->get(route('calendar.download'))->assertOk()
            ->assertSee('DTSTART:20261222T110000Z');
    }

    public function test_calendar_download_contains_a_recurring_event_for_active_schedules(): void
    {
        $this->travelTo(now()->startOfWeek()->setTime(8, 0));
        $owner = User::factory()->create();
        $owner->activeSchedules()->create([
            'title' => 'Latihan pagi',
            'day_of_week' => 'Monday',
            'start_time' => '09:00:00',
            'duration_minutes' => 45,
            'category' => 'gym',
        ]);

        $response = $this->actingAs($owner)->get(route('calendar.download'));

        $response->assertOk();
        $this->assertSame('text/calendar; charset=utf-8', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('BEGIN:VCALENDAR', $response->getContent());
        $this->assertStringContainsString('RRULE:FREQ=WEEKLY', $response->getContent());
        $this->assertStringContainsString('SUMMARY:Latihan pagi', $response->getContent());
    }

    public function test_sport_details_appear_in_approval_schedule_and_calendar(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);
        $recommendation->update(['focus_area' => 'Back, Biceps', 'location' => "Gym; Kampus\nLantai 2"]);

        $this->actingAs($owner)->get(route('approvals.index'))
            ->assertOk()->assertSee('Back, Biceps')->assertSee('Gym; Kampus');
        $this->post(route('gym-approvals.approve', $recommendation))->assertRedirect();
        $this->assertDatabaseHas('active_schedules', [
            'gym_recommendation_id' => $recommendation->id,
            'focus_area' => 'Back, Biceps',
            'location' => "Gym; Kampus\nLantai 2",
        ]);
        $this->get(route('schedules.sport'))->assertOk()->assertSee('Back, Biceps')->assertSee('Gym; Kampus');
        $calendar = $this->get(route('schedules.sport.calendar'))->assertOk()->getContent();
        $this->assertStringContainsString('DESCRIPTION:Fokus latihan: Back\, Biceps', $calendar);
        $this->assertStringContainsString('LOCATION:Gym\; Kampus\nLantai 2', $calendar);
    }

    public function test_manually_edited_sport_details_are_applied_to_the_schedule_and_calendar(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);
        $recommendation->update(['focus_area' => 'Legs', 'location' => 'Gym Lama']);

        $this->actingAs($owner)
            ->post(route('gym-approvals.approve', $recommendation), [
                'focus_area' => 'Back & Biceps',
                'location' => 'Gym Kampus',
            ])
            ->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('gym_recommendations', [
            'id' => $recommendation->id, 'status' => 'approved',
            'focus_area' => 'Back & Biceps', 'location' => 'Gym Kampus',
        ]);
        $this->assertDatabaseHas('active_schedules', [
            'gym_recommendation_id' => $recommendation->id,
            'focus_area' => 'Back & Biceps', 'location' => 'Gym Kampus',
        ]);
        $this->get(route('schedules.sport'))->assertOk()
            ->assertSee('Back & Biceps')->assertSee('Gym Kampus');
        $calendar = $this->get(route('schedules.sport.calendar'))->assertOk()->getContent();
        $this->assertStringContainsString("LOCATION:Gym Kampus\r\n", $calendar);
    }

    public function test_sport_details_can_be_cleared_when_approving(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);
        $recommendation->update(['focus_area' => 'Legs', 'location' => 'Gym Lama']);

        $this->actingAs($owner)->post(route('gym-approvals.approve', $recommendation), [
            'focus_area' => '', 'location' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('active_schedules', [
            'gym_recommendation_id' => $recommendation->id, 'focus_area' => null, 'location' => null,
        ]);
        $this->assertStringNotContainsString('LOCATION:', $this->get(route('schedules.sport.calendar'))->getContent());
    }

    public function test_invalid_sport_details_do_not_approve_the_draft(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);

        $this->actingAs($owner)->post(route('gym-approvals.approve', $recommendation), [
            'focus_area' => str_repeat('a', 256),
            'location' => ['bukan teks'],
        ])->assertRedirect()->assertSessionHasErrors(['focus_area', 'location']);

        $this->assertDatabaseHas('gym_recommendations', ['id' => $recommendation->id, 'status' => 'pending']);
        $this->assertDatabaseCount('active_schedules', 0);
    }

    public function test_sport_details_cannot_be_applied_to_a_work_draft(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);
        $recommendation->update(['activity_category' => 'deep_work']);

        $this->actingAs($owner)->post(route('gym-approvals.approve', $recommendation), [
            'focus_area' => 'Back', 'location' => 'Gym Kampus',
        ])->assertRedirect()->assertSessionHasErrors(['focus_area', 'location']);

        $this->assertDatabaseHas('gym_recommendations', ['id' => $recommendation->id, 'status' => 'pending']);
        $this->assertDatabaseCount('active_schedules', 0);
    }

    public function test_pending_sport_details_and_edit_inputs_are_displayed_safely(): void
    {
        $owner = User::factory()->create();
        $recommendation = $this->createRecommendation($owner);
        $recommendation->update(['focus_area' => '<script>alert(1)</script>', 'location' => 'Gym Kampus']);

        $this->actingAs($owner)->get(route('approvals.index'))
            ->assertOk()->assertSee('Fokus Latihan')->assertSee('Lokasi')
            ->assertSee('name="focus_area"', false)->assertSee('name="location"', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    private function createRecommendation(User $user): GymRecommendation
    {
        return $user->gymRecommendations()->create([
            'day_of_week' => 'Tuesday',
            'start_time' => '18:00:00',
            'duration_minutes' => 40,
            'workout_type' => 'Latihan ringan',
            'ai_reasoning' => 'Menambah aktivitas secara bertahap.',
            'status' => 'pending',
        ]);
    }
}
