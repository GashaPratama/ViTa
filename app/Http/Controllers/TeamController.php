<?php

namespace App\Http\Controllers;

use App\Models\ActiveSchedule;
use App\Models\HealthProfile;
use App\Models\Team;
use App\Models\TeamMember;
use App\Services\FatigueScoreService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TeamController extends Controller
{
    public function index(Request $request, FatigueScoreService $fatigueScoreService): View
    {
        $user = $request->user();
        $teams = $user->teams()
            ->with([
                'members.user.healthProfile',
                'members.user.healthAssessments' => fn ($query) => $query->latest()->limit(1),
            ])
            ->orderByDesc('team_members.joined_at')
            ->orderByDesc('teams.id')
            ->get();

        $maxTeams = $user->getMaxTeams();
        $canAddTeam = $maxTeams === null || $teams->count() < $maxTeams;
        $invitePrefill = is_string($request->query('undangan'))
            ? Team::normalizedInviteCode($request->query('undangan'))
            : '';

        $teamCards = [];
        foreach ($teams as $listedTeam) {
            $scores = [];
            foreach ($listedTeam->members as $member) {
                if ($member->user !== null) {
                    $scores[] = $fatigueScoreService->calculateForUser($member->user)['score'];
                }
            }
            $avgFatigue = $scores === [] ? null : (int) round(array_sum($scores) / count($scores));

            $teamCards[$listedTeam->id] = [
                'member_count' => $listedTeam->members->count(),
                'max_members' => $listedTeam->max_members,
                'role' => $listedTeam->pivot?->role === 'leader' ? 'Team Lead' : 'Anggota',
                'is_leader' => $listedTeam->pivot?->role === 'leader',
                'avg_fatigue' => $avgFatigue,
            ];
        }

        return view('teams.index', [
            'teams' => $teams,
            'teamCards' => $teamCards,
            'maxTeams' => $maxTeams,
            'canAddTeam' => $canAddTeam,
            'invitePrefill' => $invitePrefill,
        ]);
    }

    public function show(Request $request, Team $team, FatigueScoreService $fatigueScoreService): View
    {
        $user = $request->user();
        $isMember = $team->members()->where('user_id', $user->id)->exists();
        abort_unless($isMember || $user->isAdmin(), 403);

        $analytics = $this->buildTeamAnalytics($team, $fatigueScoreService);
        $currentMembership = $team->members->firstWhere('user_id', $user->id);

        return view('teams.show', [
            'team' => $team,
            'currentMembership' => $currentMembership,
            'isLeader' => $currentMembership?->role === 'leader',
            'isFull' => $team->max_members !== null && $team->members->count() >= $team->max_members,
            'inviteUrl' => url('/teams?undangan='.str_replace('-', '', $team->invite_code)),
            ...$analytics,
        ]);
    }

    public function reportPdf(Request $request, Team $team, FatigueScoreService $fatigueScoreService): View
    {
        $user = $request->user();
        $isMember = $team->members()->where('user_id', $user->id)->exists();
        abort_unless($isMember || $user->isAdmin(), 403);
        abort_unless($user->canExportTeamReport(), 403, 'Fitur Export Laporan Tim (PDF) tersedia untuk paket Pro & Ultra.');

        $analytics = $this->buildTeamAnalytics($team, $fatigueScoreService);
        $printedAt = now('Asia/Jakarta');
        $periodStart = $printedAt->copy()->subDays(6);
        $periodLabel = $periodStart->locale('id')->isoFormat('D MMM YYYY').' – '.$printedAt->locale('id')->isoFormat('D MMM YYYY');
        $printedAtLabel = $printedAt->locale('id')->isoFormat('D MMM YYYY, HH:mm').' WIB';
        $teamLeadName = $team->members->firstWhere('role', 'leader')?->user?->name ?? 'Belum ditentukan';

        $recommendations = [];
        if ($analytics['burnoutRiskCount'] > 0) {
            $recommendations[] = "Terdapat {$analytics['burnoutRiskCount']} anggota dengan skor Digital Fatigue ≥ 70/100 (Kritis). Disarankan menyeimbangkan distribusi beban fokus minggu ini dan menyisipkan jeda pemulihan 15 menit melalui Burnout Shield.";
        }
        if ($analytics['overtimeRiskHours'] > 0) {
            $formattedOvertime = number_format($analytics['overtimeRiskHours'], 1, ',', '.');
            $recommendations[] = "Terdeteksi estimasi {$formattedOvertime} jam fokus di luar jam layar aktif atau pada hari libur. Pertimbangkan menggeser blok kerja non-mendesak ke jam produktif reguler.";
        }
        if ($recommendations === []) {
            $recommendations[] = 'Ritme beban fokus dan tingkat kelelahan digital tim berada pada rentang yang seimbang. Pertahankan kebiasaan jeda singkat dan jadwal pemulihan olahraga rutin.';
        }
        $recommendations[] = 'Gunakan Pusat Persetujuan VITA setiap awal pekan untuk meninjau draf fokus tim agar alokasi energi tetap proporsional.';

        return view('teams.report-pdf', [
            'team' => $team,
            'teamLeadName' => $teamLeadName,
            'periodLabel' => $periodLabel,
            'printedAtLabel' => $printedAtLabel,
            'recommendations' => $recommendations,
            ...$analytics,
        ]);
    }

    /**
     * @return array{
     *     memberMetrics: array<int, array{fatigue: int, focus_hours: float}>,
     *     avgFatigue: ?int,
     *     fatigueStatus: string,
     *     burnoutRiskCount: int,
     *     totalFocusHours: float,
     *     overtimeRiskHours: float
     * }
     */
    private function buildTeamAnalytics(Team $team, FatigueScoreService $fatigueScoreService): array
    {
        $team->load([
            'members.user.healthProfile',
            'members.user.healthAssessments' => fn ($query) => $query->latest()->limit(1),
            'members.user.activeSchedules' => fn ($query) => $query->where('category', 'deep_work')->unfinished(),
        ]);

        $dayCodes = [
            'Monday' => 'Mon',
            'Tuesday' => 'Tue',
            'Wednesday' => 'Wed',
            'Thursday' => 'Thu',
            'Friday' => 'Fri',
            'Saturday' => 'Sat',
            'Sunday' => 'Sun',
        ];

        $fatigueScores = [];
        $burnoutRiskCount = 0;
        $totalFocusMinutes = 0;
        $overtimeRiskMinutes = 0;
        $memberMetrics = [];

        foreach ($team->members as $member) {
            $memberUser = $member->user;
            if ($memberUser === null) {
                continue;
            }
            $fatigue = $fatigueScoreService->calculateForUser($memberUser)['score'];
            $fatigueScores[] = $fatigue;
            if ($fatigue >= 70) {
                $burnoutRiskCount++;
            }

            $profile = $memberUser->healthProfile;
            $workDays = $profile?->effectiveWorkDays() ?? HealthProfile::DEFAULT_WORK_DAYS;
            $screenStart = ($profile !== null && $profile->screen_start !== null)
                ? $this->minutesAfterMidnight($profile->screen_start)
                : null;
            $screenEnd = ($profile !== null && $profile->screen_end !== null)
                ? $this->minutesAfterMidnight($profile->screen_end)
                : null;

            $memberFocusMinutes = 0;
            foreach ($memberUser->activeSchedules as $schedule) {
                $memberFocusMinutes += (int) $schedule->duration_minutes;
                $totalFocusMinutes += (int) $schedule->duration_minutes;

                if ($this->isOvertimeRisk($schedule, $fatigue, $workDays, $dayCodes, $screenStart, $screenEnd)) {
                    $overtimeRiskMinutes += (int) $schedule->duration_minutes;
                }
            }

            $memberMetrics[$member->id] = [
                'fatigue' => $fatigue,
                'focus_hours' => round($memberFocusMinutes / 60, 1),
            ];
        }

        $avgFatigue = $fatigueScores === []
            ? null
            : (int) round(array_sum($fatigueScores) / count($fatigueScores));

        $fatigueStatus = match (true) {
            $avgFatigue === null => 'Belum ada data',
            $avgFatigue >= 70 => 'Kritis',
            $avgFatigue >= 45 => 'Waspada',
            default => 'Aman',
        };

        return [
            'memberMetrics' => $memberMetrics,
            'avgFatigue' => $avgFatigue,
            'fatigueStatus' => $fatigueStatus,
            'burnoutRiskCount' => $burnoutRiskCount,
            'totalFocusHours' => round($totalFocusMinutes / 60, 1),
            'overtimeRiskHours' => round($overtimeRiskMinutes / 60, 1),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $maxTeams = $user->getMaxTeams();
        $currentTeamCount = $user->teams()->count();

        if ($maxTeams !== null && $currentTeamCount >= $maxTeams) {
            return back()
                ->withErrors(['team' => "Batas tim untuk paketmu sudah tercapai (maks. {$maxTeams} tim). Upgrade paket di Paket & Kuota AI untuk kapasitas lebih besar."])
                ->with('upgrade_url', route('plans.index'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['nullable', 'string', 'max:80'],
            'max_members' => ['nullable', 'integer', 'min:2', 'max:500'],
        ]);

        $createdTeam = DB::transaction(function () use ($user, $validated): Team {
            $team = Team::query()->create([
                'name' => trim($validated['name']),
                'category' => isset($validated['category']) && trim($validated['category']) !== ''
                    ? trim($validated['category'])
                    : null,
                'invite_code' => Team::generateUniqueInviteCode(),
                'max_members' => $validated['max_members'] ?? null,
                'owner_id' => $user->id,
            ]);

            $team->members()->create([
                'user_id' => $user->id,
                'role' => 'leader',
                'joined_at' => now(),
            ]);

            return $team;
        });

        return redirect()->route('teams.show', $createdTeam)->with('status', 'Tim kerja berhasil dibuat.');
    }

    public function join(Request $request): RedirectResponse
    {
        $user = $request->user();
        $maxTeams = $user->getMaxTeams();
        if ($maxTeams !== null && $user->teams()->count() >= $maxTeams) {
            throw ValidationException::withMessages([
                'invite_code' => "Batas kapasitas tim untuk paketmu sudah tercapai (maks. {$maxTeams} tim). Upgrade paket di Paket & Kuota AI untuk bergabung ke lebih banyak tim.",
            ]);
        }

        $validated = $request->validate([
            'invite_code' => ['required', 'string', 'max:32'],
        ]);

        $normalized = Team::normalizedInviteCode($validated['invite_code']);
        if ($normalized === '') {
            throw ValidationException::withMessages([
                'invite_code' => 'Masukkan kode undangan tim yang valid.',
            ]);
        }

        $joinedTeam = DB::transaction(function () use ($user, $normalized): Team {
            $team = Team::query()
                ->whereRaw("REPLACE(UPPER(invite_code), '-', '') = ?", [$normalized])
                ->lockForUpdate()
                ->first();

            if ($team === null) {
                throw ValidationException::withMessages([
                    'invite_code' => 'Kode undangan tim tidak ditemukan.',
                ]);
            }

            if ($team->members()->where('user_id', $user->id)->exists()) {
                throw ValidationException::withMessages([
                    'invite_code' => 'Kamu sudah tergabung di tim ini.',
                ]);
            }

            $memberCount = $team->members()->lockForUpdate()->count();
            if ($team->max_members !== null && $memberCount >= $team->max_members) {
                throw ValidationException::withMessages([
                    'invite_code' => 'Tim sudah penuh dan tidak dapat menerima anggota baru saat ini.',
                ]);
            }

            $team->members()->create([
                'user_id' => $user->id,
                'role' => 'member',
                'joined_at' => now(),
            ]);

            return $team;
        });

        return redirect()->route('teams.show', $joinedTeam)->with('status', 'Berhasil bergabung ke tim kerja.');
    }

    public function regenerateCode(Request $request, Team $team): RedirectResponse
    {
        $this->authorizeLeader($request, $team);

        $team->update([
            'invite_code' => Team::generateUniqueInviteCode(),
        ]);

        return back()->with('status', 'Kode undangan tim berhasil diperbarui.');
    }

    public function promote(Request $request, Team $team, TeamMember $member): RedirectResponse
    {
        abort_unless($member->team_id === $team->id, 404);
        $leader = $this->authorizeLeader($request, $team);

        if ($member->id === $leader->id) {
            return back();
        }

        DB::transaction(function () use ($team, $leader, $member): void {
            $leader->update(['role' => 'member']);
            $member->update(['role' => 'leader']);
            $team->update(['owner_id' => $member->user_id]);
        });

        return back()->with('status', ($member->user?->name ?? 'Anggota').' kini menjadi Team Lead.');
    }

    public function removeMember(Request $request, Team $team, TeamMember $member): RedirectResponse
    {
        abort_unless($member->team_id === $team->id, 404);

        $user = $request->user();
        $actorMembership = $team->members()->where('user_id', $user->id)->firstOrFail();
        $isSelf = $member->user_id === $user->id;

        if (! $isSelf && $actorMembership->role !== 'leader') {
            abort(403);
        }

        if ($member->role === 'leader') {
            $otherMembersCount = $team->members()->where('id', '!=', $member->id)->count();
            if ($otherMembersCount > 0) {
                throw ValidationException::withMessages([
                    'member' => 'Tunjuk anggota lain sebagai Team Lead terlebih dahulu sebelum keluar dari tim.',
                ]);
            }

            $team->delete();

            return redirect()->route('teams.index')->with('status', 'Tim kerja dibubarkan karena tidak ada anggota tersisa.');
        }

        $member->delete();

        if (! $isSelf) {
            return redirect()->route('teams.show', $team)->with('status', 'Anggota berhasil dikeluarkan dari tim.');
        }

        return redirect()->route('teams.index')->with('status', 'Kamu telah keluar dari tim kerja.');
    }

    private function authorizeLeader(Request $request, Team $team): TeamMember
    {
        $membership = $team->members()->where('user_id', $request->user()->id)->first();
        abort_unless($membership !== null && $membership->role === 'leader', 403);

        return $membership;
    }

    /**
     * @param  list<string>  $workDays
     * @param  array<string, string>  $dayCodes
     */
    private function isOvertimeRisk(
        ActiveSchedule $schedule,
        ?int $fatigue,
        array $workDays,
        array $dayCodes,
        ?int $screenStart,
        ?int $screenEnd,
    ): bool {
        if ($fatigue !== null && $fatigue >= 70) {
            return true;
        }

        $dayCode = $dayCodes[$schedule->day_of_week] ?? null;
        if ($dayCode !== null && ! in_array($dayCode, $workDays, true)) {
            return true;
        }

        if ($schedule->start_time !== null && $screenStart !== null && $screenEnd !== null) {
            $startMinutes = $this->minutesAfterMidnight($schedule->start_time);
            $endMinutes = $startMinutes + ($schedule->duration_minutes ?? 60);
            if ($startMinutes < $screenStart || $endMinutes > $screenEnd) {
                return true;
            }
        }

        return false;
    }

    private function minutesAfterMidnight(string $time): int
    {
        [$hour, $minute] = array_map('intval', explode(':', substr($time, 0, 5)));

        return ($hour * 60) + $minute;
    }
}
