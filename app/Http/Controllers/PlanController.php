<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\AiQuotaService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanController extends Controller
{
    public function index(Request $request, AiQuotaService $quota): View
    {
        $user = $request->user();
        $usage = $quota->getUsageCurrentCycle($user);
        $baseAiLimit = $quota->getBaseFreeLimit();
        $freeLimit = $quota->dailyLimitForPlan('free');
        $proLimit = $quota->dailyLimitForPlan('pro');
        $ultraLimit = $quota->dailyLimitForPlan('ultra');
        $adminWhatsapp = preg_replace('/\D+/', '', (string) Setting::get('admin_whatsapp', config('vita.admin_whatsapp', ''))) ?? '';

        $makeWaUrl = static function (string $message) use ($adminWhatsapp): ?string {
            if ($adminWhatsapp === '') {
                return null;
            }

            return 'https://wa.me/'.$adminWhatsapp.'?text='.rawurlencode($message);
        };

        $tiers = [
            [
                'key' => 'free',
                'rank' => 1,
                'name' => 'Free',
                'multiplier' => 1,
                'multiplier_label' => '1×',
                'price' => 'Rp 0',
                'period' => '/ bulan',
                'limit' => $freeLimit,
                'description' => 'Kuota dasar 1× untuk mencoba ViBOT dan VITA Live Voice.',
                'popular' => false,
                'support_label' => 'Standar',
                'cta_label' => 'Hubungi Admin',
                'wa_url' => $makeWaUrl("Halo Admin VITA, saya ingin bertanya mengenai paket Free Plan.\nNama: {$user->name}\nEmail: {$user->email}"),
                'highlights' => [
                    number_format($freeLimit, 0, ',', '.').' kredit AI / siklus (ViBOT + Voice)',
                    'Tambah jadwal & olahraga manual unlimited',
                    'Burnout Shield & kapasitas maks. 1 tim kerja',
                ],
            ],
            [
                'key' => 'pro',
                'rank' => 2,
                'name' => 'Pro',
                'multiplier' => 5,
                'multiplier_label' => '5×',
                'price' => 'Rp 49.000',
                'period' => '/ bulan',
                'limit' => $proLimit,
                'description' => 'Kapasitas 5× lebih lega untuk aktivitas harian dan jadwal rutin.',
                'popular' => true,
                'support_label' => 'Prioritas',
                'cta_label' => 'Upgrade ke Pro (5×)',
                'wa_url' => $makeWaUrl("Halo Admin VITA, saya ingin upgrade akun ke VITA Pro (5x).\nNama: {$user->name}\nEmail: {$user->email}"),
                'highlights' => [
                    number_format($proLimit, 0, ',', '.').' kredit AI / siklus (5×)',
                    'Analisis Foto Jadwal (Vision) & Bot WhatsApp (-30 mnt)',
                    'Kapasitas maks. 5 tim kerja · Bantuan WA Prioritas',
                ],
            ],
            [
                'key' => 'ultra',
                'rank' => 3,
                'name' => 'Ultra',
                'multiplier' => 10,
                'multiplier_label' => '10×',
                'price' => 'Rp 89.000',
                'period' => '/ bulan',
                'limit' => $ultraLimit,
                'description' => 'Kapasitas 10× untuk power user, kolaborasi tim, dan penggunaan intensif.',
                'popular' => false,
                'support_label' => 'Prioritas Utama',
                'cta_label' => 'Upgrade ke Ultra (10×)',
                'wa_url' => $makeWaUrl("Halo Admin VITA, saya ingin upgrade akun ke VITA Ultra (10x).\nNama: {$user->name}\nEmail: {$user->email}"),
                'highlights' => [
                    number_format($ultraLimit, 0, ',', '.').' kredit AI / siklus (10×)',
                    'Semua fitur Pro (Vision + Bot & Pengingat WA)',
                    'Kapasitas tim kerja Unlimited · Prioritas Utama WA',
                ],
            ],
        ];

        $currentPlan = $usage['plan'];
        $currentRank = match ($currentPlan) {
            'ultra' => 3,
            'pro' => 2,
            default => 1,
        };

        return view('plans.index', [
            'usage' => $usage,
            'baseAiLimit' => $baseAiLimit,
            'freeLimit' => $freeLimit,
            'proLimit' => $proLimit,
            'ultraLimit' => $ultraLimit,
            'tiers' => $tiers,
            'currentPlan' => $currentPlan,
            'currentRank' => $currentRank,
            'supportWaUrl' => $makeWaUrl("Halo Admin VITA, saya ingin bertanya mengenai penyesuaian paket akun saya.\nNama: {$user->name}\nEmail: {$user->email}"),
        ]);
    }
}
