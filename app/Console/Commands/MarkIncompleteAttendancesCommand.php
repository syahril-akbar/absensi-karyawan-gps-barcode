<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MarkIncompleteAttendancesCommand extends Command
{
    protected $signature = 'attendance:mark-incomplete';

    protected $description = 'Ubah status absensi hari sebelumnya menjadi Tidak Tuntas (incomplete) jika belum absen pulang.';

    public function handle(): int
    {
        $today = Carbon::today()->toDateString();

        $updated = DB::transaction(function () use ($today): int {
            return Attendance::query()
                ->whereDate('date', '<', $today)
                ->whereNull('time_out')
                ->whereIn('status', ['present', 'late'])
                ->update([
                    'status' => 'incomplete',
                    'updated_at' => now(),
                ]);
        });

        $this->info("Berhasil menandai {$updated} absensi sebagai incomplete.");

        return self::SUCCESS;
    }
}
