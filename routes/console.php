<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bookings:complete-ended')->everyMinute()->withoutOverlapping(5);
Schedule::command('bookings:release-completed-sandbox')
    ->everyMinute()
    ->environments(['local'])
    ->withoutOverlapping(10);
