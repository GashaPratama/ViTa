<?php

namespace App\Http\Controllers;

use App\Mail\EmailVerificationCodeMail;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController extends Controller
{
    public const VERIFICATION_USER_SESSION_KEY = 'email_verification_user_id';

    public function landing(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRouteName(Auth::user()));
        }

        return view('landing');
    }

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRouteName(Auth::user()));
        }

        return view('auth.login');
    }

    public function showRegistrationForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->homeRouteName(Auth::user()));
        }

        return view('auth.register');
    }

    public function login(Request $request): RedirectResponse
    {
        $this->normalizeEmailInput($request);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::query()
            ->whereRaw('LOWER(email) = ?', [$credentials['email']])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        if ($user->email_verified_at === null) {
            $request->session()->regenerate();
            $request->session()->put(self::VERIFICATION_USER_SESSION_KEY, $user->id);
            $verification = DB::table('email_verification_codes')->where('user_id', $user->id)->first();

            if (! $verification || now()->greaterThanOrEqualTo($verification->expires_at)) {
                $emailSent = $this->sendVerificationCode($user);

                return redirect()->route('email.verification.form')->with(
                    $emailSent ? 'status' : 'error',
                    $emailSent
                        ? 'Kode verifikasi telah dikirim ke alamat email Anda.'
                        : 'Email tidak dapat dikirim saat ini. Periksa konfigurasi email lalu coba kirim ulang kode.',
                );
            }

            return redirect()->route('email.verification.form')
                ->with('status', 'Masukkan kode yang telah dikirim atau minta kode baru.');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function register(Request $request): RedirectResponse
    {
        $this->normalizeEmailInput($request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (
                        is_string($value)
                        && User::query()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($value))])->exists()
                    ) {
                        $fail('Alamat email ini sudah digunakan.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = DB::transaction(function () use ($validated): User {
            return User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
        });

        $request->session()->regenerate();
        $request->session()->put(self::VERIFICATION_USER_SESSION_KEY, $user->id);
        $emailSent = $this->sendVerificationCode($user);

        return redirect()->route('email.verification.form')->with(
            $emailSent ? 'status' : 'error',
            $emailSent
                ? 'Kode verifikasi telah dikirim ke alamat email Anda.'
                : 'Email tidak dapat dikirim saat ini. Periksa konfigurasi email lalu coba kirim ulang kode.',
        );
    }

    public function showEmailVerificationForm(Request $request): View|RedirectResponse
    {
        $user = $this->pendingVerificationUser($request);

        if (! $user) {
            return redirect()->route('register')
                ->with('status', 'Silakan daftar atau masuk untuk memulai verifikasi email.');
        }

        if ($user->email_verified_at !== null) {
            $request->session()->forget(self::VERIFICATION_USER_SESSION_KEY);

            return redirect()->route('login');
        }

        return view('auth.email-verification', ['user' => $user]);
    }

    public function verifyEmail(Request $request): RedirectResponse
    {
        $user = $this->pendingVerificationUser($request);

        if (! $user) {
            return redirect()->route('register')
                ->with('status', 'Silakan daftar atau masuk untuk memulai verifikasi email.');
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $verification = DB::table('email_verification_codes')
            ->where('user_id', $user->id)
            ->first();

        if (
            ! $verification
            || now()->greaterThanOrEqualTo($verification->expires_at)
            || $verification->attempts >= 5
        ) {
            return back()->withErrors([
                'code' => 'Kode tidak berlaku atau sudah kedaluwarsa. Kirim ulang kode untuk mencoba lagi.',
            ]);
        }

        if (! Hash::check($validated['code'], $verification->code_hash)) {
            DB::table('email_verification_codes')
                ->where('user_id', $user->id)
                ->increment('attempts');

            return back()->withErrors([
                'code' => 'Kode verifikasi tidak sesuai. Periksa email dan coba lagi.',
            ]);
        }

        DB::transaction(function () use ($request, $user): void {
            $user->forceFill(['email_verified_at' => now()])->save();
            DB::table('email_verification_codes')->where('user_id', $user->id)->delete();
            $request->session()->forget(self::VERIFICATION_USER_SESSION_KEY);
            Auth::login($user);
            $request->session()->regenerate();
        });

        return redirect()->route($this->homeRouteName($user))
            ->with('status', 'Email berhasil diverifikasi. Selamat datang di VITA.');
    }

    public function resendVerificationCode(Request $request): RedirectResponse
    {
        $user = $this->pendingVerificationUser($request);

        if (! $user) {
            return redirect()->route('register')
                ->with('status', 'Silakan daftar atau masuk untuk memulai verifikasi email.');
        }

        if ($user->email_verified_at !== null) {
            return redirect()->route($this->homeRouteName($user));
        }

        $verification = DB::table('email_verification_codes')
            ->where('user_id', $user->id)
            ->first();

        if ($verification && now()->diffInSeconds($verification->created_at, absolute: true) < 60) {
            return back()->withErrors([
                'code' => 'Tunggu sebentar sebelum meminta kode baru.',
            ]);
        }

        $emailSent = $this->sendVerificationCode($user);

        return back()->with(
            $emailSent ? 'status' : 'error',
            $emailSent
                ? 'Kode verifikasi baru telah dikirim ke alamat email Anda.'
                : 'Email tidak dapat dikirim saat ini. Periksa konfigurasi email lalu coba lagi.',
        );
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    private function pendingVerificationUser(Request $request): ?User
    {
        $userId = $request->session()->get(self::VERIFICATION_USER_SESSION_KEY);

        return $userId ? User::query()->find($userId) : null;
    }

    private function sendVerificationCode(User $user): bool
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();

        DB::table('email_verification_codes')->updateOrInsert(
            ['user_id' => $user->id],
            [
                'code_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => $now->copy()->addMinutes(10),
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );

        try {
            Mail::to($user->email)->send(new EmailVerificationCodeMail($user->name, $code));
        } catch (TransportExceptionInterface $exception) {
            DB::table('email_verification_codes')->where('user_id', $user->id)->delete();
            report($exception);

            return false;
        }

        return true;
    }

    private function homeRouteName(?User $user): string
    {
        return $user?->isAdmin() ? 'admin.dashboard' : 'dashboard';
    }

    private function normalizeEmailInput(Request $request): void
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }
    }
}
