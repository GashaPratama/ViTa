<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetVitaPlanCommand extends Command
{
    protected $signature = 'vita:set-plan {email : Email pengguna VITA} {plan : Paket target (free, pro, atau ultra)} {--days= : Opsional masa aktif dalam hari untuk paket pro atau ultra}';

    protected $description = 'Ubah paket langganan VITA pengguna secara manual (free, pro, atau ultra)';

    public function handle(): int
    {
        $email = mb_strtolower(trim((string) $this->argument('email')));
        $plan = mb_strtolower(trim((string) $this->argument('plan')));

        if (! in_array($plan, ['free', 'pro', 'ultra'], true)) {
            $this->error('Plan harus bernilai "free", "pro", atau "ultra".');

            return self::FAILURE;
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($user === null) {
            $this->error("Pengguna dengan email {$email} tidak ditemukan.");

            return self::FAILURE;
        }

        $days = $this->option('days');
        $expiresAt = null;
        if (in_array($plan, ['pro', 'ultra'], true) && $days !== null && is_numeric($days) && (int) $days > 0) {
            $expiresAt = now()->addDays((int) $days);
        }

        $user->update([
            'plan' => $plan,
            'plan_expires_at' => $expiresAt,
        ]);

        $expiryNote = $expiresAt ? ' (berlaku hingga '.$expiresAt->format('d M Y H:i').')' : '';
        $this->info("Paket {$user->name} ({$user->email}) berhasil diubah ke ".strtoupper($plan).$expiryNote.'.');

        return self::SUCCESS;
    }
}
