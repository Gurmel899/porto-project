<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SystemMonitor
{
    private const LOG_BYTES = 262144;

    private const PROBE_FRESH_SECONDS = 900;

    public function __construct(private readonly ContactResponder $responder, private readonly MonitorProbes $probes) {}

    public function snapshot(): array
    {
        $start = hrtime(true);
        $checks = [
            'Aplikasi' => $this->application(),
            'Database' => $this->database(),
            'Skema database' => $this->schema(),
            'SMTP' => $this->smtp(),
            'Penyimpanan' => $this->storage(),
            'Cache' => $this->cache(),
            'Antrean' => $this->queue(),
            'Worker antrean' => $this->worker(),
        ];
        $logs = $this->logSummary(storage_path('logs'));
        $totals = array_fill_keys(['ok', 'warning', 'danger', 'neutral'], 0);
        foreach ($checks as $check) {
            $totals[$check['severity']]++;
        }

        return [
            'checkedAt' => now(),
            'durationMs' => round((hrtime(true) - $start) / 1000000, 1),
            'checks' => $checks,
            'totals' => $totals,
            'logs' => $logs,
            'telemetry' => app(OperationalTelemetry::class)->summary(),
            'runtime' => [
                'PHP' => PHP_VERSION,
                'Laravel' => app()->version(),
                'Lingkungan' => app()->environment(),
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

        return $this->check('ok', 'Berjalan', 'Permintaan ini berhasil diproses. Uptime dari luar server belum diukur.');
    }

    private function database(): array
    {
        $start = hrtime(true);
        try {
            DB::select('select 1');
            $ms = round((hrtime(true) - $start) / 1000000, 1);

            return $this->check($ms >= 250 ? 'warning' : 'ok', $ms >= 250 ? 'Terhubung, lambat' : 'Terhubung', strtoupper(DB::connection()->getDriverName()).' · ping SQL '.$ms.' ms (indikator lambat ≥250 ms).');
        } catch (Throwable) {
            return $this->check('danger', 'Koneksi gagal', 'Kueri ping tidak berhasil. Periksa layanan database.');
        }
    }

    private function schema(): array
    {
        try {
            $migrator = app('migrator');
            if (! $migrator->repositoryExists()) {
                return $this->check('danger', 'Tabel migrasi tidak tersedia', 'Jalankan migration hanya setelah meninjau skema dan backup.');
            }
            $files = $migrator->getMigrationFiles(database_path('migrations'));
            $ran = $migrator->getRepository()->getRan();
            $pending = count(array_diff(array_keys($files), $ran));

            return $this->check($pending > 0 ? 'warning' : 'ok', $pending > 0 ? 'Migration tertunda' : 'Migration sinkron', count($ran).' migration tercatat, '.$pending.' migration pada proyek belum dijalankan.');
        } catch (Throwable) {
            return $this->check('neutral', 'Belum diverifikasi', 'Riwayat migrasi tidak dapat dibaca.');
        }
    }

    private function smtp(): array
    {
        if (! $this->responder->enabled()) {
            return $this->check('warning', 'Belum dikonfigurasi', 'Pengiriman email belum diaktifkan atau konfigurasi SMTP belum lengkap.');
        }

        $result = $this->probes->smtpResult();
        if (! $result || now()->timestamp - $result['checked_at'] > self::PROBE_FRESH_SECONDS) {
            $detail = 'Autentikasi server SMTP dan pengiriman email belum diverifikasi pada 15 menit terakhir. Gunakan Uji SMTP (tanpa mengirim email).';
            if ($result) {
                $detail .= ' Uji terakhir: '.$this->displayTime($result['checked_at']).' ('.($result['success'] ? 'berhasil' : 'gagal').').';
            }

            return $this->check('neutral', 'Dikonfigurasi', $detail);
        }

        return $this->check($result['success'] ? 'ok' : 'danger', $result['success'] ? 'Koneksi SMTP berhasil' : 'Koneksi SMTP gagal', 'Uji terakhir '.$this->displayTime($result['checked_at']).' · '.$result['ms'].' ms. Tidak ada email dikirim; penerimaan di inbox belum diuji.');
    }

    private function storage(): array
    {
        $path = 'monitoring/'.Str::uuid().'.probe';
        $token = (string) Str::uuid();
        $disk = null;
        $written = false;
        try {
            $disk = Storage::disk('local');
            $written = $disk->put($path, $token);
            $read = $written && $disk->get($path) === $token;
            $removed = $written && $disk->delete($path);
            if (! $read || ! $removed) {
                return $this->check('danger', 'Uji penyimpanan gagal', 'Uji tulis, baca, atau hapus berkas sementara pada disk privat tidak berhasil.');
            }
        } catch (Throwable) {
            if ($written && $disk) {
                try {
                    $disk->delete($path);
                } catch (Throwable) {
                    // Only a generated temporary probe file is involved.
                }
            }

            return $this->check('danger', 'Penyimpanan tidak tersedia', 'Uji berkas sementara pada disk privat gagal.');
        }

        $free = @disk_free_space(storage_path());
        $total = @disk_total_space(storage_path());
        if ($free === false || $total === false || $total <= 0) {
            return $this->check('neutral', 'Baca/tulis berhasil', 'Uji berkas privat berhasil. Kapasitas filesystem belum dapat dibaca.');
        }

        $percent = round(100 * $free / $total, 1);
        $detail = 'Uji tulis, baca, hapus berhasil. Ruang kosong filesystem aplikasi '.$percent.'% ('.round($free / 1073741824, 1).' GiB).';

        return $this->check($percent < 5 ? 'danger' : ($percent < 10 ? 'warning' : 'ok'), $percent < 10 ? 'Ruang disk rendah' : 'Baca/tulis berhasil', $detail);
    }

    private function cache(): array
    {
        $driver = config('cache.stores.'.config('cache.default').'.driver');
        if (in_array($driver, ['array', 'null'], true)) {
            return $this->check('neutral', 'Tidak persisten', 'Cache hanya sementara atau dinonaktifkan.');
        }
        if (! $driver) {
            return $this->check('warning', 'Belum dikonfigurasi', 'Backend cache tidak ditentukan.');
        }

        $key = 'portfolio:monitor:temporary:'.Str::uuid();
        $token = (string) Str::uuid();
        $stored = false;
        $start = hrtime(true);
        try {
            $stored = Cache::put($key, $token, 60);
            $read = $stored && Cache::get($key) === $token;
            $removed = $stored && Cache::forget($key);
            $ms = round((hrtime(true) - $start) / 1000000, 1);
            if (! $read || ! $removed) {
                return $this->check('danger', 'Uji cache gagal', 'Round-trip entri uji cache tidak berhasil.');
            }

            return $this->check('ok', 'Cache '.$driver.' tersedia', 'Uji tulis, baca, hapus kunci sementara berhasil ('.$ms.' ms).');
        } catch (Throwable) {
            if ($stored) {
                try {
                    Cache::forget($key);
                } catch (Throwable) {
                    // The generated key has a 60-second expiry.
                }
            }

            return $this->check('danger', 'Cache tidak tersedia', 'Pemeriksaan cache tidak berhasil.');
        }
    }

    private function queue(): array
    {
        $settings = config('queue.connections.'.config('queue.default'), []);
        if (($settings['driver'] ?? null) === 'sync') {
            return $this->check('neutral', 'Sinkron', 'Pekerjaan diproses langsung tanpa worker terpisah.');
        }
        if (($settings['driver'] ?? null) !== 'database') {
            return $this->check('neutral', 'Belum diverifikasi', 'Backend antrean selain database belum diuji.');
        }

        try {
            $jobs = DB::connection($settings['connection'] ?? null)->table($settings['table'] ?? 'jobs');
            $now = now()->timestamp;
            $expires = $now - max(1, (int) ($settings['retry_after'] ?? 90));
            $ready = (clone $jobs)->whereNull('reserved_at')->where('available_at', '<=', $now);
            $waiting = (clone $ready)->count();
            $oldestAt = (clone $ready)->min('available_at');
            $oldest = $oldestAt === null ? 0 : max(0, $now - (int) $oldestAt);
            $delayed = (clone $jobs)->whereNull('reserved_at')->where('available_at', '>', $now)->count();
            $claimed = (clone $jobs)->where('reserved_at', '>', $expires)->count();
            $expired = (clone $jobs)->whereNotNull('reserved_at')->where('reserved_at', '<=', $expires)->count();
            $failed = config('queue.failed', []);
            $failures = null;
            $recentFailures = null;
            if (in_array($failed['driver'] ?? null, ['database', 'database-uuids'], true)) {
                $failuresQuery = DB::connection($failed['database'] ?? null)->table($failed['table'] ?? 'failed_jobs');
                $failures = (clone $failuresQuery)->count();
                $recentFailures = (clone $failuresQuery)->where('failed_at', '>=', now()->subDay())->count();
            }
            $detail = $waiting.' siap diproses, '.$delayed.' terjadwal, '.$claimed.' reservasi aktif, '.$expired.' reservasi kedaluwarsa. Menunggu terlama '.$oldest.' detik. '
                .($failures === null ? 'Riwayat kegagalan belum diverifikasi.' : $recentFailures.' gagal dalam 24 jam ('.$failures.' total riwayat).');

            return $this->check($expired > 0 || $oldest >= 60 || $recentFailures > 0 ? 'warning' : 'ok', 'Antrean database tersedia', $detail);
        } catch (Throwable) {
            return $this->check('danger', 'Antrean tidak tersedia', 'Pemeriksaan tabel antrean tidak berhasil.');
        }
    }

    private function worker(): array
    {
        $driver = config('queue.connections.'.config('queue.default').'.driver');
        if ($driver === 'sync') {
            return $this->check('neutral', 'Tidak diperlukan', 'Antrean sinkron tidak memakai worker.');
        }
        $result = $this->probes->queueResult();
        $heartbeat = $this->probes->workerHeartbeat();
        $heartbeatAge = $heartbeat ? max(0, now()->timestamp - $heartbeat['checked_at']) : null;
        $workerActive = $heartbeatAge !== null && $heartbeatAge <= 45;
        if ($heartbeatAge !== null && ! $workerActive) {
            return $this->check('warning', 'Heartbeat worker kedaluwarsa', 'Worker monitoring terakhir terdeteksi '.$heartbeatAge.' detik lalu. Periksa proses worker khusus; hasil job lama tidak membuktikan proses masih aktif.');
        }
        if (! $result) {
            return $this->check('neutral', $workerActive ? 'Worker terdeteksi, job belum diuji' : 'Belum diverifikasi', 'Jumlah antrean kosong tidak membuktikan worker aktif. Tunggu job uji untuk mengukur pemrosesan.');
        }

        if ($result['state'] === 'pending') {
            $age = max(0, now()->timestamp - $result['requested_at']);

            return $this->check($age >= 60 ? 'warning' : 'neutral', $age >= 60 ? 'Job uji tertunda' : 'Menunggu worker', 'Job uji menunggu '.$age.' detik pada antrean khusus '.MonitorProbes::QUEUE.'.');
        }
        if ($result['state'] === 'failed') {
            return $this->check('danger', 'Job uji gagal dibuat', 'Periksa koneksi antrean dan cache.');
        }

        $age = max(0, now()->timestamp - $result['completed_at']);
        $fresh = $age <= self::PROBE_FRESH_SECONDS;

        if ($workerActive && $fresh) {
            return $this->check('ok', 'Worker monitoring aktif', 'Heartbeat '.$heartbeatAge.' detik lalu. Job uji terakhir selesai '.$this->displayTime($result['completed_at']).'. Uji otomatis tiap 5 menit pada antrean khusus; status antrean bisnis tidak disimpulkan dari sini.');
        }

        return $this->check($fresh ? 'ok' : 'neutral', $fresh ? 'Job uji berhasil' : 'Uji worker kedaluwarsa', 'Job uji selesai '.$this->displayTime($result['completed_at']).' ('.max(0, $result['completed_at'] - $result['requested_at']).' detik). Ini bukti pemrosesan job saat itu, bukan jaminan worker terus aktif atau memproses antrean lain.');
    }

    private function displayTime(int $timestamp): string
    {
        return now()->setTimestamp($timestamp)->timezone(config('app.display_timezone', 'Asia/Jakarta'))->format('d/m/Y H:i:s T');
    }

    public function logSummary(string $directory): array
    {
        $today = today();
        $yesterday = $today->copy()->subDay();
        $names = array_unique(['laravel.log', 'laravel-'.$today->format('Y-m-d').'.log', 'laravel-'.$yesterday->format('Y-m-d').'.log', 'laravel-'.$today->format('Y-m').'.log', 'laravel-'.$yesterday->format('Y-m').'.log']);
        $counts = array_fill_keys(['WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], 0);
        $recentCounts = $counts;
        $cutoff = now()->subDay()->format('Y-m-d H:i:s');
        $until = now()->format('Y-m-d H:i:s');
        $recent = [];
        $read = 0;
        $truncated = false;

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
                $truncated = $truncated || $offset > 0;
                if (fseek($handle, $offset) !== 0) {
                    continue;
                }
                $buffer = stream_get_contents($handle, self::LOG_BYTES);
                if ($buffer === false) {
                    continue;
                }
                if ($offset > 0) {
                    $newline = strpos($buffer, "\n");
                    $buffer = $newline === false ? '' : substr($buffer, $newline + 1);
                }

                $read++;
                preg_match_all('/^\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]\s+[^\s.]+\.(DEBUG|INFO|NOTICE|WARNING|ERROR|CRITICAL|ALERT|EMERGENCY):/m', $buffer, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
                foreach ($matches as $index => $match) {
                    $time = $match[1][0];
                    $level = $match[2][0];
                    if (! array_key_exists($level, $counts)) {
                        continue;
                    }
                    $counts[$level]++;
                    if ($time >= $cutoff && $time <= $until) {
                        $recentCounts[$level]++;
                    }
                    $offset = $match[0][1];
                    $end = $matches[$index + 1][0][1] ?? strlen($buffer);
                    $recent[] = ['time' => $time, 'level' => $level, 'detail' => $this->diagnoseLog(substr($buffer, $offset, $end - $offset))];
                }
            } finally {
                fclose($handle);
            }
        }
        usort($recent, fn (array $a, array $b) => strcmp($b['time'], $a['time']));

        $recent = array_slice($recent, 0, 10);

        return ['available' => $read > 0, 'counts' => $counts, 'recent_counts' => $recentCounts,
            'recent' => array_map(fn (array $entry) => ['time' => $entry['time'], 'level' => $entry['level']], $recent),
            'details' => array_column($recent, 'detail'), 'files' => $read, 'truncated' => $truncated];
    }

    private function diagnoseLog(string $record): array
    {
        // Use fixed categories and advice; never return exception messages, user input, SQL, or stack traces.
        $categories = [
            'SMTP' => ['/(?:TransportException|RfcComplianceException|SmtpTransport|Pengiriman balasan email gagal)/i', 'Jalankan Uji SMTP, periksa konfigurasi dan status balasan email.'],
            'Database' => ['/(?:QueryException|PDOException|SQLSTATE|Penyimpanan pesan kontak gagal)/i', 'Periksa ping database, migration, dan operasi terkait.'],
            'Routing' => ['/(?:RouteNotFoundException|NotFoundHttpException)/i', 'Periksa definisi route dan URL yang dipanggil.'],
            'Autentikasi / otorisasi' => ['/(?:AuthenticationException|AuthorizationException|TokenMismatchException)/i', 'Periksa sesi, izin admin dan CSRF.'],
            'Penyimpanan' => ['/(?:UnableToReadFile|UnableToWriteFile|FilesystemException)/i', 'Periksa izin disk privat dan kapasitas filesystem.'],
            'Validasi' => ['/ValidationException/i', 'Periksa aturan validasi dan data yang dikirim.'],
            'Runtime PHP' => ['/(?:TypeError|ErrorException|ParseError|FatalError)/i', 'Periksa kode aplikasi dan reproduksi pada pengujian lokal.'],
        ];
        $category = 'Belum teridentifikasi';
        $recommendation = 'Tinjau log asli di terminal yang memiliki akses terbatas. Jangan salin data sensitif ke dashboard atau tiket publik.';
        foreach ($categories as $label => [$pattern, $advice]) {
            if (preg_match($pattern, $record)) {
                $category = $label;
                $recommendation = $advice;
                break;
            }
        }
        $source = null;
        preg_match_all('#/(app/[A-Za-z0-9_/]+\.php)(?::|\()([0-9]{1,6})#', $record, $locations, PREG_SET_ORDER);
        $appRoot = realpath(app_path());
        foreach ($locations as $location) {
            $path = realpath(base_path($location[1]));
            if ($appRoot && $path && str_starts_with($path, $appRoot.DIRECTORY_SEPARATOR) && is_file($path)) {
                $source = $location[1].':'.$location[2];
                break;
            }
        }

        return compact('category', 'recommendation', 'source');
    }

    private function check(string $severity, string $status, string $detail): array
    {
        return compact('severity', 'status', 'detail');
    }
}
