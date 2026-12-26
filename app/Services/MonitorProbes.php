<?php

namespace App\Services;

use App\Jobs\MonitoringQueueProbe;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Throwable;

class MonitorProbes
{
    public const QUEUE = 'portfolio-monitoring';

    private const SMTP_KEY = 'portfolio:monitor:smtp:v1';

    private const QUEUE_KEY = 'portfolio:monitor:queue:v1';

    private const HEARTBEAT_KEY = 'portfolio:monitor:worker:v1';

    public function __construct(private readonly ContactResponder $responder) {}

    private function fingerprint(string $type): string
    {
        $settings = $type === 'smtp'
            ? config('mail.mailers.'.config('mail.default'), [])
            : config('queue.connections.'.config('queue.default'), []);

        return hash_hmac('sha256', serialize($settings), (string) config('app.key'));
    }

    public function smtpResult(): ?array
    {
        return $this->result(self::SMTP_KEY, 'smtp');
    }

    public function queueResult(): ?array
    {
        return $this->result(self::QUEUE_KEY, 'queue');
    }

    public function workerHeartbeat(): ?array
    {
        return $this->result(self::HEARTBEAT_KEY, 'queue');
    }

    // Called only by a worker explicitly listening on the dedicated monitoring queue.
    public function pulseWorker(): void
    {
        if (config('queue.connections.'.config('queue.default').'.driver') !== 'database') {
            return;
        }
        try {
            Cache::put(self::HEARTBEAT_KEY, [
                'fingerprint' => $this->fingerprint('queue'), 'checked_at' => now()->timestamp,
            ], now()->addDay());
            $probe = $this->queueResult();
            $state = $probe['state'] ?? null;
            $last = $probe['completed_at'] ?? $probe['requested_at'] ?? 0;
            if (! $probe || ($state !== 'pending' && now()->timestamp - $last >= 300)) {
                // This job only updates the monitoring result; no business jobs or emails.
                $this->requestQueue();
            }
        } catch (Throwable) {
            // An unavailable cache expires the heartbeat; the dashboard reports it without logging secrets.
        }
    }

    private function result(string $key, string $type): ?array
    {
        try {
            $result = Cache::get($key);

            return is_array($result) && ($result['fingerprint'] ?? null) === $this->fingerprint($type) ? $result : null;
        } catch (Throwable) {
            return null;
        }
    }

    public function checkSmtp(): bool
    {
        if (! $this->responder->enabled()) {
            return false;
        }
        $transport = null;
        $success = false;
        $start = hrtime(true);
        try {
            $transport = Mail::mailer()->getSymfonyTransport();
            if ($transport instanceof SmtpTransport && $transport->getStream() instanceof SocketStream) {
                // Only establish the configured SMTP session; never issue MAIL FROM / RCPT TO / DATA.
                $transport->getStream()->setTimeout(5);
                $transport->start();
                $success = true;
            }
        } catch (Throwable) {
            // Errors can contain SMTP credentials or account details; never display or log them here.
        } finally {
            if ($transport instanceof SmtpTransport) {
                try {
                    $transport->stop();
                } catch (Throwable) {
                    // The connection result above is independent of a failed QUIT.
                }
            }
        }

        try {
            Cache::put(self::SMTP_KEY, [
                'fingerprint' => $this->fingerprint('smtp'), 'success' => $success,
                'checked_at' => now()->timestamp, 'ms' => round((hrtime(true) - $start) / 1000000, 1),
            ], now()->addDay());
        } catch (Throwable) {
            // The direct result remains valid even if cache persistence is unavailable.
        }

        return $success;
    }

    public function requestQueue(): bool
    {
        if (config('queue.connections.'.config('queue.default').'.driver') !== 'database'
            || in_array(config('cache.stores.'.config('cache.default').'.driver'), ['array', 'null'], true)) {
            return false;
        }

        try {
            $lock = Cache::lock(self::QUEUE_KEY.':lock', 15);
            if (! $lock->get()) {
                return false;
            }
            try {
                $previous = $this->queueResult();
                if (($previous['state'] ?? null) === 'pending') {
                    return false;
                }
                $id = (string) Str::uuid();
                $result = ['fingerprint' => $this->fingerprint('queue'), 'id' => $id, 'state' => 'pending', 'requested_at' => now()->timestamp];
                if (! Cache::put(self::QUEUE_KEY, $result, now()->addDay())) {
                    return false;
                }
                try {
                    Queue::connection()->pushOn(self::QUEUE, new MonitoringQueueProbe($id));
                } catch (Throwable) {
                    Cache::put(self::QUEUE_KEY, array_merge($result, ['state' => 'failed']), now()->addDay());

                    return false;
                }

                return true;
            } finally {
                $lock->release();
            }
        } catch (Throwable) {
            return false;
        }
    }

    public function completeQueue(string $id): void
    {
        $pending = $this->queueResult();
        if (($pending['state'] ?? null) === 'pending' && ($pending['id'] ?? null) === $id) {
            Cache::put(self::QUEUE_KEY, array_merge($pending, [
                'state' => 'complete', 'completed_at' => now()->timestamp,
            ]), now()->addDay());
        }
    }
}
