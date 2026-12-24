<?php

namespace App\Console\Commands;

use App\Models\ActiveSchedule;
use App\Services\WhatsAppService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendWaReminders extends Command
{
    protected $signature = 'vita:send-wa-reminders';

    protected $description = 'Kirim pengingat WhatsApp setiap 15 menit (H-30, H-15, H-0) sebelum jadwal Aktivitas Harian dan Olahraga dimulai.';

    public function handle(WhatsAppService $whatsapp): int
    {
        $now = CarbonImmutable::now('Asia/Jakarta');

        $schedules = ActiveSchedule::query()
            ->unfinished()
            ->whereIn('category', ['deep_work', 'leisure', 'gym'])
            ->whereNotNull('start_time')
            ->whereHas('user', function ($query): void {
                $query->whereNotNull('phone_number')
                    ->whereNotNull('phone_verified_at');
            })
            ->with('user')
            ->get();

        $sentCount = 0;

        foreach ($schedules as $schedule) {
            $user = $schedule->user;
            if ($user === null || blank($user->phone_number) || $user->phone_verified_at === null || ! $user->canUseWhatsappBot()) {
                continue;
            }

            if ($schedule->wa_notified_at !== null && $schedule->wa_notified_at->diffInMinutes($now) < 14) {
                continue;
            }

            $occurrence = $schedule->currentOccurrence($now)->setTimezone('Asia/Jakarta');
            $minutesUntilStart = $now->diffInMinutes($occurrence, false);

            $matchesInterval = abs($minutesUntilStart - 30) <= 1
                || abs($minutesUntilStart - 15) <= 1
                || abs($minutesUntilStart) <= 1;

            if (! $matchesInterval) {
                continue;
            }

            $timeRange = $schedule->formattedTimeRange();
            $timeLabel = $timeRange !== null
                ? str_replace(' - ', ' – ', $timeRange)
                : $occurrence->format('H:i');

            $message = implode("\n", [
                '🔔 *PENGINGAT JADWAL VITA*',
                '━━━━━━━━━━━━━━━━━━',
                "📌 *{$schedule->title}*",
                "⏰ Jam: *{$timeLabel}*",
                '━━━━━━━━━━━━━━━━━━',
                'Balas pesan ini jika kamu ingin:',
                '• *Ubah jadwal* (geser jam/hari)',
                '• *Batalkan* kegiatan ini',
                '',
                '_Jika tidak ada balasan, jadwal akan tetap berjalan seperti biasa._',
                '_— Notifikasi otomatis VITA_',
            ]);

            if ($whatsapp->sendMessage($user->phone_number, $message, withWatermark: false)) {
                $schedule->update(['wa_notified_at' => now()]);
                $conversation = $user->vibotConversations()->firstOrCreate([
                    'title' => 'WhatsApp Bot',
                ]);
                $conversation->messages()->create([
                    'role' => 'assistant',
                    'content' => $message,
                ]);
                $conversation->touch();
                $sentCount++;
            }
        }

        $this->info("Pengingat WhatsApp terkirim: {$sentCount}");

        return self::SUCCESS;
    }
}
