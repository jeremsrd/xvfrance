<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Actus de la presse (flux RSS) ; sur O2switch, le cron `php artisan schedule:run` tourne chaque minute (README)
Schedule::command('xv:fetch-press-news')->everyThreeHours()->withoutOverlapping();
