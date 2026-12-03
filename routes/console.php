<?php

use App\Services\WeatherService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:fetch-headlines')->everyThirtyMinutes()->withoutOverlapping();
Schedule::call(fn () => app(WeatherService::class)->warmCache())->everyThirtyMinutes();
