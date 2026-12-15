<?php

namespace Tests\Feature\Services;

use App\Models\User;
use App\Models\WorkTask;
use App\Services\VitaAgentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VitaAgentServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_agent_context_includes_only_owners_active_tasks_with_deadline_dates_and_times(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['role' => 'assistant', 'content' => 'Siap membantu.']]],
            ]),
        ]);
        $user = User::factory()->create();
        WorkTask::factory()->for($user)->create([
            'title' => 'Tugas pending', 'status' => 'pending', 'deadline_date' => '2026-12-17', 'deadline_time' => '10:30',
        ]);
        WorkTask::factory()->for($user)->create([
            'title' => 'Tugas terjadwal', 'status' => 'scheduled', 'deadline_date' => '2026-12-18', 'deadline_time' => '11:45',
        ]);
        WorkTask::factory()->for($user)->create(['title' => 'Tugas selesai', 'status' => 'completed']);
        WorkTask::factory()->create(['title' => 'Tugas milik orang lain']);

        app(VitaAgentService::class)->interact($user, 'Analisis tugas saya.');

        Http::assertSent(function (Request $request): bool {
            $context = $request['messages'][0]['content'];
            $tools = collect($request['tools']);

            return str_contains($context, '"title":"Tugas pending"')
                && str_contains($context, '"deadline_date":"2026-12-17"')
                && str_contains($context, '"deadline_time":"10:30"')
                && str_contains($context, '"title":"Tugas terjadwal"')
                && str_contains($context, '"deadline_date":"2026-12-18"')
                && ! str_contains($context, 'Tugas selesai')
                && ! str_contains($context, 'Tugas milik orang lain')
                && $tools->filter(fn (array $tool): bool => in_array($tool['function']['name'], ['draft_work_schedule', 'draft_gym_schedule'])
                    && in_array('ai_reasoning', $tool['function']['parameters']['required']))->count() === 2;
        });
    }

    public function test_agent_request_uses_an_openai_compatible_root_tool_schema(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => function (Request $request) {
                foreach ($request['tools'] as $tool) {
                    $parameters = $tool['function']['parameters'];
                    if (($parameters['type'] ?? null) !== 'object'
                        || isset($parameters['anyOf']) || isset($parameters['oneOf']) || isset($parameters['allOf'])) {
                        return Http::response(['error' => ['message' => 'Invalid root tool schema']], 400);
                    }
                }

                return Http::response(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Siap membantu.']]]]);
            },
        ]);

        $this->actingAs($user)->postJson(route('agent.interact'), ['prompt' => 'Halo VITA'])
            ->assertOk()->assertJsonPath('reply', 'Siap membantu.');
        Http::assertSentCount(1);
    }

    public function test_executes_function_tools_and_keeps_gym_draft_behind_approval(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');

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
        $user->workTasks()->create([
            'title' => 'Integrasi Payment Gateway',
            'estimated_hours' => 3.0,
            'economic_value' => 450000,
            'priority' => 'high',
            'deadline_date' => '2026-12-17',
            'deadline_time' => '16:00:00',
            'status' => 'pending',
        ]);
        $user->workTasks()->create([
            'title' => 'Tugas selesai',
            'estimated_hours' => 1.0,
            'economic_value' => 100000,
            'priority' => 'low',
            'status' => 'completed',
        ]);
        $anotherUser = User::factory()->create();
        $anotherUser->workTasks()->create([
            'title' => 'Tugas pengguna lain',
            'estimated_hours' => 5.0,
            'economic_value' => 900000,
            'priority' => 'high',
            'status' => 'pending',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'tool_calls' => [
                                $this->toolCall('call-biometrics', 'get_user_biometrics_and_habits', []),
                                $this->toolCall('call-work-tasks', 'get_pending_work_tasks', []),
                                $this->toolCall('call-metrics', 'calculate_health_and_fatigue_metrics', []),
                                $this->toolCall('call-meals', 'generate_budget_meal_plan', [
                                    'meals' => [
                                        [
                                            'meal_type' => 'breakfast',
                                            'menu_name' => 'Bubur ayam telur',
                                            'calories' => 420,
                                            'estimated_cost' => 9000,
                                            'nutrition_notes' => 'Protein dan karbohidrat untuk sarapan.',
                                        ],
                                        [
                                            'meal_type' => 'lunch',
                                            'menu_name' => 'Nasi ayam dan sayur',
                                            'calories' => 650,
                                            'estimated_cost' => 21000,
                                            'nutrition_notes' => 'Menu seimbang dengan protein.',
                                        ],
                                        [
                                            'meal_type' => 'dinner',
                                            'menu_name' => 'Gado-gado telur',
                                            'calories' => 530,
                                            'estimated_cost' => 18000,
                                            'nutrition_notes' => 'Sayuran dan protein nabati.',
                                        ],
                                    ],
                                ]),
                                $this->toolCall('call-gym', 'draft_gym_schedule', [
                                    'activity_category' => 'gym',
                                    'day_of_week' => 'Saturday',
                                    'start_time' => '09:00',
                                    'duration_minutes' => 40,
                                    'workout_type' => 'Latihan seluruh tubuh pemula',
                                    'ai_reasoning' => 'Sesi ringan untuk memulai kebiasaan aktif.',
                                ]),
                            ],
                        ],
                    ]],
                ])
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Profil dianalisis, menu sesuai anggaran, dan latihan menunggu persetujuan.',
                        ],
                    ]],
                ]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Analisis profil dan susun rencana harian.');

        $this->assertStringContainsString(
            'Fokus latihan atau otot yang ingin dilatih apa, dan di mana lokasi latihannya?',
            $result['response'],
        );
        $this->assertSame([
            'get_user_biometrics_and_habits',
            'get_pending_work_tasks',
            'calculate_health_and_fatigue_metrics',
            'generate_budget_meal_plan',
            'draft_gym_schedule',
        ], $result['tools_called']);
        $this->assertTrue($result['refresh']);
        $assessment = $user->healthAssessments()->firstOrFail();
        $this->assertSame('26.53', $assessment->bmi_value);
        $this->assertSame('overweight', $assessment->bmi_status);
        $this->assertSame('7.50', $assessment->sleep_hours);
        $this->assertSame('12.50', $assessment->screen_hours);
        $this->assertSame(42, $assessment->fatigue_score);
        $this->assertDatabaseCount('meal_plans', 3);
        $this->assertLessThanOrEqual(
            50000,
            $user->mealPlans()->sum('estimated_cost'),
        );
        $this->assertDatabaseHas('gym_recommendations', [
            'user_id' => $user->id,
            'activity_category' => 'gym',
            'status' => 'pending',
        ]);
        $this->assertDatabaseCount('active_schedules', 0);
        $this->assertDatabaseHas('agent_logs', [
            'user_id' => $user->id,
            'trigger_source' => 'chat',
            'execution_status' => 'awaiting_approval',
        ]);
        Http::assertSent(function (Request $request): bool {
            $workTaskResult = collect($request['messages'])->first(
                fn (array $message): bool => ($message['role'] ?? null) === 'tool'
                    && ($message['tool_call_id'] ?? null) === 'call-work-tasks',
            );
            $workTaskData = $workTaskResult
                ? json_decode($workTaskResult['content'], true, flags: JSON_THROW_ON_ERROR)
                : [];

            return $request->url() === 'https://api.openai.com/v1/chat/completions'
                && count($request['tools']) === 8
                && collect($request['tools'])->contains(
                    fn (array $tool): bool => data_get($tool, 'function.name') === 'get_pending_work_tasks',
                )
                && count($workTaskData['tasks'] ?? []) === 1
                && ($workTaskData['tasks'][0]['title'] ?? null) === 'Integrasi Payment Gateway'
                && ($workTaskData['tasks'][0]['deadline_date'] ?? null) === '2026-12-17'
                && ($workTaskData['tasks'][0]['deadline_time'] ?? null) === '16:00'
                && ($workTaskData['total_pending_tasks'] ?? null) === 1
                && (float) ($workTaskData['total_estimated_hours'] ?? 0) === 3.0
                && ! array_key_exists('total_economic_value', $workTaskData)
                && ! array_key_exists('economic_value', $workTaskData['tasks'][0])
                && collect($request['messages'])->contains(
                    fn (array $message): bool => ($message['role'] ?? null) === 'tool'
                        && ($message['tool_call_id'] ?? null) === 'call-gym',
                );
        });
    }

    public function test_injects_the_authenticated_users_health_profile_into_the_system_prompt(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create(['name' => 'Raka Pratama']);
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
        $user->healthAssessments()->create([
            'bmi_value' => 26.53,
            'bmi_status' => 'overweight',
            'sleep_hours' => 7.5,
            'screen_hours' => 12.5,
            'fatigue_score' => 42,
            'meal_pattern_status' => 'regular',
            'recommended_calories' => 1884,
        ]);
        $user->workTasks()->create([
            'title' => 'Integrasi Payment Gateway',
            'estimated_hours' => 3.0,
            'economic_value' => 450000,
            'priority' => 'high',
            'deadline_time' => '16:00:00',
            'status' => 'pending',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Halo Raka, saya siap membantu.',
                    ],
                ]],
            ]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Halo VITA.');

        $this->assertSame('Halo Raka, saya siap membantu.', $result['response']);
        Http::assertSent(function (Request $request): bool {
            $systemMessage = collect($request['messages'])->firstWhere('role', 'system');
            $content = $systemMessage['content'] ?? '';
            $expectedContext = [
                '"nama":"Raka Pratama"',
                '"umur":29',
                '"bmi":"26.53"',
                '"status_berat_badan":"berat badan berlebih"',
                '"fatigue_score_terbaru":42',
                '"jam_bangun":"06:30"',
                '"jam_tidur":"23:00"',
                '"rentang_screen_time":{"mulai":"07:30","selesai":"20:00"}',
                '"jam_makan":{"pagi":"08:00","siang":"12:30","malam":"19:00"}',
                '"budget_makan_harian":"Rp50.000"',
                '"target_kebugaran":"pemulihan burnout"',
                '"total_jam_kerja_pending":3',
                '"title":"Integrasi Payment Gateway"',
            ];

            return ! str_contains($content, 'total_nilai_ekonomi_pending_rupiah')
                && collect($expectedContext)->every(
                    fn (string $expected): bool => str_contains($content, $expected),
                );
        });
    }

    public function test_rejects_a_meal_plan_over_budget_without_persisting_it(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');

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
            'fitness_goal' => 'maintenance',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'tool_calls' => [
                                $this->toolCall('call-over-budget', 'generate_budget_meal_plan', [
                                    'meals' => [
                                        $this->meal('breakfast', 20000),
                                        $this->meal('lunch', 20000),
                                        $this->meal('dinner', 20000),
                                    ],
                                ]),
                            ],
                        ],
                    ]],
                ])
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Menu belum dibuat karena melewati batas anggaran.',
                        ],
                    ]],
                ]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Buat menu harian.');

        $this->assertSame('Menu belum dibuat karena melewati batas anggaran.', $result['response']);
        $this->assertFalse($result['refresh']);
        $this->assertDatabaseCount('meal_plans', 0);
        $this->assertDatabaseHas('agent_logs', [
            'user_id' => $user->id,
            'execution_status' => 'success',
        ]);
    }

    public function test_does_not_create_deep_work_draft_during_a_meal_slot(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');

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
        $task = $user->workTasks()->create([
            'title' => 'Integrasi Payment Gateway',
            'estimated_hours' => 3.0,
            'economic_value' => 450000,
            'priority' => 'high',
            'deadline_time' => '16:00:00',
            'status' => 'pending',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'tool_calls' => [
                                $this->toolCall('call-deep-work', 'draft_work_schedule', [
                                    'work_task_id' => $task->id,
                                    'day_of_week' => 'Tuesday',
                                    'start_time' => '12:45',
                                    'duration_minutes' => 60,
                                    'workout_type' => 'Fokus Integrasi Payment Gateway',
                                    'ai_reasoning' => 'Blok fokus untuk tugas prioritas tinggi.',
                                ]),
                            ],
                        ],
                    ]],
                ])
                ->push([
                    'choices' => [[
                        'message' => [
                            'role' => 'assistant',
                            'content' => 'Blok kerja belum dibuat karena berbenturan dengan waktu makan.',
                        ],
                    ]],
                ]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Jadwalkan deep work.');

        $this->assertFalse($result['refresh']);
        $this->assertDatabaseCount('gym_recommendations', 0);
        $this->assertDatabaseCount('active_schedules', 0);
        Http::assertSent(function (Request $request): bool {
            $toolResponse = collect($request['messages'])->first(
                fn (array $message): bool => ($message['role'] ?? null) === 'tool'
                    && ($message['tool_call_id'] ?? null) === 'call-deep-work',
            );
            $result = $toolResponse
                ? json_decode($toolResponse['content'], true, flags: JSON_THROW_ON_ERROR)
                : [];

            return isset($result['details']['start_time'])
                && str_contains($result['details']['start_time'][0], 'waktu makan');
        });
    }

    public function test_includes_the_local_indonesian_date_in_the_agent_context(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $this->travelTo('2026-12-15 13:46:00');

        $user = User::factory()->create();

        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Hari ini Selasa.',
                    ],
                ]],
            ]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Hari ini hari apa?');

        $this->assertSame('Hari ini Selasa.', $result['response']);
        Http::assertSent(fn (Request $request): bool => collect($request['messages'])->contains(
            fn (array $message): bool => ($message['role'] ?? null) === 'system'
                && str_contains($message['content'], 'Selasa, 15 Desember 2026 13:46')
                && str_contains($message['content'], 'Asia/Jakarta'),
        ));
    }

    public function test_separate_schedule_tools_create_owned_drafts_and_reject_conflicts(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $user->healthProfile()->create([
            'age' => 29, 'weight_kg' => 78.5, 'height_cm' => 172,
            'wake_time' => '06:30', 'sleep_time' => '23:00',
            'screen_start' => '07:30', 'screen_end' => '20:00',
            'breakfast_time' => '08:00', 'lunch_time' => '12:30', 'dinner_time' => '19:00',
            'daily_food_budget' => 50000, 'fitness_goal' => 'burnout_recovery',
        ]);
        $task = $user->workTasks()->create([
            'title' => 'Proyek API', 'estimated_hours' => 2, 'economic_value' => 300000,
            'priority' => 'high', 'status' => 'pending',
        ]);
        $foreignTask = User::factory()->create()->workTasks()->create([
            'title' => 'Tugas lain', 'estimated_hours' => 1, 'economic_value' => 100000,
            'priority' => 'low', 'status' => 'pending',
        ]);
        $args = [
            'day_of_week' => 'Tuesday', 'start_time' => '10:00', 'duration_minutes' => 60,
            'workout_type' => 'Fokus API', 'ai_reasoning' => 'Prioritas tinggi.',
        ];
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('work', 'draft_work_schedule', ['work_task_id' => $task->id, ...$args]),
                    $this->toolCall('other', 'draft_work_schedule', ['work_task_id' => $foreignTask->id, ...$args]),
                    $this->toolCall('collision', 'draft_gym_schedule', [...$args, 'workout_type' => 'Gym bentrok']),
                    $this->toolCall('gym', 'draft_gym_schedule', [...$args, 'start_time' => '17:00', 'workout_type' => 'Gym']),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Draf menunggu persetujuan.']]]]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Seimbangkan jadwal saya.');

        $this->assertTrue($result['refresh']);
        $this->assertDatabaseHas('gym_recommendations', ['user_id' => $user->id, 'work_task_id' => $task->id, 'activity_category' => 'deep_work', 'status' => 'pending', 'ai_reasoning' => 'Prioritas tinggi.']);
        $this->assertDatabaseHas('gym_recommendations', ['user_id' => $user->id, 'activity_category' => 'gym', 'status' => 'pending', 'ai_reasoning' => 'Prioritas tinggi.']);
        $this->assertDatabaseCount('gym_recommendations', 2);
        $this->assertDatabaseCount('active_schedules', 0);
        $this->assertDatabaseHas('agent_logs', ['user_id' => $user->id, 'execution_status' => 'awaiting_approval']);
        Http::assertSent(function (Request $request): bool {
            $responses = collect($request['messages'])->where('role', 'tool')->keyBy('tool_call_id');

            return isset($responses['work'], $responses['other'], $responses['collision'])
                && json_decode($responses['work']['content'], true)['status'] === 'pending'
                && isset(json_decode($responses['other']['content'], true)['error'])
                && isset(json_decode($responses['collision']['content'], true)['error']);
        });
    }

    #[DataProvider('workDraftSources')]
    public function test_direct_work_draft_uses_defaults_via_agent_endpoint(string $source): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $this->createWorkScheduleProfile($user);
        $this->fakeWorkDraftCalls([
            $this->toolCall('draft', 'draft_work_schedule', [
                'title' => 'Live Coding Matkul Alpro', 'day_of_week' => 'Kamis', 'start_time' => '10:30',
                'ai_reasoning' => 'Waktu fokus untuk kuliah.',
            ]),
        ]);

        $this->actingAs($user)->postJson(route('agent.interact'), [
            'prompt' => 'Kamis jam 10.30 ada live coding matkul alpro.', 'trigger_source' => $source,
        ])->assertOk()->assertJsonPath('refresh', true);

        $task = $user->workTasks()->sole();
        $this->assertSame('1.5', $task->estimated_hours);
        $this->assertSame(0, $task->economic_value);
        $this->assertSame('high', $task->priority);
        $this->assertSame('pending', $task->status);
        $this->assertDatabaseHas('gym_recommendations', [
            'user_id' => $user->id, 'work_task_id' => $task->id, 'workout_type' => 'Live Coding Matkul Alpro',
            'day_of_week' => 'Thursday', 'start_time' => '10:30:00', 'duration_minutes' => 90,
            'activity_category' => 'deep_work', 'status' => 'pending', 'projected_economic_value' => null,
        ]);
        $this->assertDatabaseCount('active_schedules', 0);
        $this->assertDatabaseHas('agent_logs', ['user_id' => $user->id, 'trigger_source' => $source, 'execution_status' => 'awaiting_approval']);
        Http::assertSent(function (Request $request): bool {
            $message = collect($request['messages'])->first(fn (array $message): bool => ($message['tool_call_id'] ?? null) === 'draft');
            $result = $message ? json_decode($message['content'], true) : [];

            $tool = collect($request['tools'])->first(fn (array $tool): bool => $tool['function']['name'] === 'draft_work_schedule');

            return ($result['defaults_used'] ?? null) === ['durasi 90 menit', 'prioritas tinggi']
                && ! isset($tool['function']['parameters']['properties']['economic_value']);
        });
    }

    public static function workDraftSources(): array
    {
        return ['chat' => ['chat'], 'voice' => ['voice']];
    }

    public function test_direct_work_draft_uses_explicit_values_and_reuses_owned_pending_task(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $this->createWorkScheduleProfile($user);
        $existing = $user->workTasks()->create([
            'title' => 'Tugas API', 'estimated_hours' => 2, 'economic_value' => 300000,
            'priority' => 'medium', 'status' => 'pending',
        ]);
        User::factory()->create()->workTasks()->create([
            'title' => 'Tugas API', 'estimated_hours' => 1, 'economic_value' => 999,
            'priority' => 'low', 'status' => 'pending',
        ]);
        $this->fakeWorkDraftCalls([
            $this->toolCall('new', 'draft_work_schedule', [
                'title' => 'Sesi Coding', 'day_of_week' => 'Monday', 'start_time' => '10:00',
                'duration_minutes' => 75, 'priority' => 'low', 'ai_reasoning' => 'Sesi fokus.',
            ]),
            $this->toolCall('existing', 'draft_work_schedule', [
                'title' => 'Tugas API', 'day_of_week' => 'Tuesday', 'start_time' => '10:00',
                'duration_minutes' => 60, 'ai_reasoning' => 'Kerjakan tugas.',
            ]),
        ]);

        $this->actingAs($user)->postJson(route('agent.interact'), ['prompt' => 'Susun tugas saya.'])
            ->assertOk()->assertJsonPath('refresh', true);

        $this->assertDatabaseHas('work_tasks', [
            'user_id' => $user->id, 'title' => 'Sesi Coding', 'estimated_hours' => 1.3,
            'economic_value' => 0, 'priority' => 'low', 'status' => 'pending',
        ]);
        $this->assertSame(2, $user->workTasks()->count());
        $this->assertDatabaseHas('gym_recommendations', [
            'user_id' => $user->id, 'workout_type' => 'Sesi Coding', 'duration_minutes' => 75,
            'projected_economic_value' => null, 'status' => 'pending',
        ]);
        $this->assertDatabaseHas('gym_recommendations', [
            'user_id' => $user->id, 'work_task_id' => $existing->id, 'projected_economic_value' => null,
        ]);
        $this->assertSame(300000, $existing->fresh()->economic_value);
    }

    public function test_direct_work_draft_rejects_ambiguous_tasks_and_rolls_back_conflicts_and_invalid_input(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $this->createWorkScheduleProfile($user);
        for ($i = 0; $i < 2; $i++) {
            $user->workTasks()->create([
                'title' => 'Tugas Kembar', 'estimated_hours' => 1, 'economic_value' => 100000,
                'priority' => 'high', 'status' => 'pending',
            ]);
        }
        $user->activeSchedules()->create([
            'title' => 'Jadwal aktif', 'day_of_week' => 'Thursday', 'start_time' => '16:00',
            'duration_minutes' => 60, 'category' => 'deep_work',
        ]);
        $args = ['day_of_week' => 'Kamis', 'start_time' => '10:30', 'ai_reasoning' => 'Waktu fokus.'];
        $this->fakeWorkDraftCalls([
            $this->toolCall('ambiguous', 'draft_work_schedule', [...$args, 'title' => 'Tugas Kembar']),
            $this->toolCall('conflict', 'draft_work_schedule', [...$args, 'title' => 'Bentrok makan', 'start_time' => '12:30']),
            $this->toolCall('active', 'draft_work_schedule', [...$args, 'title' => 'Bentrok jadwal', 'start_time' => '16:00']),
            $this->toolCall('bad-duration', 'draft_work_schedule', [...$args, 'title' => 'Durasi salah', 'duration_minutes' => 181]),
            $this->toolCall('missing-title', 'draft_work_schedule', $args),
            $this->toolCall('bad-time', 'draft_work_schedule', [...$args, 'title' => 'Jam salah', 'start_time' => '25:30']),
            $this->toolCall('work-no-reason', 'draft_work_schedule', ['day_of_week' => 'Kamis', 'start_time' => '10:30', 'title' => 'Tanpa alasan']),
            $this->toolCall('gym-no-reason', 'draft_gym_schedule', ['day_of_week' => 'Thursday', 'start_time' => '10:30', 'duration_minutes' => 30, 'workout_type' => 'Olahraga']),
        ]);

        $this->actingAs($user)->postJson(route('agent.interact'), ['prompt' => 'Susun tugas saya.'])
            ->assertOk()->assertJsonPath('refresh', false);

        $this->assertSame(2, $user->workTasks()->count());
        $this->assertDatabaseCount('gym_recommendations', 0);
        Http::assertSent(function (Request $request): bool {
            $responses = collect($request['messages'])->where('role', 'tool')->keyBy('tool_call_id');

            return isset($responses['ambiguous'], $responses['conflict'], $responses['active'], $responses['bad-duration'], $responses['missing-title'], $responses['bad-time'])
                && isset(json_decode($responses['ambiguous']['content'], true)['details']['title'])
                && isset(json_decode($responses['conflict']['content'], true)['details']['start_time'])
                && isset(json_decode($responses['active']['content'], true)['details']['start_time'])
                && isset(json_decode($responses['bad-duration']['content'], true)['details']['duration_minutes'])
                && isset(json_decode($responses['missing-title']['content'], true)['details']['title'])
                && isset(json_decode($responses['bad-time']['content'], true)['details']['start_time'])
                && isset(json_decode($responses['work-no-reason']['content'], true)['details']['ai_reasoning'])
                && isset(json_decode($responses['gym-no-reason']['content'], true)['details']['ai_reasoning']);
        });
    }

    public function test_direct_work_draft_without_a_profile_does_not_leave_an_orphan_task(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $this->fakeWorkDraftCalls([
            $this->toolCall('draft', 'draft_work_schedule', [
                'title' => 'Sesi Coding', 'day_of_week' => 'Thursday', 'start_time' => '10:30',
                'ai_reasoning' => 'Waktu fokus.',
            ]),
        ]);

        $this->actingAs($user)->postJson(route('agent.interact'), ['prompt' => 'Susun tugas saya.'])
            ->assertOk()->assertJsonPath('refresh', false);

        $this->assertDatabaseCount('work_tasks', 0);
        $this->assertDatabaseCount('gym_recommendations', 0);
    }

    public function test_draft_requires_profile_to_check_meal_and_rest_times(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('gym', 'draft_gym_schedule', [
                        'day_of_week' => 'Tuesday', 'start_time' => '17:00', 'duration_minutes' => 30,
                        'workout_type' => 'Gym', 'ai_reasoning' => 'Bergerak setelah bekerja.',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Lengkapi profil terlebih dahulu.']]]]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Susun jadwal olahraga.');

        $this->assertFalse($result['refresh']);
        $this->assertDatabaseCount('gym_recommendations', 0);
        Http::assertSent(function (Request $request): bool {
            $tool = collect($request['messages'])->firstWhere('tool_call_id', 'gym');
            $content = $tool ? json_decode($tool['content'], true) : [];

            return str_contains($content['details']['profile'][0] ?? '', 'Lengkapi profil');
        });
    }

    public function test_sport_updates_reject_fabricated_details_other_users_and_non_pending_drafts(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $draft = $user->gymRecommendations()->create([
            'day_of_week' => 'Tuesday', 'start_time' => '17:00', 'duration_minutes' => 30,
            'workout_type' => 'Gym', 'ai_reasoning' => 'Setelah bekerja.', 'status' => 'pending',
        ]);
        $approved = $user->gymRecommendations()->create([
            'day_of_week' => 'Friday', 'start_time' => '17:00', 'duration_minutes' => 30,
            'workout_type' => 'Gym', 'ai_reasoning' => 'Setelah bekerja.', 'status' => 'approved',
        ]);
        $foreign = User::factory()->create()->gymRecommendations()->create([
            'day_of_week' => 'Tuesday', 'start_time' => '17:00', 'duration_minutes' => 30,
            'workout_type' => 'Gym', 'ai_reasoning' => 'Setelah bekerja.', 'status' => 'pending',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('invented', 'update_pending_schedule', ['recommendation_id' => $draft->id, 'location' => 'Gym Khayalan']),
                    $this->toolCall('foreign', 'update_pending_schedule', ['recommendation_id' => $foreign->id, 'focus_area' => 'Back']),
                    $this->toolCall('approved', 'update_pending_schedule', ['recommendation_id' => $approved->id, 'focus_area' => 'Back']),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Tidak dapat memperbarui draf tersebut.']]]]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Fokus Back.');

        $this->assertFalse($result['refresh']);
        $this->assertNull($draft->fresh()->location);
        $this->assertNull($foreign->fresh()->focus_area);
        $this->assertNull($approved->fresh()->focus_area);
        Http::assertSent(function (Request $request): bool {
            $responses = collect($request['messages'])->where('role', 'tool')->keyBy('tool_call_id');

            return isset($responses['invented'], $responses['foreign'], $responses['approved'])
                && isset(json_decode($responses['invented']['content'], true)['details']['location'])
                && isset(json_decode($responses['foreign']['content'], true)['details']['recommendation_id'])
                && isset(json_decode($responses['approved']['content'], true)['details']['recommendation_id']);
        });
    }

    public function test_running_draft_uses_only_details_from_the_user(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $user->healthProfile()->create([
            'age' => 29, 'weight_kg' => 78.5, 'height_cm' => 172,
            'wake_time' => '06:30', 'sleep_time' => '23:00',
            'screen_start' => '07:30', 'screen_end' => '20:00',
            'breakfast_time' => '08:00', 'lunch_time' => '12:30', 'dinner_time' => '19:00',
            'daily_food_budget' => 50000, 'fitness_goal' => 'burnout_recovery',
        ]);
        $arguments = [
            'day_of_week' => 'Tuesday', 'start_time' => '17:00', 'duration_minutes' => 30,
            'workout_type' => 'Lari (Running)', 'ai_reasoning' => 'Setelah bekerja.',
        ];
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('invented', 'draft_gym_schedule', [...$arguments, 'location' => 'Taman Khayalan']),
                    $this->toolCall('running', 'draft_gym_schedule', [...$arguments, 'location' => 'Taman Kota']),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Draf dibuat.']]]]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Jadwalkan lari Selasa jam 17:00 di Taman Kota.');

        $this->assertStringContainsString('Draf lengkap siap ditinjau di Pusat Persetujuan.', $result['response']);
        $this->assertStringNotContainsString('Fokus latihan', $result['response']);
        $this->assertDatabaseCount('gym_recommendations', 1);
        $this->assertDatabaseHas('gym_recommendations', ['user_id' => $user->id, 'location' => 'Taman Kota', 'focus_area' => null]);
        Http::assertSent(function (Request $request): bool {
            $tool = collect($request['messages'])->firstWhere('tool_call_id', 'invented');

            return $tool && isset(json_decode($tool['content'], true)['details']['location']);
        });
    }

    public function test_agent_updates_the_same_pending_draft_with_rescheduled_fields(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $draft = $user->gymRecommendations()->create([
            'day_of_week' => 'Tuesday', 'start_time' => '17:00', 'duration_minutes' => 30,
            'workout_type' => 'Gym', 'ai_reasoning' => 'Semula.', 'status' => 'pending',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('read', 'get_all_user_schedules', []),
                    $this->toolCall('update', 'reschedule_or_update_activity', [
                        'recommendation_id' => $draft->id, 'new_day_of_week' => 'Friday',
                        'new_start_time' => '16:00', 'new_duration_minutes' => 45,
                        'focus_area' => 'Back', 'location' => 'Gym Kampus', 'updated_reasoning' => 'Waktu baru.',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Draf diperbarui.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Pindahkan Jumat pukul 16.00 selama 45 menit, fokus Back di Gym Kampus.');

        $this->assertDatabaseCount('gym_recommendations', 1);
        $this->assertDatabaseHas('gym_recommendations', [
            'id' => $draft->id, 'status' => 'pending', 'day_of_week' => 'Friday',
            'duration_minutes' => 45, 'focus_area' => 'Back', 'location' => 'Gym Kampus',
            'ai_reasoning' => 'Waktu baru.',
        ]);
        $this->assertSame('16:00', substr($draft->fresh()->start_time, 0, 5));
        $this->assertDatabaseCount('active_schedules', 0);
        $this->assertDatabaseHas('agent_logs', ['user_id' => $user->id, 'execution_status' => 'awaiting_approval']);
    }

    public function test_active_sport_revision_is_applied_immediately_without_a_new_draft(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $active = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym', 'focus_area' => 'Legs', 'location' => 'Gym Lama',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('read', 'get_all_user_schedules', []),
                    $this->toolCall('update', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'day_of_week' => 'Friday', 'start_time' => '16:00',
                        'focus_area' => 'Back', 'location' => 'Gym Kampus',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Jadwal diperbarui.']]]]),
        ]);

        $result = app(VitaAgentService::class)->interact($user, 'Pindahkan jadwal ke Jumat 16:00, fokus Back di Gym Kampus.');

        $this->assertTrue($result['refresh']);
        $this->assertTrue($result['active_schedule_updated']);
        $this->assertFalse($result['sport_draft_interaction']);
        $this->assertDatabaseCount('gym_recommendations', 0);
        $this->assertDatabaseCount('active_schedules', 1);
        $this->assertDatabaseHas('active_schedules', [
            'id' => $active->id, 'day_of_week' => 'Friday',
            'focus_area' => 'Back', 'location' => 'Gym Kampus',
        ]);
        $this->assertSame('16:00', substr($active->fresh()->start_time, 0, 5));
        $this->assertDatabaseHas('agent_logs', ['user_id' => $user->id, 'execution_status' => 'success']);
        Http::assertSent(function (Request $request): bool {
            $response = collect($request['messages'])->firstWhere('tool_call_id', 'update');

            return $response !== null && json_decode($response['content'], true)['status'] === 'active';
        });
    }

    public function test_active_revision_preserves_completion_for_details_and_resets_it_for_time_changes(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $completedAt = now()->startOfWeek()->addDay();
        $active = $user->activeSchedules()->create([
            'title' => 'Istirahat mata', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 5, 'category' => 'eye_break', 'is_completed' => true,
            'completed_at' => $completedAt,
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('detail', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'workout_type' => 'Istirahat layar',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Nama diubah.']]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('time', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'start_time' => '17:05',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Waktu diubah.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Ubah nama menjadi Istirahat layar.');
        $this->assertDatabaseHas('active_schedules', ['id' => $active->id, 'title' => 'Istirahat layar', 'is_completed' => true]);
        $this->assertSame($completedAt->toDateTimeString(), $active->fresh()->completed_at->toDateTimeString());

        app(VitaAgentService::class)->interact($user, 'Ubah waktunya menjadi 17:05.');
        $this->assertDatabaseHas('active_schedules', ['id' => $active->id, 'is_completed' => false, 'completed_at' => null]);
        $this->assertSame('17:05', substr($active->fresh()->start_time, 0, 5));
        $this->assertDatabaseCount('gym_recommendations', 0);
        Http::assertSentCount(4);
    }

    public function test_legacy_revision_draft_does_not_overwrite_an_active_schedule(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $active = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        $draft = $user->gymRecommendations()->create([
            'day_of_week' => 'Friday', 'start_time' => '17:00', 'duration_minutes' => 30,
            'workout_type' => 'Gym', 'ai_reasoning' => 'Perubahan lama.', 'status' => 'pending',
            'is_revision' => true, 'replaces_active_schedule_id' => $active->id,
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('draft', 'reschedule_or_update_activity', ['recommendation_id' => $draft->id, 'day_of_week' => 'Sunday']),
                    $this->toolCall('active', 'reschedule_or_update_activity', ['active_schedule_id' => $active->id, 'day_of_week' => 'Sunday']),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Tolak draf perubahan lama dahulu.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Pindahkan jadwal ke Minggu.');

        $this->assertDatabaseHas('gym_recommendations', ['id' => $draft->id, 'status' => 'pending', 'day_of_week' => 'Friday']);
        $this->assertDatabaseHas('active_schedules', ['id' => $active->id, 'day_of_week' => 'Tuesday']);
        Http::assertSent(function (Request $request): bool {
            $responses = collect($request['messages'])->where('role', 'tool')->keyBy('tool_call_id');

            return isset($responses['draft'], $responses['active'])
                && isset(json_decode($responses['draft']['content'], true)['details']['recommendation_id'])
                && isset(json_decode($responses['active']['content'], true)['details']['active_schedule_id']);
        });
    }

    public function test_schedule_listing_and_revision_are_isolated_by_user(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $other = User::factory()->create();
        $user->activeSchedules()->create([
            'title' => 'Milik saya', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        $foreign = $other->activeSchedules()->create([
            'title' => 'Milik orang lain', 'day_of_week' => 'Friday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('read', 'get_all_user_schedules', []),
                    $this->toolCall('foreign', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $foreign->id, 'new_start_time' => '16:00',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Jadwal tidak ditemukan.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Ubah ke jam 16:00.');

        $this->assertDatabaseCount('gym_recommendations', 0);
        Http::assertSent(function (Request $request): bool {
            $responses = collect($request['messages'])->where('role', 'tool')->keyBy('tool_call_id');
            if (! isset($responses['read'], $responses['foreign'])) {
                return false;
            }
            $list = json_decode($responses['read']['content'], true);
            $failure = json_decode($responses['foreign']['content'], true);

            return count($list['active_schedules']) === 1
                && $list['active_schedules'][0]['title'] === 'Milik saya'
                && isset($failure['error']);
        });
    }

    public function test_agent_uses_owned_history_as_context_and_finished_slots_are_available(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $other = User::factory()->create();
        $user->healthProfile()->create([
            'age' => 29, 'weight_kg' => 78.5, 'height_cm' => 172,
            'wake_time' => '06:30', 'sleep_time' => '23:00',
            'screen_start' => '07:30', 'screen_end' => '20:00',
            'breakfast_time' => '08:00', 'lunch_time' => '12:30', 'dinner_time' => '19:00',
            'daily_food_budget' => 50000, 'fitness_goal' => 'maintenance',
        ]);
        $finished = $user->activeSchedules()->create([
            'title' => 'Latihan lama', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym', 'is_completed' => true,
            'completed_at' => now()->subWeek(), 'health_note' => 'Pegal setelah latihan',
        ]);
        $user->activeSchedules()->create([
            'title' => 'Fokus selesai', 'day_of_week' => 'Monday', 'start_time' => '10:00',
            'duration_minutes' => 60, 'category' => 'deep_work', 'is_completed' => true, 'completed_at' => now(),
        ]);
        $other->activeSchedules()->create([
            'title' => 'Latihan rahasia', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym', 'is_completed' => true,
            'completed_at' => now(), 'health_note' => 'Catatan pengguna lain',
        ]);
        $user->healthAssessments()->create([
            'bmi_value' => 24, 'bmi_status' => 'normal', 'sleep_hours' => 7,
            'screen_hours' => 8, 'fatigue_score' => 42, 'meal_pattern_status' => 'regular',
            'recommended_calories' => 2000,
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('read', 'get_all_user_schedules', []),
                    $this->toolCall('update', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $finished->id, 'new_start_time' => '16:00',
                    ]),
                    $this->toolCall('draft', 'draft_gym_schedule', [
                        'day_of_week' => 'Tuesday', 'start_time' => '17:00',
                        'duration_minutes' => 30, 'workout_type' => 'Latihan baru', 'ai_reasoning' => 'Sesi baru.',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Draf dibuat.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Buat sesi baru.');

        $this->assertDatabaseHas('gym_recommendations', ['user_id' => $user->id, 'workout_type' => 'Latihan baru', 'status' => 'pending']);
        $this->assertSame('17:00', substr($finished->fresh()->start_time, 0, 5));
        Http::assertSent(function (Request $request): bool {
            $system = $request['messages'][0]['content'];
            $responses = collect($request['messages'])->where('role', 'tool')->keyBy('tool_call_id');
            if (! isset($responses['read'], $responses['update'])) {
                return false;
            }

            return str_contains($system, 'Pegal setelah latihan')
                && str_contains($system, 'Fokus selesai')
                && str_contains($system, '"riwayat_penilaian_kesehatan_terbaru"')
                && str_contains($system, '"fatigue_score":42')
                && ! str_contains($system, 'Catatan pengguna lain')
                && ! str_contains($system, 'Latihan rahasia')
                && json_decode($responses['read']['content'], true)['active_schedules'] === []
                && isset(json_decode($responses['update']['content'], true)['error']);
        });
    }

    public function test_meal_reminder_revision_supports_short_durations_and_meal_times(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $user->healthProfile()->create([
            'age' => 29, 'weight_kg' => 78.5, 'height_cm' => 172,
            'wake_time' => '06:30', 'sleep_time' => '23:00',
            'screen_start' => '07:30', 'screen_end' => '20:00',
            'breakfast_time' => '08:00', 'lunch_time' => '12:30', 'dinner_time' => '19:00',
            'daily_food_budget' => 50000, 'fitness_goal' => 'burnout_recovery',
        ]);
        $active = $user->activeSchedules()->create([
            'title' => 'Pengingat makan', 'day_of_week' => 'Tuesday', 'start_time' => '12:30',
            'duration_minutes' => 5, 'category' => 'meal_reminder',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('read', 'get_all_user_schedules', []),
                    $this->toolCall('update', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'start_time' => '12:35', 'duration_minutes' => 5,
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Jadwal diperbarui.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Ubah pengingat makan menjadi pukul 12:35 selama 5 menit.');

        $this->assertDatabaseCount('gym_recommendations', 0);
        $this->assertDatabaseCount('active_schedules', 1);
        $this->assertSame('12:35', substr($active->fresh()->start_time, 0, 5));
        $this->assertSame('meal_reminder', $active->fresh()->category);
    }

    public function test_conflicting_revisions_are_rejected_and_subsequent_updates_apply_directly(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $active = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        $user->activeSchedules()->create([
            'title' => 'Kerja', 'day_of_week' => 'Friday', 'start_time' => '16:00',
            'duration_minutes' => 60, 'category' => 'deep_work',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('read', 'get_all_user_schedules', []),
                    $this->toolCall('conflict', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'day_of_week' => 'Friday', 'start_time' => '16:15',
                    ]),
                    $this->toolCall('valid', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'day_of_week' => 'Thursday',
                    ]),
                    $this->toolCall('duplicate', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'day_of_week' => 'Saturday',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Jadwal diperbarui.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Pindahkan jadwal gym.');

        $this->assertDatabaseCount('gym_recommendations', 0);
        $this->assertSame('Saturday', $active->fresh()->day_of_week);
        Http::assertSent(function (Request $request): bool {
            $responses = collect($request['messages'])->where('role', 'tool')->keyBy('tool_call_id');

            return isset($responses['conflict'], $responses['duplicate'])
                && isset(json_decode($responses['conflict']['content'], true)['details']['start_time'])
                && json_decode($responses['duplicate']['content'], true)['status'] === 'active';
        });
    }

    public function test_deleted_revision_target_cannot_be_approved_as_a_new_schedule(): void
    {
        $user = User::factory()->create();
        $active = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        $draft = $user->gymRecommendations()->create([
            'day_of_week' => 'Friday', 'start_time' => '17:00', 'duration_minutes' => 30,
            'workout_type' => 'Gym', 'ai_reasoning' => 'Perubahan jadwal.', 'status' => 'pending',
            'is_revision' => true, 'replaces_active_schedule_id' => $active->id,
        ]);
        $active->delete();

        $this->actingAs($user)->post(route('gym-approvals.approve', $draft))
            ->assertRedirect()->assertSessionHasErrors('recommendation');

        $this->assertDatabaseHas('gym_recommendations', ['id' => $draft->id, 'status' => 'pending']);
        $this->assertDatabaseCount('active_schedules', 0);
    }

    public function test_rejected_revision_keeps_the_existing_schedule(): void
    {
        $user = User::factory()->create();
        $active = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        $draft = $user->gymRecommendations()->create([
            'day_of_week' => 'Friday', 'start_time' => '17:00', 'duration_minutes' => 30,
            'workout_type' => 'Gym', 'ai_reasoning' => 'Perubahan jadwal.', 'status' => 'pending',
            'is_revision' => true, 'replaces_active_schedule_id' => $active->id,
        ]);

        $this->actingAs($user)->post(route('gym-approvals.reject', $draft))->assertRedirect();

        $this->assertDatabaseHas('gym_recommendations', ['id' => $draft->id, 'status' => 'rejected']);
        $this->assertDatabaseHas('active_schedules', ['id' => $active->id, 'day_of_week' => 'Tuesday']);
        $this->assertDatabaseCount('active_schedules', 1);
    }

    public function test_approval_rechecks_conflicts_before_replacing_an_active_schedule(): void
    {
        $user = User::factory()->create();
        $active = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym',
        ]);
        $draft = $user->gymRecommendations()->create([
            'day_of_week' => 'Friday', 'start_time' => '16:00', 'duration_minutes' => 30,
            'workout_type' => 'Gym', 'ai_reasoning' => 'Perubahan jadwal.', 'status' => 'pending',
            'is_revision' => true, 'replaces_active_schedule_id' => $active->id,
        ]);
        $user->activeSchedules()->create([
            'title' => 'Kerja baru', 'day_of_week' => 'Friday', 'start_time' => '16:00',
            'duration_minutes' => 60, 'category' => 'deep_work',
        ]);

        $this->actingAs($user)->post(route('gym-approvals.approve', $draft))
            ->assertRedirect()->assertSessionHasErrors('start_time');

        $this->assertDatabaseHas('gym_recommendations', ['id' => $draft->id, 'status' => 'pending']);
        $this->assertDatabaseHas('active_schedules', ['id' => $active->id, 'day_of_week' => 'Tuesday']);
        $this->assertDatabaseCount('active_schedules', 2);
    }

    public function test_legacy_revision_cannot_change_a_finished_schedule(): void
    {
        $user = User::factory()->create();
        $completedAt = now()->startOfWeek()->addDay();
        $active = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 30, 'category' => 'gym', 'is_completed' => true,
            'completed_at' => $completedAt,
        ]);
        $draft = $user->gymRecommendations()->create([
            'day_of_week' => 'Tuesday', 'start_time' => '17:00', 'duration_minutes' => 30,
            'workout_type' => 'Gym', 'location' => 'Gym Kampus', 'ai_reasoning' => 'Perubahan lokasi.',
            'status' => 'pending', 'is_revision' => true, 'replaces_active_schedule_id' => $active->id,
        ]);

        $this->actingAs($user)->post(route('gym-approvals.approve', $draft))->assertRedirect()->assertSessionHasErrors('recommendation');

        $this->assertDatabaseHas('active_schedules', ['id' => $active->id, 'is_completed' => true, 'location' => null]);
        $this->assertSame($completedAt->toDateTimeString(), $active->fresh()->completed_at->toDateTimeString());
    }

    public function test_work_revision_retains_its_task_and_project_value(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $task = $user->workTasks()->create([
            'title' => 'Proyek API', 'estimated_hours' => 2, 'economic_value' => 300000,
            'priority' => 'high', 'status' => 'pending',
        ]);
        $source = $user->gymRecommendations()->create([
            'day_of_week' => 'Tuesday', 'start_time' => '10:00', 'duration_minutes' => 60,
            'workout_type' => 'Fokus API', 'activity_category' => 'deep_work', 'work_task_id' => $task->id,
            'ai_reasoning' => 'Tugas prioritas.', 'status' => 'approved',
        ]);
        $active = $user->activeSchedules()->create([
            'gym_recommendation_id' => $source->id, 'title' => 'Fokus API', 'day_of_week' => 'Tuesday',
            'start_time' => '10:00', 'duration_minutes' => 60, 'category' => 'deep_work',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('read', 'get_all_user_schedules', []),
                    $this->toolCall('update', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'new_day_of_week' => 'Thursday',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Jadwal diperbarui.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Pindahkan pekerjaan ke Kamis.');
        $this->assertSame($source->id, $active->fresh()->gym_recommendation_id);
        $this->assertSame($task->id, $source->fresh()->work_task_id);
        $this->assertDatabaseCount('gym_recommendations', 1);
        $this->assertSame(150000, $active->fresh()->estimatedWorkValue());
        $this->assertDatabaseCount('active_schedules', 1);
        $this->assertDatabaseHas('active_schedules', ['id' => $active->id, 'day_of_week' => 'Thursday', 'category' => 'deep_work']);
    }

    public function test_new_sport_draft_accepts_schedule_aliases_and_explicit_details(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $user->healthProfile()->create([
            'age' => 29, 'weight_kg' => 78.5, 'height_cm' => 172,
            'wake_time' => '06:30', 'sleep_time' => '23:00',
            'screen_start' => '07:30', 'screen_end' => '20:00',
            'breakfast_time' => '08:00', 'lunch_time' => '12:30', 'dinner_time' => '19:00',
            'daily_food_budget' => 50000, 'fitness_goal' => 'burnout_recovery',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('read', 'get_all_user_schedules', []),
                    $this->toolCall('draft', 'draft_gym_schedule', [
                        'new_day_of_week' => 'Tuesday', 'new_start_time' => '17:00', 'new_duration_minutes' => 30,
                        'workout_type' => 'Gym', 'focus_area' => 'Back', 'location' => 'Gym Kampus',
                        'updated_reasoning' => 'Setelah bekerja.',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Draf menunggu persetujuan.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Gym Selasa pukul 17:00, fokus Back di Gym Kampus.');

        $this->assertDatabaseHas('gym_recommendations', [
            'user_id' => $user->id, 'status' => 'pending', 'day_of_week' => 'Tuesday',
            'focus_area' => 'Back', 'location' => 'Gym Kampus', 'ai_reasoning' => 'Setelah bekerja.',
        ]);
    }

    public function test_revision_can_overlap_its_own_original_time_slot(): void
    {
        Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');
        $user = User::factory()->create();
        $active = $user->activeSchedules()->create([
            'title' => 'Gym', 'day_of_week' => 'Tuesday', 'start_time' => '17:00',
            'duration_minutes' => 60, 'category' => 'gym',
        ]);
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => [
                    $this->toolCall('read', 'get_all_user_schedules', []),
                    $this->toolCall('update', 'reschedule_or_update_activity', [
                        'active_schedule_id' => $active->id, 'start_time' => '17:15',
                    ]),
                ]]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Jadwal diperbarui.']]]]),
        ]);

        app(VitaAgentService::class)->interact($user, 'Pindahkan jadwal gym menjadi pukul 17:15.');
        $this->assertDatabaseCount('gym_recommendations', 0);
        $this->assertDatabaseCount('active_schedules', 1);
        $this->assertSame('17:15', substr($active->fresh()->start_time, 0, 5));
    }

    private function createWorkScheduleProfile(User $user): void
    {
        $user->healthProfile()->create([
            'age' => 29, 'weight_kg' => 78.5, 'height_cm' => 172,
            'wake_time' => '06:30', 'sleep_time' => '23:00', 'screen_start' => '07:30', 'screen_end' => '20:00',
            'breakfast_time' => '08:00', 'lunch_time' => '12:30', 'dinner_time' => '19:00',
            'daily_food_budget' => 50000, 'fitness_goal' => 'burnout_recovery',
        ]);
    }

    /** @param list<array<string, mixed>> $calls */
    private function fakeWorkDraftCalls(array $calls): void
    {
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['role' => 'assistant', 'tool_calls' => $calls]]]])
                ->push(['choices' => [['message' => ['role' => 'assistant', 'content' => 'Periksa hasil penyusunan.']]]]),
        ]);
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
    private function meal(string $type, int $cost): array
    {
        return [
            'meal_type' => $type,
            'menu_name' => ucfirst($type).' sehat',
            'calories' => 500,
            'estimated_cost' => $cost,
            'nutrition_notes' => 'Porsi seimbang.',
        ];
    }
}
