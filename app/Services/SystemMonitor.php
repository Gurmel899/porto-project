<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

class SystemMonitor
{
    private const LOG_BYTES = 262144;

    public function __construct(private readonly ContactResponder $responder) {}

    public function snapshot(): array
    {
        return [
            'checkedAt' => now(),
            'checks' => [
                'Aplikasi' => $this->application(),
                'Database' => $this->database(),
                'SMTP' => $this->smtp(),
                'Penyimpanan' => $this->storage(),
                'Cache' => $this->cache(),
                'Antrean' => $this->queue(),
            ],
            'logs' => $this->logSummary(storage_path('logs')),
            'runtime' => [
                'PHP' => PHP_VERSION,
                'Laravel' => app()->version(),
                'Mode debug' => config('app.debug') ? 'Aktif' : 'Nonaktif',
                'Cache konfigurasi' => app()->configurationIsCached() ? 'Aktif' : 'Nonaktif',
                'Cache rute' => app()->routesAreCached() ? 'Aktif' : 'Nonaktif',
            ],
        ];
    }

    private function application(): array
    {
        if (app()->isDownForMaintenance()) {
            return $this->check('warning', 'Mode perawatan', 'Aplikasi sedang dalam mode perawatan.');
        }

        if (app()->isProduction() && config('app.debug')) {
            return $this->check('warning', 'Berjalan, debug aktif', 'Nonaktifkan mode debug pada lingkungan produksi.');
        }

        return $this->check('ok', 'Berjalan', 'Permintaan halaman admin ini berhasil diproses oleh aplikasi.');
    }

    private function database(): array
    {
        $start = hrtime(true);

        try {
            DB::select('select 1');
            $ms = round((hrtime(true) - $start) / 1000000, 1);

            return $this->check('ok', 'Terhubung', 'Kueri ping berhasil ('.$ms.' ms).');
        } catch (Throwable) {
            return $this->check('danger', 'Koneksi gagal', 'Kueri ping tidak berhasil. Periksa layanan database.');
        }
    }

    private function smtp(): array
    {
        if (! $this->responder->enabled()) {
            return $this->check('warning', 'Belum dikonfigurasi', 'Pengiriman email belum diaktifkan atau konfigurasi SMTP belum lengkap.');
        }

        return $this->check('neutral', 'Dikonfigurasi', 'Autentikasi server SMTP dan pengiriman email belum diverifikasi. Tidak ada email uji yang dikirim dari halaman ini.');
    }

    private function storage(): array
    {
        if (! is_dir(storage_path()) || ! is_writable(storage_path()) || ! is_writable(storage_path('app'))) {
            return $this->check('danger', 'Tidak dapat ditulis', 'Periksa izin direktori penyimpanan aplikasi.');
        }

        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());

        if ($free === false || $total === false || $total <= 0) {
            return $this->check('neutral', 'Dapat ditulis', 'Kapasitas disk belum dapat dibaca.');
        }

        $percent = round(100 * $free / $total, 1);
        $detail = 'Ruang kosong '.$percent.'% ('.round($free / 1073741824, 1).' GB).';

