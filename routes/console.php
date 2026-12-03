<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('attendance:mark-incomplete')->dailyAt('00:15');
Schedule::command('attendance:send-checkout-reminders')->everyMinute()->withoutOverlapping();
