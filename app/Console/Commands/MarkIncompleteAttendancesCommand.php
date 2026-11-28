<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class MarkIncompleteAttendancesCommand extends Command
{
    protected $signature = 'attendance:mark-incomplete';

    protected $description = 'Ubah status absensi hari sebelumnya menjadi Tidak Tuntas (incomplete) jika belum absen pulang.';

    public function handle(): int
    {
        $updated = self::markPastIncomplete();
        Cache::put(self::cacheKey(Carbon::today()->toDateString()), true, now()->endOfDay());

        $this->info("Berhasil menandai {$updated} absensi sebagai incomplete.");

        return self::SUCCESS;
    }

    public static function runIfDue(): void
    {
        $today = Carbon::today()->toDateString();

        if (! Cache::add(self::cacheKey($today), true, now()->endOfDay())) {
            return;
        }

        self::markPastIncomplete();
    }

    public static function markPastIncomplete(): int
    {
        $today = Carbon::today()->toDateString();

        return DB::transaction(function () use ($today): int {
            return Attendance::query()
                ->whereDate('date', '<', $today)
                ->whereNull('time_out')
                ->whereIn('status', ['present', 'late'])
                ->update([
                    'status' => 'incomplete',
                    'updated_at' => now(),
                ]);
        });
    }

    private static function cacheKey(string $today): string
    {
        return "attendance:incomplete_marked:{$today}";
    }
}
