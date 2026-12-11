<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Jadwal (scheduler)
|--------------------------------------------------------------------------
|
| Server production wajib menjalankan cron `php artisan schedule:run` tiap
| menit (lihat docs/DEPLOYMENT.md). Lokal: `php artisan schedule:work`.
|
*/

Schedule::command('itinerary:send-reminders')
    ->everyMinute()
    ->withoutOverlapping(5);
