<?php

namespace App\Http\Controllers;

use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\AiQuotaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlanCheckoutController extends Controller
{
    private const PLAN_PRICES = [
        'pro' => 49000,
        'ultra' => 89000,
    ];

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'plan' => ['required', 'string', Rule::in(['pro', 'ultra'])],
        ]);

        $plan = $validated['plan'];

        $transaction = PaymentTransaction::query()->create([
            'user_id' => $request->user()->id,
            'invoice_number' => PaymentTransaction::generateInvoiceNumber(),
            'plan' => $plan,
            'amount' => self::PLAN_PRICES[$plan],
            'payment_method' => PaymentTransaction::METHOD_QRIS,
            'status' => PaymentTransaction::STATUS_PENDING,
        ]);

        return redirect()->route('plans.checkout.show', ['invoice' => $transaction->invoice_number]);
    }

    public function show(Request $request, string $invoice, AiQuotaService $quota): View|RedirectResponse
    {
        $transaction = PaymentTransaction::query()
            ->where('invoice_number', $invoice)
            ->firstOrFail();

        abort_unless((int) $transaction->user_id === (int) $request->user()->id, 403);

        if ($transaction->isPaid()) {
            return redirect()->route('plans.index', [
                'payment' => 'success',
                'invoice' => $transaction->invoice_number,
            ]);
        }

        $numericSeed = str_pad((string) (($transaction->id * 7919 + $transaction->user_id * 104729) % 10000000000), 10, '0', STR_PAD_LEFT);

        return view('plans.checkout', [
            'transaction' => $transaction,
            'planName' => $transaction->plan === 'ultra' ? 'VITA Ultra 10×' : 'VITA Pro 5×',
            'planLimit' => $quota->dailyLimitForPlan($transaction->plan),
            'vaBcaNumber' => '88010'.$numericSeed,
            'vaMandiriNumber' => '89020'.$numericSeed,
            'expiresAtLabel' => $transaction->created_at->copy()->timezone('Asia/Jakarta')->addHours(24)->format('d M Y, H:i').' WIB',
        ]);
    }

    public function pay(Request $request, string $invoice): RedirectResponse
    {
        abort_unless(
            config('vita.allow_simulated_checkout') === true,
            403,
            'Simulasi pembayaran checkout tidak diaktifkan pada lingkungan ini.',
        );

        $validated = $request->validate([
            'payment_method' => ['required', 'string', Rule::in(PaymentTransaction::ALLOWED_METHODS)],
        ]);

        $invoiceNumber = DB::transaction(function () use ($request, $invoice, $validated): string {
            $transaction = PaymentTransaction::query()
                ->where('invoice_number', $invoice)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless((int) $transaction->user_id === (int) $request->user()->id, 403);

            if ($transaction->status === PaymentTransaction::STATUS_PENDING) {
                $transaction->forceFill([
                    'payment_method' => $validated['payment_method'],
                    'status' => PaymentTransaction::STATUS_PAID,
                    'paid_at' => now(),
                ])->save();

                $user = User::query()
                    ->whereKey($transaction->user_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (
                    $user->plan === $transaction->plan
                    && $user->plan_expires_at !== null
                    && $user->plan_expires_at->isFuture()
                ) {
                    $newExpiresAt = $user->plan_expires_at->copy()->addDays(30);
                } else {
                    $newExpiresAt = now()->addDays(30);
                }

                $user->forceFill([
                    'plan' => $transaction->plan,
                    'plan_expires_at' => $newExpiresAt,
                ])->save();
            }

            return $transaction->invoice_number;
        });

        return redirect()->route('plans.index', [
            'payment' => 'success',
            'invoice' => $invoiceNumber,
        ]);
    }
}
