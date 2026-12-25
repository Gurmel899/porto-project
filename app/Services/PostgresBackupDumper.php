<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;

class PostgresBackupDumper
{
    private const EPHEMERAL_TABLES = [
        'sessions', 'password_reset_tokens', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs',
    ];

    public function supported(): bool
    {
        $finder = new ExecutableFinder;

        return DB::connection()->getDriverName() === 'pgsql'
            && $finder->find('pg_dump') !== null
            && $finder->find('pg_restore') !== null;
    }

    public function dump(string $target): void
    {
        $config = DB::connection()->getConfig();
        $database = $config['database'] ?? '';
        $username = $config['username'] ?? '';
        $host = $config['host'] ?? 'localhost';
        $port = $config['port'] ?? '5432';
        $password = (string) ($config['password'] ?? '');

        // pg_dump accepts a conninfo string as a database name. Only accept a
        // plain database name so configuration cannot alter the intended target.
        if (($config['driver'] ?? null) !== 'pgsql'
            || ! is_string($database) || ! preg_match('/\A[A-Za-z0-9_.-]+\z/', $database)
            || ! is_string($host) || $host === ''
            || ! is_string($username) || $username === ''
            || ! preg_match('/\A[0-9]{1,5}\z/', (string) $port)
            || preg_match('/[\r\n]/', $password)) {
            throw new RuntimeException('Konfigurasi PostgreSQL tidak mendukung backup.');
        }

        // Directory belongs to this job and is accessible only by the app user.
        $passfile = dirname($target).DIRECTORY_SEPARATOR.'pgpass';
        $handle = fopen($passfile, 'x');
        if ($handle === false) {
            throw new RuntimeException('Tidak dapat menyiapkan autentikasi backup.');
        }

        try {
            if (! chmod($passfile, 0600)
                || fwrite($handle, '*:*:*:*:'.str_replace(['\\', ':'], ['\\\\', '\\:'], $password)."\n") === false) {
                throw new RuntimeException('Tidak dapat menyiapkan autentikasi backup.');
            }
            fclose($handle);
            $handle = null;

            $finder = new ExecutableFinder;
            $dump = $finder->find('pg_dump');
            $restore = $finder->find('pg_restore');
            if ($dump === null || $restore === null) {
                throw new RuntimeException('Perintah backup PostgreSQL belum tersedia.');
            }

            $command = [
                $dump, '--no-password', '--format=custom', '--no-owner', '--no-acl',
                '--host='.$host, '--port='.$port, '--username='.$username,
                '--dbname='.$database, '--file='.$target,
            ];
            foreach (self::EPHEMERAL_TABLES as $table) {
                $command[] = '--exclude-table-data=public.'.$table;
            }

            $result = Process::timeout(120)->quietly()->env([
                'PGPASSFILE' => $passfile,
                'PGPASSWORD' => false,
                'PGSERVICE' => false,
                'PGSERVICEFILE' => false,
                'PGSSLMODE' => (string) ($config['sslmode'] ?? 'prefer'),
                'PGCONNECT_TIMEOUT' => '10',
            ])->run($command);

            if (! $result->successful() || ! is_file($target) || filesize($target) === 0) {
                throw new RuntimeException('Backup database gagal.');
            }

            if (! chmod($target, 0600)) {
                throw new RuntimeException('Tidak dapat mengamankan file database.');
            }

            // Validate the custom archive table of contents without restoration.
            if (! Process::timeout(30)->quietly()->run([$restore, '--list', $target])->successful()) {
                throw new RuntimeException('Format backup database tidak valid.');
            }
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
            if (is_file($passfile)) {
                unlink($passfile);
            }
        }
    }
}