        return $this->check($percent < 10 ? 'warning' : 'ok', $percent < 10 ? 'Ruang disk rendah' : 'Dapat ditulis', $detail);
    }

    private function cache(): array
    {
        $store = config('cache.default');
        $settings = config('cache.stores.'.$store, []);

        try {
            return match ($settings['driver'] ?? null) {
                'database' => $this->databaseCache($settings),
                'file' => is_dir($settings['path'] ?? '') && is_writable($settings['path'] ?? '')
                    ? $this->check('ok', 'Cache file tersedia', 'Direktori cache dapat ditulis. Tidak ada data cache yang diubah.')
                    : $this->check('warning', 'Periksa cache file', 'Direktori cache tidak tersedia atau belum dapat ditulis.'),
                'array', 'null' => $this->check('neutral', 'Tidak persisten', 'Cache hanya sementara atau dinonaktifkan.'),
                default => $this->check('neutral', 'Belum diverifikasi', 'Backend cache tidak diuji dari halaman ini.'),
            };
        } catch (Throwable) {
            return $this->check('danger', 'Cache tidak tersedia', 'Pemeriksaan cache tidak berhasil.');
        }
    }

    private function databaseCache(array $settings): array
    {
        DB::connection($settings['connection'] ?? null)->table($settings['table'] ?? 'cache')->limit(1)->exists();

        return $this->check('ok', 'Cache database tersedia', 'Tabel cache dapat dibaca. Tidak ada data cache yang diubah.');
    }

    private function queue(): array
    {
        $settings = config('queue.connections.'.config('queue.default'), []);

        if (($settings['driver'] ?? null) === 'sync') {
            return $this->check('neutral', 'Sinkron', 'Pekerjaan diproses langsung tanpa worker terpisah.');
        }

        if (($settings['driver'] ?? null) !== 'database') {
            return $this->check('neutral', 'Belum diverifikasi', 'Backend atau worker antrean tidak diuji dari halaman ini.');
        }

        try {
            $jobs = DB::connection($settings['connection'] ?? null)->table($settings['table'] ?? 'jobs');
            $waiting = (clone $jobs)->whereNull('reserved_at')->count();
            $claimed = (clone $jobs)->whereNotNull('reserved_at')->count();
            $detail = $waiting.' belum diklaim, '.$claimed.' pernah diklaim. Status worker belum diverifikasi.';
            $failed = config('queue.failed', []);

            if (in_array($failed['driver'] ?? null, ['database', 'database-uuids'], true)) {
                $failures = DB::connection($failed['database'] ?? null)->table($failed['table'] ?? 'failed_jobs')->count();
                $detail .= ' '.$failures.' job gagal tercatat.';
            } else {
                $failures = 0;
            }

            return $this->check($waiting > 0 || $failures > 0 ? 'warning' : 'neutral', 'Antrean database tersedia', $detail);
        } catch (Throwable) {
            return $this->check('danger', 'Antrean tidak tersedia', 'Pemeriksaan tabel antrean tidak berhasil.');
        }
    }

    public function logSummary(string $directory): array
    {
        $names = ['laravel.log', 'laravel-'.today()->format('Y-m-d').'.log', 'laravel-'.today()->format('Y-m').'.log'];
        $counts = array_fill_keys(['WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], 0);
        $recent = [];
        $read = 0;

        foreach ($names as $name) {
            $path = $directory.DIRECTORY_SEPARATOR.$name;

            if (is_link($path) || ! is_file($path) || ! is_readable($path)) {
                continue;
            }

            $handle = @fopen($path, 'rb');

            if ($handle === false) {
                continue;
            }

            try {
                $size = fstat($handle)['size'] ?? 0;
                $offset = max(0, $size - self::LOG_BYTES);

                if (fseek($handle, $offset) !== 0) {
                    continue;
                }

                $buffer = stream_get_contents($handle, self::LOG_BYTES);

                if ($buffer === false) {
                    continue;
                }

                // Do not interpret a partial first line as a complete log record.
                if ($offset > 0) {
                    $newline = strpos($buffer, "\n");
                    $buffer = $newline === false ? '' : substr($buffer, $newline + 1);
                }

                $read++;
                // Only capture a timestamp and a fixed severity token, never log text or context.
                preg_match_all('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]\s+[^\s.]+\.(WARNING|ERROR|CRITICAL|ALERT|EMERGENCY):/m', $buffer, $matches, PREG_SET_ORDER);

                foreach ($matches as $match) {
                    $counts[$match[2]]++;
                    $recent[] = ['time' => $match[1], 'level' => $match[2]];
                }
            } finally {
                fclose($handle);
            }
        }

        usort($recent, fn (array $a, array $b) => strcmp($b['time'], $a['time']));

        return ['available' => $read > 0, 'counts' => $counts, 'recent' => array_slice($recent, 0, 10)];
    }

    private function check(string $severity, string $status, string $detail): array
    {
        return compact('severity', 'status', 'detail');
    }
}
