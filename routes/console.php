<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use App\Jobs\RunBackup;
use Illuminate\Support\Facades\Schedule;

Schedule::command('app:monitor-system-health')->hourly();
Schedule::command('app:notify-upcoming-agenda')->dailyAt('07:00');
Schedule::job(new RunBackup)->dailyAt('02:00');
