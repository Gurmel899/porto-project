<?php

use App\Services\Readiness;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('portfolio:readiness', function (): int {
    $ready = app(Readiness::class)->isReady();
    $this->line($ready ? 'ready' : 'unavailable');

    return $ready ? 0 : 1;
})->purpose('Check read-only application readiness');
