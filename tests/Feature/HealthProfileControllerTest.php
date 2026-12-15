<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HealthProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_edit_preserves_submitted_values_and_errors_after_validation_failure(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->from(route('profile.edit'))
            ->put(route('profile.update'), ['name' => 'Nama baru', 'age' => 12, 'weight_kg' => 72])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['age', 'height_cm']);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('value="Nama baru"', false)
            ->assertSee('value="72"', false)
            ->assertSee('id="age" name="age" type="number" min="13" max="120" value="12"', false)
            ->assertSee('id="profile-bmi"', false);
    }

    public function test_valid_profile_update_persists_values_and_runs_the_profile_update_agent(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Profil diperbarui dan siap dianalisis.',
                    ],
                ]],
            ]),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Raka Digital',
                'age' => 31,
                'weight_kg' => 75.5,
                'height_cm' => 170,
                'wake_time' => '06:00',
                'sleep_time' => '22:30',
                'screen_start' => '08:00',
                'screen_end' => '19:30',
                'breakfast_time' => '07:30',
                'lunch_time' => '12:00',
                'dinner_time' => '18:30',
                'daily_food_budget' => 60000,
                'fitness_goal' => 'maintenance',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('health_profiles', [
            'user_id' => $user->id,
            'weight_kg' => 75.5,
            'screen_start' => '08:00:00',
            'daily_food_budget' => 60000,
        ]);
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Raka Digital',
        ]);
        $this->assertDatabaseHas('agent_logs', [
            'user_id' => $user->id,
            'trigger_source' => 'profile_update',
            'execution_status' => 'success',
        ]);
        Http::assertSent(fn (Request $request): bool => collect($request['messages'])->contains(
            fn (array $message): bool => ($message['role'] ?? null) === 'user'
                && str_contains($message['content'], 'profil kesehatan'),
        )
        );
    }

    public function test_invalid_profile_update_does_not_save_or_call_openai(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.update'), ['age' => 12])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors([
                'name',
                'weight_kg',
                'height_cm',
                'wake_time',
                'sleep_time',
                'screen_start',
                'screen_end',
                'breakfast_time',
                'lunch_time',
                'dinner_time',
                'daily_food_budget',
                'fitness_goal',
            ]);

        $this->assertDatabaseCount('health_profiles', 0);
    }

    public function test_profile_update_does_not_show_completed_initial_setup_again(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Profil diperbarui.']]],
            ]),
        ]);
        $user = $this->createReadyUser();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Raka Digital',
                'age' => 31,
                'weight_kg' => 75.5,
                'height_cm' => 170,
                'wake_time' => '06:00',
                'sleep_time' => '22:30',
                'screen_start' => '08:00',
                'screen_end' => '19:30',
                'breakfast_time' => '07:30',
                'lunch_time' => '12:00',
                'dinner_time' => '18:30',
                'daily_food_budget' => 60000,
                'fitness_goal' => 'maintenance',
            ])
            ->assertRedirect(route('dashboard'));

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('needsPersonalization', true)
            ->assertDontSee('Checklist Persiapan & Personalisasi VITA')
            ->assertSee('Efisiensi Anggaran Makan');
        $this->get(route('dashboard'))->assertDontSee('Checklist Persiapan & Personalisasi VITA');
        Http::assertSentCount(1);
    }

    public function test_failed_profile_analysis_warns_without_showing_completed_initial_setup_again(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', null);
        $user = $this->createReadyUser();

        $this->actingAs($user)
            ->put(route('profile.update'), [
                'name' => 'Raka Digital',
                'age' => 31,
                'weight_kg' => 75.5,
                'height_cm' => 170,
                'wake_time' => '06:00',
                'sleep_time' => '22:30',
                'screen_start' => '08:00',
                'screen_end' => '19:30',
                'breakfast_time' => '07:30',
                'lunch_time' => '12:00',
                'dinner_time' => '18:30',
                'daily_food_budget' => 60000,
                'fitness_goal' => 'maintenance',
            ])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('warning');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Profil tersimpan, tetapi analisis AI belum tersedia. Coba simpan kembali profil atau minta analisis melalui VITA.')
            ->assertDontSee('Checklist Persiapan & Personalisasi VITA');
        Http::assertNothingSent();
    }

    private function createReadyUser(): User
    {
        $user = User::factory()->create();
        $profile = $user->healthProfile()->create([
            'age' => 29,
            'weight_kg' => 78.5,
            'height_cm' => 172,
            'wake_time' => '06:30',
            'sleep_time' => '23:00',
            'screen_start' => '07:30',
            'screen_end' => '20:00',
            'breakfast_time' => '08:00',
            'lunch_time' => '12:30',
            'dinner_time' => '19:00',
            'daily_food_budget' => 50000,
            'fitness_goal' => 'burnout_recovery',
        ]);
        $profile->forceFill(['personalized_profile_version' => $profile->profile_version])->save();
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
            'menu_name' => 'Sarapan seimbang',
            'calories' => 450,
            'estimated_cost' => 15000,
        ]);
        $user->activeSchedules()->create([
            'title' => 'Olahraga terjadwal',
            'day_of_week' => now()->format('l'),
            'start_time' => '18:30',
            'duration_minutes' => 45,
            'category' => 'gym',
        ]);

        return $user;
    }
}
