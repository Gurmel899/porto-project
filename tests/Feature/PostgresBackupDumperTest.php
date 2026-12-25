<?php

namespace Tests\Feature;

use App\Services\PostgresBackupDumper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\TestCase;

class PostgresBackupDumperTest extends TestCase
{
    public function test_dump_passes_password_privately_and_verifies_archive(): void
    {
        $path = storage_path('framework/testing/backup-dump-'.Str::uuid());
        File::makeDirectory($path, 0700, true);
        $target = $path.'/database.dump';

        // A simulated PostgreSQL configuration. All subprocesses are faked.
        $originalDefault = config('database.default');
        config([
            'database.default' => 'backup_test',
            'database.connections.backup_test' => [
                'driver' => 'pgsql', 'host' => '/var/run/postgresql', 'port' => 5434,
                'database' => 'backup_fake_db', 'username' => 'fake_user',
                'password' => 'fake:password', 'sslmode' => 'prefer',
            ],
        ]);

        Process::preventStrayProcesses();
        Process::fake([
            '*pg_dump*' => function ($process) use ($target, $path) {
                $this->assertIsArray($process->command);
                $this->assertContains('--dbname=backup_fake_db', $process->command);
                $this->assertContains('--exclude-table-data=public.sessions', $process->command);
                $this->assertStringNotContainsString('fake:password', implode(' ', $process->command));
                $this->assertFalse($process->environment['PGPASSWORD']);
                $this->assertSame($path.'/pgpass', $process->environment['PGPASSFILE']);
                $this->assertSame(0600, fileperms($path.'/pgpass') & 0777);
                $this->assertSame("*:*:*:*:fake\\:password\n", file_get_contents($path.'/pgpass'));
                file_put_contents($target, 'fake-dump');

                return 0;
            },
            '*pg_restore*' => function ($process) use ($target) {
                $this->assertContains('--list', $process->command);
                $this->assertContains($target, $process->command);

                return 0;
            },
        ]);

        try {
            app(PostgresBackupDumper::class)->dump($target);
            $this->assertFileExists($target);
            $this->assertSame(0600, fileperms($target) & 0777);
            $this->assertFileDoesNotExist($path.'/pgpass');
            Process::assertRanInOrder([
                fn ($process) => str_contains($process->command[0], 'pg_dump'),
                fn ($process) => str_contains($process->command[0], 'pg_restore'),
            ]);
        } finally {
            DB::purge('backup_test');
            config(['database.default' => $originalDefault]);
            File::deleteDirectory($path);
        }
    }
}
