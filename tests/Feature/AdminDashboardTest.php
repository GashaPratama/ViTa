<?php

namespace Tests\Feature;

use App\Models\AiTokenUsage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_is_blocked_from_admin_routes_and_does_not_see_sidebar_link(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Menu admin')
            ->assertDontSee('Admin Dashboard');

        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.tokens'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.users'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.settings'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.update-plan', $user), ['plan' => 'pro'])->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.reset-quota', $user))->assertForbidden();
        $this->actingAs($user)->post(route('admin.users.update-role', $user), ['role' => 'admin'])->assertForbidden();
    }

    public function test_admin_can_view_overview_tokens_and_users_pages_and_manage_records(): void
    {
        $admin = User::factory()->create(['name' => 'Owner Admin', 'email' => 'owner@vita.test', 'role' => 'admin']);
        $member = User::factory()->create(['name' => 'Budi Santoso', 'email' => 'budi@vita.test', 'role' => 'user', 'plan' => 'free']);

        AiTokenUsage::query()->create([
            'user_id' => $member->id,
            'date' => now(config('app.timezone'))->toDateString(),
            'vibot_tokens' => 26000,
            'voice_tokens' => 4500,
        ]);

        // 1. Overview page (/admin)
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Menu admin')
            ->assertSee('Admin Dashboard')
            ->assertSee('Token 7 Hari Terakhir')
            ->assertSee('5 Pengguna Terbaru')
            ->assertSee('Konfigurasi Sistem')
            ->assertSee('Pemakaian Tertinggi Siklus Ini')
            ->assertSee('Reset setiap tgl 1 pukul 07:00 WIB')
            ->assertSee('Kelola Pengguna')
            ->assertSee('Detail Token')
            ->assertSee('Lihat detail')
            ->assertSee('Kelola semua')
            ->assertDontSee('Aktivitas Harian')
            ->assertDontSee('Jadwal Olahraga')
            ->assertDontSee('Tim Kerja')
            ->assertDontSee('id="sidebar-pending-badge"', false)
            ->assertDontSee('id="vita-sidebar-pro-card"', false)
            ->assertDontSee('id="vitaAssistantPanel"', false)
            ->assertSee('Budi Santoso');

        // 2. Monitoring Token page (/admin/tokens)
        $this->actingAs($admin)
            ->get(route('admin.tokens', ['days' => 14]))
            ->assertOk()
            ->assertSee('Monitoring Token')
            ->assertSee('Total Estimasi Biaya')
            ->assertSee('Est. Biaya')
            ->assertSee('Pengguna Token Tertinggi')
            ->assertSee('Budi Santoso')
            ->assertSee('26.000')
            ->assertSee('4.500')
            ->assertSee('30.500');

        // 3. Pengguna & Plan page (/admin/users)
        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Pengguna &amp; Plan', false)
            ->assertSee('Budi Santoso')
            ->assertSee('26.000')
            ->assertSee('4.500');

        $this->actingAs($admin)
            ->get(route('admin.users', ['filter' => 'admin']))
            ->assertOk()
            ->assertSee('Owner Admin')
            ->assertDontSee('Budi Santoso');

        $this->actingAs($admin)
            ->post(route('admin.users.update-plan', $member), ['plan' => 'pro', 'duration' => '30_days'])
            ->assertRedirect();
        $this->assertTrue($member->fresh()->isPro());
        $this->assertNotNull($member->fresh()->plan_expires_at);

        $this->actingAs($admin)
            ->post(route('admin.users.update-plan', $member), ['plan' => 'free'])
            ->assertRedirect();
        $this->assertFalse($member->fresh()->isPro());
        $this->assertNull($member->fresh()->plan_expires_at);

        $this->actingAs($admin)
            ->post(route('admin.users.reset-quota', $member))
            ->assertRedirect();
        $this->assertDatabaseHas('ai_token_usages', [
            'user_id' => $member->id,
            'vibot_tokens' => 0,
            'voice_tokens' => 0,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.update-role', $member), ['role' => 'admin'])
            ->assertRedirect();
        $this->assertTrue($member->fresh()->isAdmin());

        $this->actingAs($admin)
            ->post(route('admin.users.update-role', $admin), ['role' => 'user'])
            ->assertRedirect()
            ->assertSessionHas('warning');
        $this->assertTrue($admin->fresh()->isAdmin());

        $this->actingAs($admin)
            ->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('Pengaturan Sistem')
            ->assertSee('Batas Kuota Paket Free')
            ->assertSee('Jeda AI Sementara (Maintenance AI)')
            ->assertSee('Asumsi Estimasi Biaya API');

        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                '_settings_scope' => 'full',
                'ai_daily_tokens' => 80000,
                'admin_whatsapp' => '+62 812-3456-7890',
                'ai_paused' => '1',
                'usd_to_idr_rate' => 16500,
                'vibot_cost_per_1m_tokens_usd' => 0.75,
                'voice_cost_per_1m_tokens_usd' => 7.50,
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('settings', ['key' => 'free_ai_daily_tokens', 'value' => '80000']);
        $this->assertDatabaseHas('settings', ['key' => 'admin_whatsapp', 'value' => '6281234567890']);
        $this->assertDatabaseHas('settings', ['key' => 'ai_paused', 'value' => '1']);
        $this->assertDatabaseHas('settings', ['key' => 'usd_to_idr_rate', 'value' => '16500']);
        $this->assertDatabaseHas('settings', ['key' => 'vibot_cost_per_1m_tokens_usd', 'value' => '0.75']);
        $this->assertDatabaseHas('settings', ['key' => 'voice_cost_per_1m_tokens_usd', 'value' => '7.50']);

        $quotaService = app(\App\Services\AiQuotaService::class);
        $this->assertTrue($quotaService->isAiPaused());
        $this->assertFalse($quotaService->canUseVibot($member));
        $this->assertFalse($quotaService->canUseVoice($member));

        $regularUser = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
        $this->actingAs($regularUser)
            ->postJson(route('vibot.send'), ['message' => 'Halo'])
            ->assertStatus(503)
            ->assertJson(['ai_paused' => true]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('80.000 token / bulan')
            ->assertSee('Pro (5×): 400.000')
            ->assertSee('Ultra (10×): 800.000')
            ->assertSee('6281234567890');
    }

    public function test_admin_is_always_redirected_to_admin_dashboard_and_never_user_dashboard(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin-redirect@vita.test',
            'password' => 'secret123',
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->post(route('login.store'), [
            'email' => 'admin-redirect@vita.test',
            'password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get(route('home'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_pure_greeting_uses_zero_tokens_and_real_chat_tracks_fair_quota_and_api_tokens_separately(): void
    {
        \Illuminate\Support\Facades\Http::preventStrayRequests();
        config()->set('services.openai.api_key', 'test-api-key');

        $user = User::factory()->create(['role' => 'user', 'email_verified_at' => now()]);
        $agent = app(\App\Services\VitaAgentService::class);

        // Even when the previous assistant message ended with '?', "halo" stays a 0-token pure greeting.
        $greetingResult = $agent->interact($user, 'halo', 'chat', [
            ['role' => 'assistant', 'content' => 'Mau tentukan hari dan jamnya?'],
        ], 'chat_page');

        $this->assertSame(0, $greetingResult['tokens_used']);
        $this->assertSame(0, $greetingResult['api_tokens_used']);
        \Illuminate\Support\Facades\Http::assertNothingSent();

        // Real chat records fair user-facing tokens (prompt + completion) in vibot_tokens,
        // and raw OpenAI total_tokens in vibot_api_tokens for Admin cost tracking.
        \Illuminate\Support\Facades\Http::fake([
            'https://api.openai.com/v1/chat/completions' => \Illuminate\Support\Facades\Http::response([
                'choices' => [[
                    'message' => ['role' => 'assistant', 'content' => 'Siap, saya catat ya.'],
                ]],
                'usage' => [
                    'prompt_tokens' => 6500,
                    'completion_tokens' => 45,
                    'total_tokens' => 6545,
                ],
            ]),
        ]);

        $this->actingAs($user)
            ->postJson(route('vibot.send'), ['message' => 'Tolong sarankan makan siang hemat.'])
            ->assertOk();

        $usage = AiTokenUsage::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($usage);
        $this->assertLessThan(100, $usage->vibot_tokens);
        $this->assertSame(6545, $usage->vibot_api_tokens);
    }

    public function test_three_tier_plan_multipliers_admin_filter_cli_and_sidebar_card(): void
    {
        \App\Models\Setting::setMany([
            'free_ai_daily_tokens' => '60000',
        ]);

        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $freeUser = User::factory()->create(['plan' => 'free', 'email_verified_at' => now()]);
        $proUser = User::factory()->create(['plan' => 'pro', 'email_verified_at' => now()]);
        $ultraUser = User::factory()->create(['plan' => 'ultra', 'email_verified_at' => now()]);

        AiTokenUsage::query()->create([
            'user_id' => $freeUser->id,
            'date' => now(config('app.timezone'))->toDateString(),
            'vibot_tokens' => 40000,
            'voice_tokens' => 20000,
        ]);

        $quota = app(\App\Services\AiQuotaService::class);
        $freeUsage = $quota->getUsageToday($freeUser);
        $proUsage = $quota->getUsageToday($proUser);
        $ultraUsage = $quota->getUsageToday($ultraUser);

        $this->assertSame(60000, $freeUsage['total_limit']);
        $this->assertSame(60000, $freeUsage['total_used']);
        $this->assertSame(40000, $freeUsage['vibot_used']);
        $this->assertSame(20000, $freeUsage['voice_used']);
        $this->assertSame('1×', $freeUsage['multiplier_label']);
        $this->assertFalse($quota->canUseVibot($freeUser));
        $this->assertFalse($quota->canUseVoice($freeUser));

        $this->assertSame(300000, $proUsage['total_limit']);
        $this->assertSame('5×', $proUsage['multiplier_label']);

        $this->assertSame(600000, $ultraUsage['total_limit']);
        $this->assertSame('10×', $ultraUsage['multiplier_label']);

        // Admin sets user to Ultra via POST and filters Ultra
        $this->actingAs($admin)
            ->post(route('admin.users.update-plan', $freeUser), ['plan' => 'ultra', 'duration' => '30_days'])
            ->assertRedirect();
        $this->assertTrue($freeUser->fresh()->isUltra());

        $this->actingAs($admin)
            ->get(route('admin.users', ['filter' => 'ultra']))
            ->assertOk()
            ->assertSee($freeUser->name)
            ->assertSee($ultraUser->name)
            ->assertDontSee($proUser->name);

        // CLI supports ultra
        $this->artisan('vita:set-plan', ['email' => $proUser->email, 'plan' => 'ultra'])
            ->assertExitCode(0);
        $this->assertTrue($proUser->fresh()->isUltra());

        // Sidebar card links directly to /plans for all tiers including Ultra (single-line label)
        $this->actingAs($ultraUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Ultra · 10×')
            ->assertSee('href="'.route('plans.index').'"', false);

        // Dedicated /plans page uses focused topbar layout (no sidebar, no floating voice button)
        $this->actingAs($ultraUser)
            ->get(route('plans.index'))
            ->assertOk()
            ->assertSee('Kembali')
            ->assertSee('Profil &amp; Kebiasaan', false)
            ->assertSee('Paket &amp; Kuota AI', false)
            ->assertDontSee('id="vitaSidebar"', false)
            ->assertDontSee('id="vitaAssistantPanel"', false)
            ->assertSee('Pilih kapasitas kredit AI yang sesuai dengan ritme kerjamu.')
            ->assertSee('Kuota kredit AI siklus ini:')
            ->assertSee('Reset setiap tgl 1 pukul 07:00 WIB')
            ->assertSee('Rp 0')
            ->assertSee('Rp 49.000')
            ->assertSee('Rp 89.000')
            ->assertSee('60.000')
            ->assertSee('300.000')
            ->assertSee('600.000')
            ->assertSee('Paket Saat Ini')
            ->assertSee('Paket Aktif')
            ->assertSee('Perbandingan Fitur Lengkap');

        // Profile page also uses focused topbar layout (no sidebar, no floating voice button)
        $this->actingAs($ultraUser)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Kembali')
            ->assertSee('Paket &amp; Kuota AI', false)
            ->assertDontSee('id="vitaSidebar"', false)
            ->assertDontSee('id="vitaAssistantPanel"', false);

        // Admin updates Free base limit & WhatsApp -> /plans immediately reflects new numbers & WA link
        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'ai_daily_tokens' => 75000,
                'admin_whatsapp' => '+62 899-9888-777',
            ])
            ->assertRedirect();

        $freshFreeUser = User::factory()->create(['plan' => 'free', 'email_verified_at' => now()]);
        $this->actingAs($freshFreeUser)
            ->get(route('plans.index'))
            ->assertOk()
            ->assertSee('75.000 kredit / bulan')
            ->assertSee('375.000 kredit / bulan')
            ->assertSee('750.000 kredit / bulan')
            ->assertSee('75.000 kredit AI / siklus')
            ->assertSee('375.000 kredit AI / siklus (5×)')
            ->assertSee('750.000 kredit AI / siklus (10×)')
            ->assertSee('https://wa.me/628999888777', false);

        // Verify monthly cycle boundary at 1st 07:00 WIB
        $beforeReset = \Carbon\Carbon::create(2027, 1, 1, 6, 30, 0, 'Asia/Jakarta');
        $rangeBefore = $quota->getCurrentCycleRange($beforeReset);
        $this->assertSame('2026-12-01 07:00:00', $rangeBefore['cycle_start']->format('Y-m-d H:i:s'));
        $this->assertSame('2027-01-01 07:00:00', $rangeBefore['next_reset']->format('Y-m-d H:i:s'));
        $this->assertSame('1 Jan 2027, 07:00 WIB', $rangeBefore['next_reset_label']);

        $atReset = \Carbon\Carbon::create(2027, 1, 1, 7, 0, 0, 'Asia/Jakarta');
        $rangeAfter = $quota->getCurrentCycleRange($atReset);
        $this->assertSame('2027-01-01 07:00:00', $rangeAfter['cycle_start']->format('Y-m-d H:i:s'));
        $this->assertSame('2027-02-01 07:00:00', $rangeAfter['next_reset']->format('Y-m-d H:i:s'));
        $this->assertSame('1 Feb 2027, 07:00 WIB', $rangeAfter['next_reset_label']);
    }

    public function test_feature_gating_for_vision_whatsapp_teams_and_plans_comparison(): void
    {
        $freeUser = User::factory()->create(['plan' => 'free', 'email_verified_at' => now()]);
        $proUser = User::factory()->create(['plan' => 'pro', 'email_verified_at' => now()]);
        $ultraUser = User::factory()->create(['plan' => 'ultra', 'email_verified_at' => now()]);
        $adminUser = User::factory()->create(['role' => 'admin', 'plan' => 'free', 'email_verified_at' => now()]);

        // Capability helpers
        $this->assertFalse($freeUser->canUseVisionUpload());
        $this->assertFalse($freeUser->canUseWhatsappBot());
        $this->assertSame(1, $freeUser->getMaxTeams());

        $this->assertTrue($proUser->canUseVisionUpload());
        $this->assertTrue($proUser->canUseWhatsappBot());
        $this->assertSame(5, $proUser->getMaxTeams());

        $this->assertTrue($ultraUser->canUseVisionUpload());
        $this->assertTrue($ultraUser->canUseWhatsappBot());
        $this->assertNull($ultraUser->getMaxTeams());

        $this->assertTrue($adminUser->canUseVisionUpload());
        $this->assertTrue($adminUser->canUseWhatsappBot());
        $this->assertNull($adminUser->getMaxTeams());

        // Vision upload blocked for Free user on vibot.send and vita.analyze-file
        $fakeFile = \Illuminate\Http\UploadedFile::fake()->create('jadwal.jpg', 100, 'image/jpeg');
        $this->actingAs($freeUser)
            ->postJson(route('vibot.send'), [
                'message' => 'Baca jadwal ini',
                'attachments' => [$fakeFile],
            ])
            ->assertForbidden()
            ->assertJson([
                'feature_locked' => true,
                'upgrade_url' => route('plans.index'),
            ]);

        $this->actingAs($freeUser)
            ->postJson(route('vita.analyze-file'), [
                'file' => $fakeFile,
            ])
            ->assertForbidden()
            ->assertJson(['feature_locked' => true]);

        // Free user sees PRO badge on ViBOT & WA Pro/Ultra note on Profile
        $this->actingAs($freeUser)
            ->get(route('vibot.index'))
            ->assertOk()
            ->assertSee('data-vision-locked="true"', false)
            ->assertSee('vibot-pro-tag');

        $this->actingAs($freeUser)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Pengingat otomatis -30 menit');

        // /plans shows updated feature comparison table
        $this->actingAs($freeUser)
            ->get(route('plans.index'))
            ->assertOk()
            ->assertSee('Analisis Foto Jadwal (Vision)')
            ->assertSee('Pengingat &amp; Bot WhatsApp (-30 mnt)', false)
            ->assertSee('Maks. 1 tim')
            ->assertSee('Maks. 5 tim');

        // Multi-team: Free max 1, Pro can create multiple & switch via ?team=id, Ultra shows ∞
        $this->actingAs($freeUser)
            ->post(route('teams.store'), ['name' => 'Tim Free Pertama'])
            ->assertRedirect();
        $this->actingAs($freeUser)
            ->post(route('teams.store'), ['name' => 'Tim Free Kedua'])
            ->assertSessionHasErrors('team');
        $this->actingAs($freeUser)
            ->get(route('teams.index'))
            ->assertOk()
            ->assertSee('Tim Free Pertama')
            ->assertSee('1 / 1 tim');

        $this->actingAs($proUser)
            ->post(route('teams.store'), ['name' => 'Engineering Team'])
            ->assertRedirect();
        $this->actingAs($proUser)
            ->post(route('teams.store'), ['name' => 'Product Squad'])
            ->assertRedirect();

        $proTeams = $proUser->teams()->get();
        $this->assertCount(2, $proTeams);
        $engTeam = $proTeams->firstWhere('name', 'Engineering Team');

        // /teams shows directory grid with both teams & quota badge
        $this->actingAs($proUser)
            ->get(route('teams.index'))
            ->assertOk()
            ->assertSee('Engineering Team')
            ->assertSee('Product Squad')
            ->assertSee('2 / 5 tim')
            ->assertSee(route('teams.show', $engTeam));

        // /teams/{team} shows detail page with "Semua Tim" back link, and blocks non-members
        $this->actingAs($proUser)
            ->get(route('teams.show', $engTeam))
            ->assertOk()
            ->assertSee('Semua Tim')
            ->assertSee('Engineering Team')
            ->assertSee('Daftar Anggota')
            ->assertSee('Undang Anggota');

        $this->actingAs($freeUser)
            ->get(route('teams.show', $engTeam))
            ->assertForbidden();

        // /teams?undangan=KODE auto-opens join modal with prefilled code
        $this->actingAs($proUser)
            ->get(route('teams.index', ['undangan' => 'ABCD1234']))
            ->assertOk()
            ->assertSee('data-auto-open="true"', false)
            ->assertSee('ABCD1234');

        $this->actingAs($ultraUser)
            ->post(route('teams.store'), ['name' => 'Ultra Ops'])
            ->assertRedirect();
        $this->actingAs($ultraUser)
            ->get(route('teams.index'))
            ->assertOk()
            ->assertSee('Ultra Ops')
            ->assertSee('1 / ∞');

        // Export Laporan Tim (PDF) gating & rendering
        $this->assertFalse($freeUser->canExportTeamReport());
        $this->assertTrue($proUser->canExportTeamReport());
        $this->assertTrue($ultraUser->canExportTeamReport());
        $this->assertTrue($adminUser->canExportTeamReport());

        $freeTeam = $freeUser->teams()->first();
        $this->actingAs($freeUser)
            ->get(route('teams.show', $freeTeam))
            ->assertOk()
            ->assertSee('Export Laporan PDF')
            ->assertSee('teamReportUpgradeModal');

        $this->actingAs($freeUser)
            ->get(route('teams.report.pdf', $freeTeam))
            ->assertForbidden();

        $this->actingAs($proUser)
            ->get(route('teams.show', $engTeam))
            ->assertOk()
            ->assertSee(route('teams.report.pdf', $engTeam));

        $this->actingAs($proUser)
            ->get(route('teams.report.pdf', $engTeam))
            ->assertOk()
            ->assertSee('Laporan Ringkasan Mingguan Tim')
            ->assertSee('Engineering Team')
            ->assertSee('Rata-rata Digital Fatigue')
            ->assertSee('Total Jam Fokus Minggu Ini')
            ->assertSee('Anggota Berisiko Burnout')
            ->assertSee('Daftar Anggota &amp; Beban Kerja Mingguan', false)
            ->assertSee('Catatan &amp; Rekomendasi VITA', false);

        // Non-member Pro user cannot export someone else's team report
        $this->actingAs($proUser)
            ->get(route('teams.report.pdf', $freeTeam))
            ->assertForbidden();

        // /plans includes Export Laporan Tim (PDF)
        $this->actingAs($freeUser)
            ->get(route('plans.index'))
            ->assertOk()
            ->assertSee('Export Laporan Tim (PDF)');
    }
}
