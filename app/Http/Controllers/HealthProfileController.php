<?php

namespace App\Http\Controllers;

use App\Services\VitaAgentException;
use App\Services\VitaAgentService;
use App\Services\WhatsAppService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HealthProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $profile = $request->user()->healthProfile;
        $dinnerSleepGapMinutes = null;

        if ($profile?->dinner_time && $profile?->sleep_time) {
            [$dinnerHour, $dinnerMinute] = array_map('intval', explode(':', substr($profile->dinner_time, 0, 5)));
            [$sleepHour, $sleepMinute] = array_map('intval', explode(':', substr($profile->sleep_time, 0, 5)));
            $gap = (($sleepHour * 60) + $sleepMinute) - (($dinnerHour * 60) + $dinnerMinute);
            if ($gap < 0) {
                $gap += 1440;
            }
            $dinnerSleepGapMinutes = $gap;
        }

        return view('profile', [
            'profile' => $profile,
            'dinnerSleepGapMinutes' => $dinnerSleepGapMinutes,
        ]);
    }

    public function update(Request $request, VitaAgentService $agent, WhatsAppService $whatsapp): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:25'],
            'age' => ['required', 'integer', 'between:13,120'],
            'weight_kg' => ['required', 'numeric', 'between:20,300'],
            'height_cm' => ['required', 'numeric', 'between:100,250'],
            'wake_time' => ['required', 'date_format:H:i'],
            'sleep_time' => ['required', 'date_format:H:i'],
            'screen_start' => ['required', 'date_format:H:i'],
            'screen_end' => ['required', 'date_format:H:i'],
            'work_days_present' => ['sometimes', 'in:1'],
            'work_days' => ['nullable', 'array', 'list', 'max:7'],
            'work_days.*' => ['required', 'string', 'distinct', 'in:Mon,Tue,Wed,Thu,Fri,Sat,Sun'],
            'breakfast_time' => ['required', 'date_format:H:i'],
            'lunch_time' => ['required', 'date_format:H:i'],
            'dinner_time' => ['required', 'date_format:H:i'],
            'daily_food_budget' => ['required', 'integer', 'between:10000,1000000'],
            'fitness_goal' => ['required', 'in:weight_loss,weight_gain,maintenance,muscle_gain,burnout_recovery'],
        ]);

        if (isset($validated['work_days_present']) && ! array_key_exists('work_days', $validated)) {
            $validated['work_days'] = [];
        }
        unset($validated['work_days_present']);

        foreach ([
            'wake_time',
            'sleep_time',
            'screen_start',
            'screen_end',
            'breakfast_time',
            'lunch_time',
            'dinner_time',
        ] as $timeField) {
            $validated[$timeField] .= ':00';
        }

        $user = $request->user();
        $previousGoal = $user->healthProfile()->value('fitness_goal');
        $name = $validated['name'];
        $rawPhone = (string) ($validated['phone_number'] ?? '');
        $normalizedPhone = $rawPhone !== '' ? $whatsapp->normalizePhoneNumber($rawPhone) : '';
        $normalizedPhone = $normalizedPhone !== '' ? $normalizedPhone : null;

        if ($normalizedPhone !== null && ! preg_match('/^62\d{8,14}$/', $normalizedPhone)) {
            throw ValidationException::withMessages([
                'phone_number' => 'Format nomor WhatsApp tidak valid. Gunakan awalan 08 atau 628.',
            ]);
        }

        if ($normalizedPhone !== null && \App\Models\User::query()->where('phone_number', $normalizedPhone)->whereKeyNot($user->id)->exists()) {
            throw ValidationException::withMessages([
                'phone_number' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.',
            ]);
        }

        $phoneChanged = $normalizedPhone !== $user->phone_number;
        unset($validated['name'], $validated['phone_number']);

        DB::transaction(function () use ($user, $name, $normalizedPhone, $phoneChanged, $validated): void {
            $userAttributes = ['name' => $name];
            if ($phoneChanged) {
                $userAttributes['phone_number'] = $normalizedPhone;
                $userAttributes['phone_verified_at'] = null;
            }
            $user->update($userAttributes);
            $profile = $user->healthProfile()->updateOrCreate(
                ['user_id' => $user->id],
                $validated,
            );
            $profile->increment('profile_version');
        });
        $user->unsetRelation('healthProfile');
        Cache::forget('vita:agent-context:'.$user->getKey());

        $goalChanged = $previousGoal !== null && $previousGoal !== $validated['fitness_goal'];
        if ($goalChanged) {
            $goalLabels = [
                'weight_loss' => 'Menurunkan berat badan',
                'weight_gain' => 'Menaikkan berat badan',
                'maintenance' => 'Mempertahankan kondisi',
                'muscle_gain' => 'Meningkatkan massa otot',
                'burnout_recovery' => 'Pemulihan burnout',
            ];
            $goalLabel = $goalLabels[$validated['fitness_goal']] ?? $validated['fitness_goal'];

            try {
                $agent->recalculateHealthAssessment($user);
                $user->mealPlans()->whereDate('plan_date', today())->delete();
                $agent->generateDailyMealPlan($user);
                Cache::forget('vita:agent-context:'.$user->getKey());
            } catch (VitaAgentException $exception) {
                report($exception);

                return redirect()
                    ->route('dashboard')
                    ->with('warning', 'Target kebugaran diperbarui ke '.$goalLabel.', tetapi saran menu AI belum berhasil disinkronkan ulang.');
            }

            return redirect()
                ->route('dashboard')
                ->with('status', 'Target kebugaran diperbarui ke '.$goalLabel.'. Saran makanan hari ini dan konteks VITA AI telah disinkronkan ulang.');
        }

        try {
            $agent->interact(
                $user,
                'Analisis ulang profil kesehatan dan kebiasaan harian saya yang baru diperbarui. Gunakan tool kesehatan yang relevan.',
                'profile_update',
            );
        } catch (VitaAgentException $exception) {
            report($exception);

            return redirect()
                ->route('dashboard')
                ->with('warning', 'Profil tersimpan, tetapi analisis AI belum tersedia. Coba simpan kembali profil atau minta analisis melalui VITA.');
        }

        return redirect()
            ->route('dashboard')
            ->with('status', 'Profil & kebiasaan diperbarui dan analisis kesehatan berhasil dijalankan.');
    }

    public function updateAvatar(Request $request): RedirectResponse
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'avatar.required' => 'Pilih file foto terlebih dahulu.',
            'avatar.image' => 'File harus berupa gambar.',
            'avatar.mimes' => 'Format foto harus JPG, PNG, atau WEBP.',
            'avatar.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $user = $request->user();
        $oldPath = $user->avatar_path;
        $newPath = $request->file('avatar')->store('avatars', 'public');

        $user->update(['avatar_path' => $newPath]);

        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Foto profil berhasil diperbarui.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        $oldPath = $user->avatar_path;

        if ($oldPath) {
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            $user->update(['avatar_path' => null]);
        }

        return redirect()
            ->route('profile.edit')
            ->with('status', 'Foto profil dihapus.');
    }

    public function sendPhoneOtp(Request $request, WhatsAppService $whatsapp): JsonResponse
    {
        $user = $request->user();
        $rawPhone = (string) ($request->input('phone_number') ?? $user->phone_number ?? '');
        $normalizedPhone = $whatsapp->normalizePhoneNumber($rawPhone);

        if ($normalizedPhone === '' || ! preg_match('/^62\d{8,14}$/', $normalizedPhone)) {
            return response()->json([
                'message' => 'Masukkan nomor WhatsApp yang valid terlebih dahulu (contoh: 081234567890).',
            ], 422);
        }

        $existsElsewhere = \App\Models\User::query()
            ->where('phone_number', $normalizedPhone)
            ->whereKeyNot($user->id)
            ->exists();

        if ($existsElsewhere) {
            return response()->json([
                'message' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.',
            ], 422);
        }

        if ($normalizedPhone !== $user->phone_number) {
            $user->update([
                'phone_number' => $normalizedPhone,
                'phone_verified_at' => null,
            ]);
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put('wa_otp_'.$user->id, [
            'code' => $otp,
            'phone' => $normalizedPhone,
        ], now()->addMinutes(5));

        $sent = $whatsapp->sendMessage(
            $normalizedPhone,
            "🔐 Kode verifikasi VITA kamu: *{$otp}*. Berlaku 5 menit. Jangan bagikan kode ini kepada siapa pun."
        );

        if (! $sent) {
            return response()->json([
                'message' => 'Gagal mengirim kode OTP ke WhatsApp. Pastikan konfigurasi Fonnte aktif dan nomor terdaftar di WhatsApp.',
            ], 422);
        }

        return response()->json([
            'message' => 'Kode OTP berhasil dikirim ke WhatsApp '.$normalizedPhone.'.',
            'phone_number' => $normalizedPhone,
        ]);
    }

    public function verifyPhoneOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $user = $request->user();
        $cacheKey = 'wa_otp_'.$user->id;
        $cached = Cache::get($cacheKey);

        if (! is_array($cached)
            || ($cached['code'] ?? null) !== $validated['otp']
            || ($cached['phone'] ?? null) !== $user->phone_number
        ) {
            return response()->json([
                'message' => 'Kode OTP salah atau sudah kedaluwarsa.',
            ], 422);
        }

        $user->update([
            'phone_verified_at' => now(),
        ]);
        Cache::forget($cacheKey);

        return response()->json([
            'message' => 'Nomor WhatsApp berhasil diverifikasi!',
            'phone_number' => $user->phone_number,
            'verified' => true,
        ]);
    }
}
