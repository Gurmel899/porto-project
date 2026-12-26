<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

class OperationalTelemetry
{
    private const LIMIT = 524288;

    public function request(Request $request, int $status, float $duration): void
    {
        $route = $request->route();
        $method = $request->method();
        $this->write('http.request', [
            'id' => $this->requestId($request),
            'route' => is_object($route) ? ($route->getName() ?? 'unnamed') : 'unmatched',
            'method' => in_array($method, ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'], true) ? $method : 'OTHER',
            'status' => $status,
            'duration_ms' => round(max(0, $duration), 1),
        ]);
    }

    public function exception(Throwable $exception, ?Request $request): void
    {
        $category = match (true) {
            $exception instanceof QueryException, $exception instanceof \PDOException => 'database',
            $exception instanceof TransportExceptionInterface => 'smtp',
            $exception instanceof \TypeError, $exception instanceof \Error => 'runtime',
            default => 'application',
        };
        $source = null;
        $root = realpath(app_path());
        $file = realpath($exception->getFile());
        if ($root && $file && str_starts_with($file, $root.DIRECTORY_SEPARATOR)) {
            $relative = 'app/'.str_replace(DIRECTORY_SEPARATOR, '/', substr($file, strlen($root) + 1));
            if (preg_match('#^app/[A-Za-z0-9_/]+\.php$#D', $relative)) {
                $source = $relative.':'.$exception->getLine();
            }
        }

        $this->write('app.exception', [
            'id' => $request ? $this->requestId($request) : null,
            'category' => $category,
            'source' => $source,
        ], 'error');
    }

    private function requestId(Request $request): ?string
    {
        $id = $request->attributes->get('portfolio_request_id');

        return is_string($id) && Str::isUuid($id) ? $id : null;
    }

    private function write(string $event, array $context, string $level = 'info'): void
    {
        try {
            // Only constructed fields are written, never request data or the exception itself.
            Log::channel('observability')->log($level, $event, ['at' => now()->timestamp] + $context);
        } catch (Throwable) {
            // Observability must not turn a successful application response into a failure.
        }
    }

    public function summary(?string $directory = null): array
    {
        $directory ??= config('app.env') === 'testing' ? storage_path('logs/testing-observability') : storage_path('logs');
        $now = now()->timestamp;
        $cutoff = $now - 900;
        $dates = [today()->format('Y-m-d'), today()->subDay()->format('Y-m-d')];
        $durations = [];
        $errors = 0;
        $clients = 0;
        $exceptions = [];
        $truncated = false;
        $available = false;
        foreach ($dates as $date) {
            $file = $directory.'/observability-'.$date.'.log';
            if (is_link($file) || ! is_file($file) || ! is_readable($file)) {
                continue;
            }
            $handle = @fopen($file, 'rb');
            if (! $handle) {
                continue;
            }
            try {
                $size = fstat($handle)['size'] ?? 0;
                $offset = max(0, $size - self::LIMIT);
                if (fseek($handle, $offset) !== 0) {
                    continue;
                }
                if ($offset > 0) {
                    $truncated = true;
                    // Skip the partial record without reading an unbounded line.
                    fgets($handle, 8192);
                }
                $remaining = self::LIMIT;
                while ($remaining > 0 && ($line = fgets($handle, min(8192, $remaining + 1))) !== false) {
                    $remaining -= strlen($line);
                    $record = json_decode($line, true);
                    $context = $record['context'] ?? null;
                    if (! is_array($context) || ! is_int($context['at'] ?? null) || $context['at'] < $cutoff || $context['at'] > $now) {
                        continue;
                    }
                    if (($record['message'] ?? null) === 'http.request') {
                        $status = $context['status'] ?? 0;
                        $duration = $context['duration_ms'] ?? null;
                        if (! is_int($status) || $status < 100 || $status > 599 || ! is_numeric($duration) || $duration < 0 || ! is_finite((float) $duration)) {
                            continue;
                        }
                        $durations[] = (float) $duration;
                        $errors += (int) ($status >= 500);
                        $clients += (int) ($status >= 400 && $status < 500);
                    } elseif (($record['message'] ?? null) === 'app.exception') {
                        $id = $context['id'] ?? null;
                        $category = $context['category'] ?? '';
                        if (! in_array($category, ['database', 'smtp', 'runtime', 'application'], true)) {
                            continue;
                        }
                        $source = $context['source'] ?? null;
                        $exceptions[] = [
                            'at' => $context['at'],
                            'id' => is_string($id) && Str::isUuid($id) ? $id : null,
                            'category' => $category,
                            'source' => is_string($source) && preg_match('#^app/[A-Za-z0-9_/]+\.php:[0-9]{1,7}$#D', $source) ? $source : null,
                        ];
                    }
                }
                $available = true;
            } finally {
                fclose($handle);
            }
        }
        sort($durations, SORT_NUMERIC);
        $total = count($durations);
        $p95 = $total ? $durations[(int) ceil($total * 0.95) - 1] : null;
        $rate = $total ? round(100 * $errors / $total, 2) : null;
        $alert = $errors >= 3 || ($total >= 20 && $rate >= 5)
            ? 'danger' : ($errors > 0 || ($total >= 20 && $p95 >= 1000) ? 'warning' : ($total >= 20 && ! $truncated ? 'ok' : 'neutral'));
        usort($exceptions, fn ($a, $b) => $b['at'] <=> $a['at']);

        return ['available' => $available, 'truncated' => $truncated, 'total' => $total, 'errors' => $errors, 'clients' => $clients,
            'p95' => $p95, 'rate' => $rate, 'alert' => $alert, 'exceptions' => array_slice($exceptions, 0, 10)];
    }
}
