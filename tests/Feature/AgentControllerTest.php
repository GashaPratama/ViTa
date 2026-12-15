<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AgentControllerTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('personalizationRequestTypes')]
    public function test_personalization_runs_all_required_tools_and_keeps_gym_as_a_draft(bool $expectsJson, bool $profileChangesDuringRequest): void
    {
        config()->set('services.openai.api_key', 'test-api-key');
        $this->travelTo('2026-12-15 10:00:00');
        Http::preventStrayRequests();
        $user = User::factory()->create();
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
        $user->healthProfile()->increment('profile_version');
        $responses = Http::sequence()
            ->push([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'tool_calls' => [
                            $this->toolCall('call-profile', 'get_user_biometrics_and_habits', []),
                            $this->toolCall('call-work-tasks', 'get_pending_work_tasks', []),
                            $this->toolCall('call-assessment', 'calculate_health_and_fatigue_metrics', []),
                            $this->toolCall('call-meals', 'generate_budget_meal_plan', [
                                'meals' => [
                                    $this->meal('breakfast', 'Bubur ayam telur', 420, 9000),
                                    $this->meal('lunch', 'Nasi ayam dan sayur', 650, 21000),
                                    $this->meal('dinner', 'Gado-gado telur', 530, 18000),
                                ],
                            ]),
                            $this->toolCall('call-gym', 'draft_gym_schedule', [
                                'activity_category' => 'gym',
                                'day_of_week' => 'Saturday',
                                'start_time' => '09:00',
                                'duration_minutes' => 40,
                                'workout_type' => 'Latihan ringan seluruh tubuh',
                                'ai_reasoning' => 'Sesi ringan disesuaikan dengan rutinitas dan target pemulihan.',
                            ]),
                        ],
                    ],
                ]],
            ])
            ->push([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Personalisasi awal selesai dan draf gym menunggu persetujuan.',
                    ],
                ]],
            ]);
        $calls = 0;
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => function ($request) use ($responses, $user, $profileChangesDuringRequest, &$calls) {
                if (++$calls === 2 && $profileChangesDuringRequest) {
                    $user->healthProfile()->increment('profile_version');
                }

                return $responses($request);
            },
        ]);

        $this->actingAs($user);
        $response = $expectsJson
            ? $this->postJson(route('agent.personalize'))
            : $this->post(route('agent.personalize'));

        if ($expectsJson) {
            $response->assertOk()->assertExactJson(['redirect' => route('dashboard')]);
        } else {
            $response->assertRedirect(route('dashboard'));
        }
        $response->assertSessionHas($profileChangesDuringRequest ? 'warning' : 'status');
        $this->get(route('dashboard'))
            ->assertViewHas('needsPersonalization', $profileChangesDuringRequest);

        $this->assertDatabaseCount('health_assessments', 1);
        $this->assertDatabaseCount('meal_plans', 3);
        $this->assertDatabaseHas('gym_recommendations', [
            'user_id' => $user->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('active_schedules', 0);
        $this->assertDatabaseHas('agent_logs', [
            'user_id' => $user->id,
            'trigger_source' => 'profile_update',
            'execution_status' => 'awaiting_approval',
        ]);
        Http::assertSentCount(2);
    }

    public static function personalizationRequestTypes(): array
    {
        return [
            'form submission' => [false, false],
            'background request' => [true, false],
            'profile changed during request' => [true, true],
        ];
    }

    public function test_personalization_retries_when_today_slot_has_passed(): void
    {
        config()->set('services.openai.api_key', 'test-api-key');
        config()->set('app.timezone', 'Asia/Jakarta');
        $this->travelTo(Carbon::parse('2026-12-15 21:53:00', 'Asia/Jakarta'));
        Http::preventStrayRequests();
        $user = $this->createUserWithHealthProfile();
        $gym = [
            'activity_category' => 'gym', 'day_of_week' => 'Tuesday', 'start_time' => '18:00',
            'duration_minutes' => 30, 'workout_type' => 'Pemulihan', 'ai_reasoning' => 'Jeda setelah bekerja.',
        ];
        $calls = 0;
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => function (Request $request) use (&$calls, $user, $gym) {
                $calls++;
                if ($calls === 1) {
                    return Http::response(['choices' => [['message' => [
                        'role' => 'assistant',
                        'tool_calls' => [
                            $this->toolCall('profile', 'get_user_biometrics_and_habits', []),
                            $this->toolCall('tasks', 'get_pending_work_tasks', []),
                            $this->toolCall('health', 'calculate_health_and_fatigue_metrics', []),
                            $this->toolCall('meals', 'generate_budget_meal_plan', [
                                'meals' => [
                                    $this->meal('breakfast', 'Bubur ayam telur', 420, 9000),
                                    $this->meal('lunch', 'Nasi ayam dan sayur', 650, 21000),
                                    $this->meal('dinner', 'Gado-gado telur', 530, 18000),
                                ],
                            ]),
                            $this->toolCall('past', 'draft_gym_schedule', $gym),
                            $this->toolCall('current', 'draft_gym_schedule', array_replace($gym, ['start_time' => '21:53'])),
                        ],
                    ]]]]);
                }
                if ($calls === 2) {
                    $this->assertSame(0, $user->gymRecommendations()->count());
                    $toolMessages = collect($request['messages'])->where('role', 'tool')->pluck('content')->implode(' ');
                    $this->assertStringContainsString('sudah lewat', $toolMessages);

                    return Http::response(['choices' => [['message' => [
                        'role' => 'assistant',
                        'tool_calls' => [$this->toolCall('future', 'draft_gym_schedule', array_replace($gym, ['day_of_week' => 'Wednesday']))],
                    ]]]]);
                }

                return Http::response(['choices' => [['message' => [
                    'role' => 'assistant', 'content' => 'Draf pemulihan siap ditinjau.',
                ]]]]);
            },
        ]);

        $this->actingAs($user)->postJson(route('agent.personalize'))
            ->assertOk()->assertSessionHas('status');

        $this->assertDatabaseCount('gym_recommendations', 1);
        $this->assertDatabaseHas('gym_recommendations', [
            'user_id' => $user->id, 'day_of_week' => 'Wednesday', 'start_time' => '18:00', 'status' => 'pending',
        ]);
        Http::assertSentCount(3);
    }

    #[DataProvider('futurePersonalizationSlots')]
    public function test_personalization_accepts_future_recurring_slots(string $day, string $time): void
    {
        config()->set('services.openai.api_key', 'test-api-key');
        config()->set('app.timezone', 'Asia/Jakarta');
        $this->travelTo(Carbon::parse('2026-12-15 16:00:00', 'Asia/Jakarta'));
        Http::preventStrayRequests();
        $user = $this->createUserWithHealthProfile();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => [
                    'role' => 'assistant',
                    'tool_calls' => [
                        $this->toolCall('profile', 'get_user_biometrics_and_habits', []),
                        $this->toolCall('tasks', 'get_pending_work_tasks', []),
                        $this->toolCall('health', 'calculate_health_and_fatigue_metrics', []),
                        $this->toolCall('meals', 'generate_budget_meal_plan', [
                            'meals' => [
                                $this->meal('breakfast', 'Bubur ayam telur', 420, 9000),
                                $this->meal('lunch', 'Nasi ayam dan sayur', 650, 21000),
                                $this->meal('dinner', 'Gado-gado telur', 530, 18000),
                            ],
                        ]),
                        $this->toolCall('gym', 'draft_gym_schedule', [
                            'day_of_week' => $day, 'start_time' => $time, 'duration_minutes' => 30,
                            'workout_type' => 'Pemulihan', 'ai_reasoning' => 'Jeda setelah bekerja.',
                        ]),
                    ],
                ]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Draf siap ditinjau.']]]]),
        ]);

        $this->actingAs($user)->postJson(route('agent.personalize'))->assertOk()->assertSessionHas('status');
        $this->assertDatabaseHas('gym_recommendations', [
            'user_id' => $user->id, 'day_of_week' => $day, 'start_time' => $time, 'status' => 'pending',
        ]);
        Http::assertSentCount(2);
    }

    public static function futurePersonalizationSlots(): array
    {
        return [
            'later today' => ['Tuesday', '18:00'],
            'earlier weekday means next week' => ['Monday', '18:00'],
        ];
    }

    public function test_personalization_redirects_to_profile_when_user_has_no_health_profile(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('agent.personalize'))
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('warning');

        $this->assertDatabaseCount('agent_logs', 0);
    }

    public function test_background_personalization_preserves_missing_profile_warning(): void
    {
        Http::preventStrayRequests();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('agent.personalize'))
            ->assertOk()
            ->assertExactJson(['redirect' => route('profile.edit')])
            ->assertSessionHas('warning');

        $this->assertDatabaseCount('agent_logs', 0);
    }

    public function test_failed_personalization_keeps_the_recommendation(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', null);
        $user = $this->createUserWithHealthProfile();
        $user->healthProfile()->increment('profile_version');

        $this->actingAs($user)
            ->postJson(route('agent.personalize'))
            ->assertOk()
            ->assertSessionHas('warning');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('needsPersonalization', true)
            ->assertSee('Jalankan Personalisasi AI VITA Ulang');
        Http::assertNothingSent();
    }

    public function test_incomplete_personalization_keeps_the_recommendation(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Personalisasi belum lengkap.']]],
            ]),
        ]);
        $user = $this->createUserWithHealthProfile();
        $user->healthProfile()->increment('profile_version');

        $this->actingAs($user)
            ->postJson(route('agent.personalize'))
            ->assertOk()
            ->assertSessionHas('warning');

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('needsPersonalization', true)
            ->assertSee('Jalankan Personalisasi AI VITA Ulang');
        Http::assertSentCount(1);
    }

    public function test_returns_json_error_and_logs_a_failed_interaction_when_openai_is_unconfigured(): void
    {
        config()->set('services.openai.api_key', null);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('agent.interact'), [
                'prompt' => 'Tolong analisis kebiasaan saya.',
                'trigger_source' => 'voice',
            ])
            ->assertStatus(502)
            ->assertExactJson([
                'message' => 'Integrasi OpenAI belum dikonfigurasi.',
                'tools_called' => [],
                'refresh' => false,
            ]);

        $this->assertDatabaseHas('agent_logs', [
            'user_id' => $user->id,
            'trigger_source' => 'voice',
            'user_prompt' => 'Tolong analisis kebiasaan saya.',
            'execution_status' => 'failed',
        ]);
    }

    private function createUserWithHealthProfile(): User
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

        return $user;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function toolCall(string $id, string $name, array $arguments): array
    {
        return [
            'id' => $id,
            'type' => 'function',
            'function' => [
                'name' => $name,
                'arguments' => json_encode($arguments, JSON_THROW_ON_ERROR),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function meal(string $type, string $name, int $calories, int $cost): array
    {
        return [
            'meal_type' => $type,
            'menu_name' => $name,
            'calories' => $calories,
            'estimated_cost' => $cost,
            'nutrition_notes' => 'Menu seimbang sesuai budget harian.',
        ];
    }

    public function test_rejects_an_empty_agent_prompt_before_creating_a_log(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('agent.interact'), ['prompt' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('prompt');

        $this->assertDatabaseCount('agent_logs', 0);
    }

    public function test_returns_actionable_message_for_an_expired_openai_key_without_exposing_it(): void
    {
        config()->set('services.openai.api_key', 'expired-test-key');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'error' => [
                    'message' => 'Your API key has expired. Create a new API key to continue.',
                    'type' => 'invalid_request_error',
                ],
            ], 401),
        ]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('agent.interact'), [
                'prompt' => 'Halo VITA',
                'trigger_source' => 'chat',
            ])
            ->assertStatus(502)
            ->assertJsonPath(
                'message',
                'API key OpenAI tidak valid atau sudah kedaluwarsa. Perbarui OPENAI_API_KEY di konfigurasi server.',
            );

        $this->assertStringNotContainsString('expired-test-key', $response->getContent());
        $this->assertDatabaseHas('agent_logs', [
            'user_id' => $user->id,
            'execution_status' => 'failed',
        ]);
    }

    public function test_successful_interaction_returns_reply_and_legacy_response_fields(): void
    {
        config()->set('services.openai.api_key', 'test-api-key');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Halo, Raka.',
                    ],
                ]],
            ]),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('agent.interact'), ['prompt' => 'Halo VITA'])
            ->assertOk()
            ->assertJsonPath('reply', 'Halo, Raka.')
            ->assertJsonPath('response', 'Halo, Raka.')
            ->assertJsonPath('tools_called', [])
            ->assertJsonPath('refresh', false);
    }

    public function test_conversation_completes_the_same_sport_draft_over_multiple_requests(): void
    {
        config()->set('services.openai.api_key', 'test-api-key');
        Http::preventStrayRequests();
        $user = User::factory()->create();
        $user->healthProfile()->create([
            'age' => 29, 'weight_kg' => 78.5, 'height_cm' => 172,
            'wake_time' => '06:30', 'sleep_time' => '23:00',
            'screen_start' => '07:30', 'screen_end' => '20:00',
            'breakfast_time' => '08:00', 'lunch_time' => '12:30', 'dinner_time' => '19:00',
            'daily_food_budget' => 50000, 'fitness_goal' => 'burnout_recovery',
        ]);
        $calls = 0;
        Http::fake(function () use ($user, &$calls) {
            $calls++;
            $tool = match ($calls) {
                1 => $this->toolCall('draft', 'draft_gym_schedule', [
                    'day_of_week' => 'Tuesday', 'start_time' => '17:00', 'duration_minutes' => 30,
                    'workout_type' => 'Gym', 'ai_reasoning' => 'Setelah bekerja.',
                ]),
                3 => $this->toolCall('focus', 'reschedule_or_update_activity', [
                    'recommendation_id' => $user->gymRecommendations()->firstOrFail()->id,
                    'focus_area' => 'Back',
                ]),
                5 => $this->toolCall('location', 'reschedule_or_update_activity', [
                    'recommendation_id' => $user->gymRecommendations()->firstOrFail()->id,
                    'location' => 'Gym Kampus',
                ]),
                default => null,
            };

            return Http::response(['choices' => [['message' => $tool
                ? ['role' => 'assistant', 'tool_calls' => [$tool]]
                : ['role' => 'assistant', 'content' => 'Draf sudah diperbarui.'],
            ]]]);
        });

        $this->actingAs($user)
            ->postJson(route('agent.interact'), ['prompt' => 'Buat jadwal gym Selasa pukul 17:00.'])
            ->assertOk()->assertJsonPath('sport_draft_interaction', true)
            ->assertJsonFragment(['response' => "Draf sudah diperbarui.\n\nFokus latihan atau otot yang ingin dilatih apa, dan di mana lokasi latihannya?"]);
        $this->get(route('dashboard'))->assertOk();
        $this->postJson(route('agent.interact'), ['prompt' => 'Fokus Back.'])
            ->assertOk()->assertJsonFragment(['response' => "Draf sudah diperbarui.\n\nDi mana lokasi latihannya?"]);
        $this->postJson(route('agent.interact'), ['prompt' => 'Di Gym Kampus.'])
            ->assertOk()->assertJsonPath('response', "Draf sudah diperbarui.\n\nDraf lengkap siap ditinjau di Pusat Persetujuan.");

        $this->assertDatabaseCount('gym_recommendations', 1);
        $this->assertDatabaseHas('gym_recommendations', [
            'user_id' => $user->id, 'status' => 'pending', 'focus_area' => 'Back', 'location' => 'Gym Kampus',
        ]);
        $this->assertDatabaseCount('active_schedules', 0);
        Http::assertSent(function (Request $request): bool {
            $userMessages = collect($request['messages'])->where('role', 'user')->pluck('content')->all();

            return in_array('Buat jadwal gym Selasa pukul 17:00.', $userMessages, true)
                && in_array('Fokus Back.', $userMessages, true)
                && in_array('Di Gym Kampus.', $userMessages, true);
        });
    }

    public function test_active_schedule_revision_returns_refresh_and_applies_without_approval(): void
    {
        config()->set('services.openai.api_key', 'test-api-key');
        Http::preventStrayRequests();
        $user = User::factory()->create();
        $active = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('update', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'location' => 'Gym Kampus',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Lokasi jadwal aktif sudah diperbarui.']]]]),
        ]);

        $this->actingAs($user)->postJson(route('agent.interact'), ['prompt' => 'Ubah lokasi ke Gym Kampus.'])
            ->assertOk()
            ->assertJsonPath('reply', 'Lokasi jadwal aktif sudah diperbarui.')
            ->assertJsonPath('active_schedule_updated', true)
            ->assertJsonPath('sport_draft_interaction', false)
            ->assertJsonPath('refresh', true);

        $this->assertDatabaseHas('active_schedules', ['id' => $active->id, 'location' => 'Gym Kampus']);
        $this->assertDatabaseCount('gym_recommendations', 0);
        Http::assertSentCount(2);
    }

    public function test_agent_history_is_isolated_when_users_share_a_session(): void
    {
        config()->set('services.openai.api_key', 'test-api-key');
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response([
            'choices' => [['message' => ['role' => 'assistant', 'content' => 'Halo.']]],
        ])]);
        $first = User::factory()->create();
        $second = User::factory()->create();

        $this->actingAs($first)->postJson(route('agent.interact'), ['prompt' => 'Fokus rahasia pengguna pertama'])->assertOk();
        $this->actingAs($second)->postJson(route('agent.interact'), ['prompt' => 'Halo pengguna kedua'])->assertOk();

        Http::assertSent(function (Request $request): bool {
            $messages = collect($request['messages'])->where('role', 'user')->pluck('content')->all();

            return in_array('Halo pengguna kedua', $messages, true)
                && ! in_array('Fokus rahasia pengguna pertama', $messages, true);
        });
    }
}
