<?php

namespace App\Console\Commands;

use App\Models\Division;
use App\Models\User;
use App\Services\LogbookIntegrationService;
use Illuminate\Console\Command;

class SyncLogbookFromAbsensi extends Command
{
    protected $signature = 'logbook:bulk-sync';

    protected $description = 'Sinkronkan seluruh divisi dan pengguna dari Absensi ke Logbook Magang';

    public function handle(LogbookIntegrationService $logbook): int
    {
        $divisions = Division::query()->orderBy('name')->get();
        foreach ($divisions as $division) {
            $logbook->syncUnitToLogbook($division->name);
        }
        $this->info("Divisi disinkronkan: {$divisions->count()}");

        $users = User::query()->with('division')->orderBy('id')->get();
        foreach ($users as $user) {
            $firstDate = $user->attendances()->min('date') ?: $user->created_at?->toDateString();
            $logbook->syncUserToLogbook($user, true, true, $firstDate ? (string) $firstDate : null);
        }
        $this->info("Pengguna disinkronkan: {$users->count()}");

        $logbook->syncHolidaysToLogbook();
        $this->info('Hari libur disinkronkan.');

        return self::SUCCESS;
    }
}
