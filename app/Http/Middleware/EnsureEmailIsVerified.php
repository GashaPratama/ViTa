<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AuthController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailIsVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && $user->email_verified_at === null) {
            $userId = $user->id;
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->put(AuthController::VERIFICATION_USER_SESSION_KEY, $userId);

            if ($request->wantsJson()) {
                return response()->json([
                    'message' => 'Verifikasi email diperlukan sebelum melanjutkan.',
                    'verification_url' => route('email.verification.form'),
                ], 403);
            }

            return redirect()->route('email.verification.form')
                ->with('status', 'Verifikasi email terlebih dahulu. Jika belum menerima kode, pilih Kirim ulang kode.');
        }

        return $next($request);
    }
}
