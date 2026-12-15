<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WorkTask;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_assistant_shows_the_answer_above_voice_and_text_controls(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Jawaban VITA', 'Aktifkan VITA (Voice)', 'Tulis perintah untuk VITA...'])
            ->assertDontSee('Transkrip suara')
            ->assertDontSee('Contoh perintah cepat');
    }

    public function test_sidebar_links_to_the_active_profile_and_shows_pending_gym_count(): void
    {
        $user = User::factory()->create();
        $user->gymRecommendations()->create([
            'day_of_week' => 'Monday',
            'start_time' => '18:00',
            'duration_minutes' => 30,
            'workout_type' => 'Latihan ringan',
            'ai_reasoning' => 'Latihan setelah bekerja.',
            'status' => 'pending',
        ]);
        $user->gymRecommendations()->create([
            'day_of_week' => 'Monday',
            'start_time' => '10:00',
            'duration_minutes' => 60,
            'workout_type' => 'Blok kerja',
            'activity_category' => 'deep_work',
            'ai_reasoning' => 'Fokus sebelum tenggat.',
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->get(route('profile.edit'))->assertOk();
        $document = new \DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new \DOMXPath($document);
        $menuLinks = $xpath->query('//aside[@id="vitaSidebar"]//nav/a');
        $activeAccount = $xpath->query('//aside[@id="vitaSidebar"]//a[@aria-current="page"]');

        $this->assertCount(4, $menuLinks);
        $this->assertSame(route('dashboard'), $menuLinks->item(0)->getAttribute('href'));
        $this->assertSame(route('schedules.work'), $menuLinks->item(1)->getAttribute('href'));
        $this->assertSame(route('schedules.sport'), $menuLinks->item(2)->getAttribute('href'));
        $this->assertSame(route('approvals.index'), $menuLinks->item(3)->getAttribute('href'));
        $this->assertStringContainsString('2', $menuLinks->item(3)->textContent);
        $this->assertCount(1, $activeAccount);
        $this->assertSame(route('profile.edit'), $activeAccount->item(0)->getAttribute('href'));
    }

    public function test_dashboard_shows_open_work_totals_and_todays_approved_focus_time(): void
    {
        $this->travelTo('2026-12-15 10:00:00');
        $user = User::factory()->create();
        WorkTask::factory()->for($user)->create([
            'title' => 'Tugas <script>alert(1)</script>',
            'estimated_hours' => 3,
            'economic_value' => 450000,
            'status' => 'pending',
        ]);
        WorkTask::factory()->for($user)->create([
            'estimated_hours' => 2,
            'economic_value' => 300000,
            'status' => 'scheduled',
        ]);
        WorkTask::factory()->for($user)->create([
            'estimated_hours' => 5,
            'economic_value' => 999999,
            'status' => 'completed',
        ]);
        WorkTask::factory()->create(['economic_value' => 900000]);
        $user->activeSchedules()->create([
            'title' => 'Fokus',
            'day_of_week' => 'Tuesday',
            'start_time' => '09:00',
            'duration_minutes' => 90,
            'category' => 'deep_work',
        ]);
        $user->activeSchedules()->create([
            'title' => 'Latihan',
            'day_of_week' => 'Tuesday',
            'start_time' => '11:00',
            'duration_minutes' => 30,
            'category' => 'gym',
        ]);
        $user->activeSchedules()->create([
            'title' => 'Fokus besok',
            'day_of_week' => 'Wednesday',
            'start_time' => '09:00',
            'duration_minutes' => 60,
            'category' => 'deep_work',
        ]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('totalWorkHours', 5.0)
            ->assertViewHas('totalEconomicValue', 750000)
            ->assertViewHas('approvedFocusMinutes', 90)
            ->assertSee('Rp750.000');

        $this->get(route('schedules.work'))
            ->assertOk()
            ->assertSee('Tugas &lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('Susun Blok Kerja via VITA');
    }

    public function test_dashboard_tracks_each_personalization_setup_step(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Checklist Persiapan & Personalisasi VITA')
            ->assertSee('0% selesai')
            ->assertViewHas('setupProgress', 0);

        $user->healthProfile()->create([
            'age' => 29,
            'weight_kg' => 78.5,
            'height_cm' => 172,
            'wake_time' => '06:30:00',
            'sleep_time' => '23:00:00',
            'screen_start' => '07:30:00',
            'screen_end' => '20:00:00',
            'breakfast_time' => '08:00:00',
            'lunch_time' => '12:30:00',
            'dinner_time' => '19:00:00',
            'daily_food_budget' => 50000,
            'fitness_goal' => 'burnout_recovery',
        ]);
        $user = $user->fresh();
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('33% selesai')
            ->assertViewHas('setupProgress', 33);

        $user->healthAssessments()->create([
            'bmi_value' => 26.53,
            'bmi_status' => 'overweight',
            'sleep_hours' => 7.5,
            'screen_hours' => 12.5,
            'fatigue_score' => 42,
            'meal_pattern_status' => 'regular',
            'recommended_calories' => 1884,
        ]);
        $user->mealPlans()->create([
            'plan_date' => today(),
            'meal_type' => 'breakfast',
            'menu_name' => 'Bubur ayam telur',
            'calories' => 420,
            'estimated_cost' => 9000,
            'nutrition_notes' => 'Sarapan seimbang.',
        ]);
        $user = $user->fresh();
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('67% selesai')
            ->assertViewHas('setupProgress', 67);

        $user->activeSchedules()->create([
            'title' => 'Latihan ringan',
            'day_of_week' => now()->format('l'),
            'start_time' => '18:00:00',
            'duration_minutes' => 30,
            'category' => 'gym',
        ]);
        $user = $user->fresh();
        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Checklist Persiapan')
            ->assertSee('Efisiensi Budget Makan')
            ->assertViewHas('setupProgress', 100)
            ->assertViewHas('setupComplete', true);
    }
}
