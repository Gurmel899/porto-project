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

Artisan::command('portfolio:schema-ready', function (): int {
    try {
        $migrator = app('migrator');
        $ready = $migrator->repositoryExists()
            && array_diff(array_keys($migrator->getMigrationFiles(database_path('migrations'))), $migrator->getRepository()->getRan()) === [];
    } catch (Throwable) {
        $ready = false;
    }
    $this->line($ready ? 'schema ready' : 'schema unavailable or pending migrations');

    return $ready ? 0 : 1;
})->purpose('Check schema migration completeness without changing the database');
