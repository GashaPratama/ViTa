<?php

namespace App\Http\Controllers;

use App\Services\VitaAgentException;
use App\Services\VitaAgentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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

    public function update(Request $request, VitaAgentService $agent): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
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
        unset($validated['name']);

        DB::transaction(function () use ($user, $name, $validated): void {
            $user->update(['name' => $name]);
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
}
