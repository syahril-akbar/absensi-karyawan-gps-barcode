<?php

namespace App\Http\Controllers;

use App\Services\LogbookIntegrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LogbookSsoController extends Controller
{
    public function __invoke(Request $request, LogbookIntegrationService $logbook): RedirectResponse
    {
        $user = $request->user()->loadMissing('division');

        return redirect()->away($logbook->generateSsoLaunchUrl($user));
    }
}
