<?php

namespace App\Http\Controllers;

use App\Models\GymRecommendation;
use App\Services\VitaAgentService;
use App\Services\WeeklySchedule;
use App\Services\WorkBalanceMetrics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class GymApprovalController extends Controller
{
    public function index(Request $request, WorkBalanceMetrics $metrics): View
    {
        $filter = $request->validate([
            'category' => ['nullable', 'in:deep_work,gym,eye_break,meal_reminder'],
        ])['category'] ?? null;
        $recommendations = $request->user()
            ->gymRecommendations()
            ->with('replacedSchedule')
            ->latest()
            ->get();

        return view('approvals', [
            'pendingRecommendations' => $recommendations->where('status', 'pending')
                ->when($filter, fn ($items) => $items->where('activity_category', $filter)),
            'reviewedRecommendations' => $recommendations->whereIn('status', ['approved', 'rejected']),
            'agentLogs' => $request->user()->agentLogs()->latest()->limit(50)->get(),
            'selectedCategory' => $filter,
            ...$metrics->forUser($request->user()),
        ]);
    }

    public function approve(
        Request $request,
        GymRecommendation $rec,
        VitaAgentService $agent,
    ): JsonResponse|RedirectResponse {
        $ownedRecommendation = $request->user()
            ->gymRecommendations()
            ->findOrFail($rec->getKey());
        $overrides = $request->validate([
            'day_of_week' => ['sometimes', 'required', 'in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday'],
            'start_time' => ['sometimes', 'required', 'date_format:H:i'],
            'duration_minutes' => ['sometimes', 'required', 'integer', in_array($ownedRecommendation->activity_category, ['eye_break', 'meal_reminder'], true) ? 'between:1,180' : 'between:15,180'],
            'workout_type' => ['sometimes', 'required', 'string', 'max:120'],
            'focus_area' => ['sometimes', $ownedRecommendation->activity_category === 'gym' ? 'nullable' : 'prohibited', 'string', 'max:255'],
            'location' => ['sometimes', $ownedRecommendation->activity_category === 'gym' ? 'nullable' : 'prohibited', 'string', 'max:255'],
        ]);

        $agent->approveGymRecommendation($ownedRecommendation, $overrides);

        return $this->decisionResponse($request, 'Rekomendasi disetujui dan ditambahkan ke jadwal aktif.');
    }

    public function reject(
        Request $request,
        GymRecommendation $rec,
        VitaAgentService $agent,
    ): JsonResponse|RedirectResponse {
        $ownedRecommendation = $request->user()
            ->gymRecommendations()
            ->findOrFail($rec->getKey());

        $agent->rejectGymRecommendation($ownedRecommendation);

        return $this->decisionResponse($request, 'Rekomendasi ditolak dan tidak ditambahkan ke jadwal aktif.');
    }

    private function decisionResponse(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'pending_count' => $request->user()->gymRecommendations()->where('status', 'pending')->count(),
            ]);
        }

        return back()->with('status', $message);
    }

    public function downloadCalendar(Request $request): Response
    {
        return $this->calendarResponse($request);
    }

    public function downloadSportCalendar(Request $request): Response
    {
        return $this->calendarResponse($request, 'gym');
    }

    private function calendarResponse(Request $request, ?string $category = null): Response
    {
        $schedules = $request->user()->activeSchedules()
            ->unfinished()
            ->when($category, fn ($query) => $query->where('category', $category))
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get();
        $weekdays = [
            'Monday' => 0,
            'Tuesday' => 1,
            'Wednesday' => 2,
            'Thursday' => 3,
            'Friday' => 4,
            'Saturday' => 5,
            'Sunday' => 6,
        ];
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//VITA//Active Schedule//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
        ];

        foreach ($schedules as $schedule) {
            $weekday = $weekdays[$schedule->day_of_week] ?? null;

            if ($weekday === null) {
                continue;
            }

            $start = in_array($schedule->category, ['gym', 'deep_work'], true)
                ? $schedule->plannedOccurrence()
                : WeeklySchedule::nextOccurrence($schedule->day_of_week, $schedule->start_time);
            $end = $start->addMinutes($schedule->duration_minutes);
            $lines = [
                ...$lines,
                'BEGIN:VEVENT',
                'UID:vita-schedule-'.$schedule->id.'@vita-agent.id',
                'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
                'DTSTART:'.$start->copy()->utc()->format('Ymd\THis\Z'),
                'DTEND:'.$end->utc()->format('Ymd\THis\Z'),
                'SUMMARY:'.$this->escapeCalendarText($schedule->title),
            ];
            if (in_array($schedule->category, ['eye_break', 'meal_reminder'], true)) {
                $lines[] = 'RRULE:FREQ=WEEKLY';
            }
            if ($schedule->focus_area !== null) {
                $lines[] = 'DESCRIPTION:'.$this->escapeCalendarText('Fokus latihan: '.$schedule->focus_area);
            }
            if ($schedule->location !== null) {
                $lines[] = 'LOCATION:'.$this->escapeCalendarText($schedule->location);
            }
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n")
            ->header('Content-Type', 'text/calendar; charset=utf-8')
            ->header('Content-Disposition', 'attachment; filename="vita-schedule.ics"');
    }

    private function escapeCalendarText(string $text): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $text,
        );
    }
}
