<?php

namespace Tests\Feature;

use App\Mail\EmailVerificationCodeMail;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_offers_login_and_registration_without_demo_entry_points(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Masuk ke Workspace VITA')
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertSee('href="#cara-kerja"', false)
            ->assertSee('id="cara-kerja"', false)
            ->assertDontSee('Masuk Instan (Akun Demo)');

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertRedirect(route('dashboard'));
    }

    public function test_login_page_has_credentials_and_registration_link_without_demo_entry_points(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee(route('register'), false)
            ->assertDontSee('Masuk Instan')
            ->assertDontSee('demo@vita-agent.id');

        $this->post('/demo-login')->assertNotFound();
        $this->post('/demo/reset')->assertNotFound();
        $this->assertSame([], User::query()->where('email', 'demo@vita-agent.id')->get()->all());
    }

    public function test_database_seeder_does_not_create_demo_accounts(): void
    {
        Artisan::call('db:seed', [
            '--class' => DatabaseSeeder::class,
            '--no-interaction' => true,
        ]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_page_only_requests_account_fields(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertDontSee('name="weight_kg"', false)
            ->assertDontSee('name="age"', false);
    }

    public function test_registration_requires_email_verification_before_authentication(): void
    {
        Mail::fake();

        $this->post(route('register.store'), [
            'name' => 'Nadia Putri',
            'email' => 'Nadia@Example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])->assertRedirect(route('email.verification.form'));

        $user = User::query()->where('email', 'nadia@example.test')->firstOrFail();
        $this->assertGuest();
        $this->assertNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secure-password', $user->password));
        $this->assertDatabaseHas('email_verification_codes', ['user_id' => $user->id]);
        $code = null;
        Mail::assertSent(EmailVerificationCodeMail::class, function (EmailVerificationCodeMail $mail) use (&$code, $user): bool {
            $code = $mail->code;

            return $mail->hasTo($user->email);
        });

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('email.verification.verify'), ['code' => $code])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_existing_pending_email_verification_can_still_be_completed(): void
    {
        Mail::fake();

        $this->beginLegacyVerification('<script>alert("xss")</script>');

        $user = User::query()->where('email', 'nadia@example.test')->firstOrFail();
        $code = null;

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'email_verified_at' => null,
        ]);
        $this->assertDatabaseHas('email_verification_codes', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('health_profiles', ['user_id' => $user->id]);

        Mail::assertSent(EmailVerificationCodeMail::class, function (EmailVerificationCodeMail $mail) use (&$code): bool {
            $code = $mail->code;
            $mail->assertHasSubject('Kode verifikasi akun VITA');
            $mail->assertSeeInHtml($code);
            $mail->assertSeeInHtml('<script>alert("xss")</script>');
            $this->assertStringNotContainsString('<script>alert("xss")</script>', $mail->render());
            $mail->assertTo('nadia@example.test');

            return true;
        });

        $this->get(route('email.verification.form'))
            ->assertOk()
            ->assertSee('Verifikasi email')
            ->assertSee('nadia@example.test');

        $wrongCode = $code === '000000' ? '000001' : '000000';
        $this->from(route('email.verification.form'))
            ->post(route('email.verification.verify'), ['code' => $wrongCode])
            ->assertRedirect(route('email.verification.form'))
            ->assertSessionHasErrors('code');

        $this->assertDatabaseHas('email_verification_codes', [
            'user_id' => $user->id,
            'attempts' => 1,
        ]);
        $this->assertGuest();

        $this->post(route('email.verification.verify'), ['code' => $code])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertDatabaseMissing('email_verification_codes', ['user_id' => $user->id]);
    }

    public function test_unverified_user_can_request_a_new_code_after_cooldown(): void
    {
        Mail::fake();

        $this->beginLegacyVerification();

        $this->travel(61)->seconds();
        $this->from(route('email.verification.form'))
            ->post(route('email.verification.resend'))
            ->assertRedirect(route('email.verification.form'))
            ->assertSessionHas('status', 'Kode verifikasi baru telah dikirim ke alamat email Anda.');

        $codes = [];
        Mail::assertSent(EmailVerificationCodeMail::class, function (EmailVerificationCodeMail $mail) use (&$codes): bool {
            $codes[] = $mail->code;

            return true;
        });
        $this->assertCount(2, $codes);
        $this->assertSame(
            true,
            Hash::check(
                $codes[1],
                DB::table('email_verification_codes')
                    ->where('user_id', User::query()->value('id'))
                    ->value('code_hash'),
            ),
        );

        $this->post(route('email.verification.verify'), ['code' => $codes[1]])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_verification_code_cannot_be_resent_during_cooldown(): void
    {
        Mail::fake();

        $this->beginLegacyVerification();

        $this->from(route('email.verification.form'))
            ->post(route('email.verification.resend'))
            ->assertRedirect(route('email.verification.form'))
            ->assertSessionHasErrors('code');

        Mail::assertSent(EmailVerificationCodeMail::class, 1);
    }

    public function test_five_incorrect_codes_block_verification_until_a_new_code_is_sent(): void
    {
        Mail::fake();

        $this->beginLegacyVerification();

        $code = null;
        Mail::assertSent(EmailVerificationCodeMail::class, function (EmailVerificationCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $wrongCode = $code === '000000' ? '000001' : '000000';
        foreach (range(1, 5) as $_) {
            $this->from(route('email.verification.form'))
                ->post(route('email.verification.verify'), ['code' => $wrongCode])
                ->assertRedirect(route('email.verification.form'))
                ->assertSessionHasErrors('code');
        }

        $user = User::query()->where('email', 'nadia@example.test')->firstOrFail();
        $this->assertDatabaseHas('email_verification_codes', [
            'user_id' => $user->id,
            'attempts' => 5,
        ]);

        $this->from(route('email.verification.form'))
            ->post(route('email.verification.verify'), ['code' => $code])
            ->assertRedirect(route('email.verification.form'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_expired_email_verification_code_cannot_authenticate_user(): void
    {
        Mail::fake();

        $this->beginLegacyVerification();

        $code = null;
        Mail::assertSent(EmailVerificationCodeMail::class, function (EmailVerificationCodeMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });
        $this->travel(11)->minutes();

        $this->from(route('email.verification.form'))
            ->post(route('email.verification.verify'), ['code' => $code])
            ->assertRedirect(route('email.verification.form'))
            ->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    public function test_login_sends_an_existing_unverified_user_to_email_verification(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create([
            'email' => 'unverified@example.test',
            'password' => 'secure-password',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secure-password',
        ])->assertRedirect(route('email.verification.form'));

        $this->assertGuest();
        $this->assertSame($user->id, session('email_verification_user_id'));
        Mail::assertSent(EmailVerificationCodeMail::class, fn (EmailVerificationCodeMail $mail): bool => $mail->hasTo($user->email));

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'secure-password',
        ])->assertRedirect(route('email.verification.form'));
        Mail::assertSent(EmailVerificationCodeMail::class, 1);
    }

    public function test_existing_unverified_session_must_verify_before_using_dashboard(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->get(route('dashboard'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertRedirect(route('email.verification.form'))
            ->assertSessionHas('email_verification_user_id', $user->id);

        $this->assertGuest();
        $this->get(route('email.verification.form'))->assertOk()->assertSee($user->email);
        $this->post(route('email.verification.resend'))->assertRedirect();
        Mail::assertSent(EmailVerificationCodeMail::class, fn (EmailVerificationCodeMail $mail): bool => $mail->hasTo($user->email));
    }

    public function test_existing_unverified_session_cannot_access_json_actions(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->postJson(route('agent.interact'), ['message' => 'Halo'])
            ->assertForbidden()
            ->assertJsonPath('verification_url', route('email.verification.form'));
        $this->assertGuest();
    }

    public function test_failed_verification_email_does_not_log_in_new_user(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new TransportException('Delivery failed'));

        $this->post(route('register.store'), [
            'name' => 'Nadia Putri',
            'email' => 'nadia@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])->assertRedirect(route('email.verification.form'))->assertSessionHas('error');

        $user = User::query()->where('email', 'nadia@example.test')->firstOrFail();
        $this->assertGuest();
        $this->assertDatabaseMissing('email_verification_codes', ['user_id' => $user->id]);
    }

    public function test_registration_rejects_duplicate_email_and_mismatched_passwords(): void
    {
        Mail::fake();
        User::factory()->create(['email' => 'Existing@example.test']);

        $this->from(route('register'))
            ->post(route('register.store'), [
                'name' => 'Nadia Putri',
                'email' => 'EXISTING@example.test',
                'password' => 'secure-password',
                'password_confirmation' => 'different-password',
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
        Mail::assertNothingSent();
    }

    public function test_dashboard_renders_today_metrics_meals_schedules_and_pending_badge(): void
    {
        $this->travelTo(now()->startOfWeek()->addDays(2)->setTime(12, 0));
        $user = $this->createReadyUser();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Menu Makan Hemat')
            ->assertSee('Sarapan seimbang')
            ->assertSee('Olahraga terjadwal')
            ->assertViewHas('pendingGymCount', 2)
            ->assertViewHas('setupProgress', 100)
            ->assertViewHas('setupComplete', true)
            ->assertDontSee('Checklist Persiapan');
    }

    public function test_profile_and_approval_pages_render_their_bootstrap_forms_and_audit_log(): void
    {
        $user = $this->createReadyUser();

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Profil & Kebiasaan')
            ->assertSee('Rentang screen time');

        $this->actingAs($user)
            ->get(route('approvals.index'))
            ->assertOk()
            ->assertSee('Pusat Persetujuan')
            ->assertSee('Agent Execution Log')
            ->assertSee('Sesi ringan ini dapat membantu mengurangi waktu duduk');
    }

    private function beginLegacyVerification(string $name = 'Nadia Putri'): void
    {
        $user = User::factory()->unverified()->create([
            'name' => $name,
            'email' => 'nadia@example.test',
        ]);

        $this->withSession(['email_verification_user_id' => $user->id])
            ->post(route('email.verification.resend'))
            ->assertRedirect();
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
        $user->gymRecommendations()->createMany([
            [
                'activity_category' => 'gym',
                'day_of_week' => 'Monday',
                'start_time' => '18:00',
                'duration_minutes' => 30,
                'workout_type' => 'Sesi ringan',
                'ai_reasoning' => 'Sesi ringan ini dapat membantu mengurangi waktu duduk.',
                'status' => 'pending',
            ],
            [
                'activity_category' => 'gym',
                'day_of_week' => 'Saturday',
                'start_time' => '09:00',
                'duration_minutes' => 40,
                'workout_type' => 'Latihan akhir pekan',
                'ai_reasoning' => 'Sesi akhir pekan.',
                'status' => 'pending',
            ],
        ]);

        return $user;
    }
}
