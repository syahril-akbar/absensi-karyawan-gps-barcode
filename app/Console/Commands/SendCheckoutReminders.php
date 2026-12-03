<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Services\WebPushService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendCheckoutReminders extends Command
{
    protected $signature = 'attendance:send-checkout-reminders';

    protected $description = 'Kirim pengingat Web Push kepada karyawan sebelum jam pulang jika belum absen pulang';

    public function handle(WebPushService $webPushService): int
    {
        if (empty(config('webpush.vapid.public_key')) || empty(config('webpush.vapid.private_key'))) {
            $this->warn('VAPID keys belum dikonfigurasi.');

            return self::SUCCESS;
        }

        $now = Carbon::now();
        $minutesBefore = max(1, (int) config('webpush.reminder_minutes_before', 10));

        $attendances = Attendance::query()
            ->with(['user.pushSubscriptions', 'shift'])
            ->whereDate('date', $now->toDateString())
            ->whereNotNull('time_in')
            ->whereNull('time_out')
            ->whereNull('checkout_reminded_at')
            ->whereHas('shift', fn ($q) => $q->whereNotNull('end_time'))
            ->whereHas('user.pushSubscriptions')
            ->get();

        $notifiedUsers = 0;

        foreach ($attendances as $attendance) {
            $shift = $attendance->shift;
            if (! $shift || ! $shift->appliesOn($now->dayOfWeekIso)) {
                continue;
            }

            $endAt = $now->copy()->setTimeFromTimeString((string) $shift->end_time);
            $remindAt = $endAt->copy()->subMinutes($minutesBefore);

            if ($now->lt($remindAt) || $now->gte($endAt)) {
                continue;
            }

            $delivered = $webPushService->sendToSubscriptions(
                $attendance->user->pushSubscriptions,
                [
                    'title' => 'Pengingat Absen & Logbook',
                    'body' => "{$minutesBefore} menit lagi menuju jam pulang ({$endAt->format('H:i')}). Jangan lupa absen pulang dan isi logbook hari ini.",
                    'url' => '/home',
                    'tag' => 'checkout-reminder-'.$now->toDateString(),
                ]
            );

            if ($delivered > 0) {
                $attendance->forceFill(['checkout_reminded_at' => $now])->save();
                $notifiedUsers++;
            }
        }

        $this->info("Pengingat pulang terkirim ke {$notifiedUsers} karyawan.");

        return self::SUCCESS;
    }
}
