<?php

namespace App\Console\Commands;

use App\Services\Itinerary\ReminderService;
use Illuminate\Console\Command;

/**
 * Mengirim pengingat kegiatan yang jatuh tempo.
 *
 * Dijadwalkan tiap menit di routes/console.php. Di server, aktifkan cron:
 *   * * * * * cd /path/ke/app && php artisan schedule:run >> /dev/null 2>&1
 * Di lokal cukup: php artisan schedule:work
 */
class SendActivityReminders extends Command
{
    protected $signature = 'itinerary:send-reminders';

    protected $description = 'Kirim pengingat kegiatan trip yang sudah jatuh tempo';

    public function handle(ReminderService $reminders): int
    {
        $sent = $reminders->sendDue();

        if ($sent > 0) {
            $this->info("{$sent} pengingat dikirim.");
        }

        return self::SUCCESS;
    }
}
