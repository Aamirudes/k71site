<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Daily Automated PhonePe Settlement Clearing (~11:00 AM IST)
\Illuminate\Support\Facades\Schedule::command('settlements:process')
    ->dailyAt('11:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

// Auto-release abandoned online checkout stock every 15 minutes
\Illuminate\Support\Facades\Schedule::command('orders:release-unpaid-stock')
    ->everyFifteenMinutes()
    ->withoutOverlapping();

// Expire finished shorts boost campaigns every hour
\Illuminate\Support\Facades\Schedule::command('shorts:expire-boosts')
    ->hourly()
    ->withoutOverlapping();

// Recalculate 7-day weighted trending scores daily
\Illuminate\Support\Facades\Schedule::command('shorts:recalculate-trending')
    ->dailyAt('04:00')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

// Process vendor subscription expiries, grace periods & deduplicated reminders hourly
\Illuminate\Support\Facades\Schedule::command('subscriptions:process-expiry --trigger=scheduler')
    ->hourly()
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

// Daily private call recording retention & abandoned temp upload cleanup
\Illuminate\Support\Facades\Schedule::command('calls:cleanup-recordings')
    ->dailyAt('03:30')
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();

// Hourly MasterAdmin 5m/55m presence cycle sync, 8-9 PM IST auto-message & session expiry check
\Illuminate\Support\Facades\Schedule::command('k71:admin-automation-tick')
    ->everyMinute()
    ->timezone('Asia/Kolkata')
    ->withoutOverlapping();



