<?php

namespace App\Providers;

use App\Models\User;
use App\Services\MonitorProbes;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('access-admin', fn (User $user): bool => $user->is_admin === true);

        $lastPulse = 0;
        Queue::looping(function (Looping $event) use (&$lastPulse): void {
            if ($event->connectionName !== config('queue.default')
                || ! in_array(MonitorProbes::QUEUE, array_map('trim', explode(',', (string) $event->queue)), true)
                || time() - $lastPulse < 10) {
                return;
            }
            $lastPulse = time();
            app(MonitorProbes::class)->pulseWorker();
        });
    }
}
