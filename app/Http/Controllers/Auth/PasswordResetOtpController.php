<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordOtpMail;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class PasswordResetOtpController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }

        $validated = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::query()->whereRaw('LOWER(email) = ?', [$validated['email']])->first();

        if (! $user) {
            return back()->withErrors(['email' => 'Email tidak terdaftar.'])->onlyInput('email');
        }

        $sendKey = $this->limiterKey('send', $user->email);
        if (RateLimiter::tooManyAttempts($sendKey, 1)) {
            $seconds = max(1, RateLimiter::availableIn($sendKey));
            if (DB::table('password_reset_tokens')->where('email', $user->email)->exists()) {
                $request->session()->put('reset_email', $user->email);
            }

            return back()
                ->withErrors(['email' => "Tunggu {$seconds} detik sebelum meminta kode baru."])
                ->onlyInput('email');
        }

        $previousToken = DB::table('password_reset_tokens')->where('email', $user->email)->value('token');
        do {
            $code = (string) random_int(100000, 999999);
        } while (is_string($previousToken) && Hash::check($code, $previousToken));
        $token = Hash::make($code);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            ['token' => $token, 'created_at' => now()],
        );

        try {
            Mail::to($user->email)->send(new ResetPasswordOtpMail($user->name, $code));
        } catch (TransportExceptionInterface $exception) {
            DB::table('password_reset_tokens')->where('email', $user->email)->where('token', $token)->delete();
            report($exception);

            return back()->withErrors(['email' => 'Kode tidak dapat dikirim. Silakan coba lagi nanti.'])->onlyInput('email');
        }

        RateLimiter::hit($sendKey, 60);
        $request->session()->put('reset_email', $user->email);

        return redirect()->route('password.reset')->with('status', 'Kode reset telah dikirim ke email Anda.');
    }

    public function showResetForm(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get('reset_email');

        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request')->withErrors(['email' => 'Minta kode reset terlebih dahulu.']);
        }

        return view('auth.reset-password', ['email' => $email]);
    }

    public function update(Request $request): RedirectResponse
    {
        $email = $request->session()->get('reset_email');
        if (! is_string($email) || $email === '') {
            return redirect()->route('password.request')->withErrors(['email' => 'Minta kode reset terlebih dahulu.']);
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $attemptKey = $this->limiterKey('attempt', $email);
        if (RateLimiter::tooManyAttempts($attemptKey, 5)) {
            return back()->withErrors(['code' => 'Terlalu banyak percobaan. Coba lagi setelah 15 menit.']);
        }
        RateLimiter::hit($attemptKey, 900);

        $updated = DB::transaction(function () use ($email, $validated): bool {
            $record = DB::table('password_reset_tokens')->where('email', $email)->lockForUpdate()->first();
            $user = User::query()->where('email', $email)->first();

            if (! $record || ! $record->created_at || ! $user
                || Carbon::parse($record->created_at)->addMinutes(15)->lessThanOrEqualTo(now())
                || ! Hash::check($validated['code'], $record->token)) {
                return false;
            }

            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return true;
        });

        if (! $updated) {
            return back()->withErrors(['code' => 'Kode tidak sesuai atau sudah kedaluwarsa.']);
        }

        RateLimiter::clear($attemptKey);
        $request->session()->forget('reset_email');

        return redirect()->route('login')->with('status', 'Kata sandi berhasil diubah. Silakan masuk.');
    }

    private function limiterKey(string $action, string $email): string
    {
        return 'password-reset:'.$action.':'.hash('sha256', mb_strtolower($email));
    }
}
