<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PlanCheckoutSimulationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_checkout_and_pay_for_pro_plan(): void
    {
        config()->set('vita.allow_simulated_checkout', true);

        $user = User::factory()->create([
            'plan' => 'free',
            'plan_expires_at' => null,
            'email_verified_at' => now(),
        ]);

        $checkoutResponse = $this->actingAs($user)->post(route('plans.checkout'), [
            'plan' => 'pro',
        ]);

        $transaction = PaymentTransaction::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($transaction);
        $this->assertMatchesRegularExpression('/^VITA-\d{8}-[A-Z0-9]{4}$/', $transaction->invoice_number);
        $this->assertSame('pro', $transaction->plan);
        $this->assertSame(49000, $transaction->amount);
        $this->assertSame('qris', $transaction->payment_method);
        $this->assertSame('pending', $transaction->status);

        $checkoutResponse->assertRedirect(route('plans.checkout.show', ['invoice' => $transaction->invoice_number]));

        $this->actingAs($user)
            ->get(route('plans.checkout.show', ['invoice' => $transaction->invoice_number]))
            ->assertOk()
            ->assertSee($transaction->invoice_number)
            ->assertSee('VITA Pro 5×')
            ->assertSee('Rp 49.000')
            ->assertSee('Mode Simulasi Checkout Internal (Demo)');

        $payResponse = $this->actingAs($user)->post(route('plans.checkout.pay', ['invoice' => $transaction->invoice_number]), [
            'payment_method' => 'va_bca',
        ]);

        $payResponse->assertRedirect(route('plans.index', [
            'payment' => 'success',
            'invoice' => $transaction->invoice_number,
        ]));

        $transaction->refresh();
        $user->refresh();

        $this->assertSame('paid', $transaction->status);
        $this->assertSame('va_bca', $transaction->payment_method);
        $this->assertNotNull($transaction->paid_at);
        $this->assertSame('pro', $user->plan);
        $this->assertNotNull($user->plan_expires_at);
        $this->assertTrue($user->plan_expires_at->greaterThan(now()->addDays(29)));

        $this->actingAs($user)
            ->get(route('plans.index', ['payment' => 'success', 'invoice' => $transaction->invoice_number]))
            ->assertOk()
            ->assertSee('Pembayaran berhasil (Invoice:')
            ->assertSee('#'.$transaction->invoice_number);
    }

    public function test_other_user_cannot_view_or_pay_someone_elses_invoice(): void
    {
        config()->set('vita.allow_simulated_checkout', true);

        $owner = User::factory()->create(['email_verified_at' => now()]);
        $intruder = User::factory()->create(['email_verified_at' => now()]);

        $transaction = PaymentTransaction::query()->create([
            'user_id' => $owner->id,
            'invoice_number' => PaymentTransaction::generateInvoiceNumber(),
            'plan' => 'ultra',
            'amount' => 89000,
            'payment_method' => 'qris',
            'status' => 'pending',
        ]);

        $this->actingAs($intruder)
            ->get(route('plans.checkout.show', ['invoice' => $transaction->invoice_number]))
            ->assertForbidden();

        $this->actingAs($intruder)
            ->post(route('plans.checkout.pay', ['invoice' => $transaction->invoice_number]), [
                'payment_method' => 'ewallet',
            ])
            ->assertForbidden();
    }

    public function test_paying_same_active_plan_extends_expiry_by_30_days_and_pay_is_idempotent(): void
    {
        config()->set('vita.allow_simulated_checkout', true);

        Carbon::setTestNow(Carbon::parse('2026-12-25 10:00:00', 'Asia/Jakarta'));

        $existingExpiry = now()->addDays(10);
        $user = User::factory()->create([
            'plan' => 'ultra',
            'plan_expires_at' => $existingExpiry,
            'email_verified_at' => now(),
        ]);

        $transaction = PaymentTransaction::query()->create([
            'user_id' => $user->id,
            'invoice_number' => PaymentTransaction::generateInvoiceNumber(),
            'plan' => 'ultra',
            'amount' => 89000,
            'payment_method' => 'qris',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->post(route('plans.checkout.pay', ['invoice' => $transaction->invoice_number]), [
                'payment_method' => 'va_mandiri',
            ])
            ->assertRedirect();

        $user->refresh();
        $expectedExpiry = $existingExpiry->copy()->addDays(30);
        $this->assertTrue($user->plan_expires_at->equalTo($expectedExpiry));

        // Second submission on already-paid invoice must be idempotent
        $this->actingAs($user)
            ->post(route('plans.checkout.pay', ['invoice' => $transaction->invoice_number]), [
                'payment_method' => 'qris',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertTrue($user->plan_expires_at->equalTo($expectedExpiry));

        Carbon::setTestNow();
    }

    public function test_pay_returns_forbidden_when_simulated_checkout_is_disabled(): void
    {
        config()->set('vita.allow_simulated_checkout', false);

        $user = User::factory()->create([
            'plan' => 'free',
            'plan_expires_at' => null,
            'email_verified_at' => now(),
        ]);

        $transaction = PaymentTransaction::query()->create([
            'user_id' => $user->id,
            'invoice_number' => PaymentTransaction::generateInvoiceNumber(),
            'plan' => 'pro',
            'amount' => 49000,
            'payment_method' => 'qris',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->post(route('plans.checkout.pay', ['invoice' => $transaction->invoice_number]), [
                'payment_method' => 'qris',
            ])
            ->assertForbidden();

        $transaction->refresh();
        $user->refresh();

        $this->assertSame('pending', $transaction->status);
        $this->assertNull($transaction->paid_at);
        $this->assertSame('free', $user->plan);
    }
}
