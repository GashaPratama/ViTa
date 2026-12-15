<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class PasswordResetOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_and_use_code_to_reset_password_once(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'nadia@example.test', 'name' => '<script>Nadia</script>']);

        $this->get(route('login'))->assertOk()->assertSee(route('password.request'), false);
        $this->get(route('password.request'))->assertOk()->assertSee('Kirim Kode Reset');
        $this->post(route('password.email'), ['email' => 'Nadia@Example.test'])
            ->assertRedirect(route('password.reset'))
            ->assertSessionHas('reset_email', $user->email);

        $code = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$code, $user): bool {
            $code = $mail->code;
            $mail->assertTo($user->email);
            $mail->assertSeeInHtml('15 menit');
            $mail->assertSeeInHtml($code);
            $this->assertStringNotContainsString('<script>Nadia</script>', $mail->render());

            return true;
        });
        $record = DB::table('password_reset_tokens')->where('email', $user->email)->first();
        $this->assertMatchesRegularExpression('/^[1-9][0-9]{5}$/', $code);
        $this->assertNotSame($code, $record->token);
        $this->assertTrue(Hash::check($code, $record->token));
        $this->get(route('password.reset'))->assertOk()->assertSee('Kirim Ulang Kode');

        $this->post(route('password.update'), [
            'code' => $code,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertRedirect(route('login'))->assertSessionHas('status');
        $this->get(route('login'))->assertSee('Kata sandi berhasil diubah.');

        $this->assertTrue(Hash::check('new-secure-password', $user->fresh()->password));
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->post(route('password.update'), [
            'code' => $code,
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertRedirect(route('password.request'));
        $this->withSession(['reset_email' => $user->email])
            ->from(route('password.reset'))->post(route('password.update'), [
                'code' => $code,
                'password' => 'another-password',
                'password_confirmation' => 'another-password',
            ])->assertSessionHasErrors('code');
    }

    public function test_expired_or_incorrect_code_cannot_change_password(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'nadia@example.test', 'password' => 'old-password']);
        $this->post(route('password.email'), ['email' => $user->email]);
        $code = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $this->from(route('password.reset'))->post(route('password.update'), [
            'code' => $code === '100000' ? '100001' : '100000',
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertSessionHasErrors('code');

        $this->travel(15)->minutes();
        $this->from(route('password.reset'))->post(route('password.update'), [
            'code' => $code,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_resend_has_cooldown_and_invalidates_previous_code(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'nadia@example.test']);
        $this->post(route('password.email'), ['email' => $user->email]);

        $this->from(route('password.reset'))->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.reset'))->assertSessionHasErrors('email');
        Mail::assertSent(ResetPasswordOtpMail::class, 1);

        $this->travel(61)->seconds();
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect(route('password.reset'));
        $codes = [];
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$codes): bool {
            $codes[] = $mail->code;

            return true;
        });
        $this->assertCount(2, $codes);
        $token = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
        $this->assertTrue(Hash::check($codes[1], $token));
        $this->assertFalse(Hash::check($codes[0], $token));
    }

    public function test_five_wrong_attempts_block_the_correct_code_even_after_resend(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'nadia@example.test', 'password' => 'old-password']);
        $this->post(route('password.email'), ['email' => $user->email]);
        $code = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });
        $wrongCode = $code === '100000' ? '100001' : '100000';
        foreach (range(1, 5) as $_) {
            $this->from(route('password.reset'))->post(route('password.update'), [
                'code' => $wrongCode,
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])->assertSessionHasErrors('code');
        }

        $this->travel(61)->seconds();
        $this->post(route('password.email'), ['email' => $user->email])->assertRedirect(route('password.reset'));
        $latestCode = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$latestCode): bool {
            $latestCode = $mail->code;

            return true;
        });
        $this->from(route('password.reset'))->post(route('password.update'), [
            'code' => $latestCode,
            'password' => 'new-secure-password',
            'password_confirmation' => 'new-secure-password',
        ])->assertSessionHasErrors('code');
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_reset_requires_session_and_rejects_invalid_input(): void
    {
        Mail::fake();
        $this->get(route('password.reset'))->assertRedirect(route('password.request'));
        $this->from(route('password.request'))->post(route('password.email'), ['email' => 'missing@example.test'])
            ->assertSessionHasErrors('email');
        Mail::assertNothingSent();

        $user = User::factory()->create(['email' => 'nadia@example.test', 'password' => 'old-password']);
        $this->withSession(['reset_email' => $user->email])
            ->from(route('password.reset'))->post(route('password.update'), [
                'code' => '123',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])->assertSessionHasErrors(['code', 'password']);
        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_failed_email_delivery_does_not_leave_a_usable_token(): void
    {
        $user = User::factory()->create(['email' => 'nadia@example.test']);
        Mail::shouldReceive('to')->once()->andThrow(new TransportException('Delivery failed'));

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors('email')
            ->assertSessionMissing('reset_email');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_code_cannot_reset_a_different_account(): void
    {
        Mail::fake();
        $first = User::factory()->create(['email' => 'first@example.test', 'password' => 'old-password']);
        $second = User::factory()->create(['email' => 'second@example.test', 'password' => 'old-password']);
        $this->post(route('password.email'), ['email' => $first->email]);
        $code = null;
        Mail::assertSent(ResetPasswordOtpMail::class, function (ResetPasswordOtpMail $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });

        $this->withSession(['reset_email' => $second->email])
            ->from(route('password.reset'))->post(route('password.update'), [
                'code' => $code,
                'password' => 'new-secure-password',
                'password_confirmation' => 'new-secure-password',
            ])->assertSessionHasErrors('code');

        $this->assertTrue(Hash::check('old-password', $first->fresh()->password));
        $this->assertTrue(Hash::check('old-password', $second->fresh()->password));
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $first->email]);
    }
}
