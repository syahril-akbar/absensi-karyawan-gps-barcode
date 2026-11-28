<?php

namespace App\Http\Middleware;

use App\Console\Commands\MarkIncompleteAttendancesCommand;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class EnsureDailyIncompleteMarked
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            MarkIncompleteAttendancesCommand::runIfDue();
        } catch (Throwable) {
            // Jangan ganggu request utama bila pengecekan harian gagal sementara.
        }

        return $next($request);
    }
}
