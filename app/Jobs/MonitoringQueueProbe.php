<?php

namespace App\Jobs;

use App\Services\MonitorProbes;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class MonitoringQueueProbe implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 15;

    public function __construct(public readonly string $probeId) {}

    public function handle(MonitorProbes $probes): void
    {
        $probes->completeQueue($this->probeId);
    }
}
