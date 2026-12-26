<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PortfolioBackup;
use App\Services\PostgresBackupDumper;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class PortfolioBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $workspace;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workspace = storage_path('framework/testing/backup-'.Str::uuid());
        File::makeDirectory($this->workspace.'/media', 0700, true);
        config(['backup.path' => $this->workspace.'/archives']);
        config(['filesystems.disks.local.root' => $this->workspace.'/media']);
        Storage::forgetDisk('local');

        $this->mock(PostgresBackupDumper::class, function ($mock) {
            $mock->shouldReceive('supported')->andReturn(true);
            $mock->shouldReceive('dump')->andReturnUsing(function (string $target) {
                file_put_contents($target, 'fake-dump-for-unit-tests');
                chmod($target, 0600);
            });
        });
    }

    protected function tearDown(): void
    {
        // Only remove this test's uniquely named temporary directory.
        if (isset($this->workspace) && str_starts_with($this->workspace, storage_path('framework/testing/backup-'))) {
            File::deleteDirectory($this->workspace);
        }

        parent::tearDown();
    }

    public function test_only_admin_can_access_backups(): void
    {
        $this->get(route('admin.backups.index'))->assertRedirect('/admin/login');
        $this->post(route('admin.backups.store'))->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->create())->get(route('admin.backups.index'))->assertForbidden();
        $this->post(route('admin.backups.store'))->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->get(route('admin.backups.index'))->assertOk()->assertSee('Backup &amp; Pemulihan', false);
        $this->post(route('admin.backups.store'), ['current_password' => 'wrong'])
            ->assertSessionHasErrors('current_password');
        $this->assertSame([], app(PortfolioBackup::class)->archives());
    }

    public function test_backup_and_download_require_password_and_create_private_zip(): void
    {
        Storage::disk('local')->put('portfolio/demo.txt', 'fake-media');
        Storage::disk('local')->put('experience/'.str_repeat('a', 40).'.pdf', 'fake-private-document');
        Storage::disk('local')->put('unrelated/secret.txt', 'not-to-be-backed-up');

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->post(route('admin.backups.store'), ['current_password' => 'password'])
            ->assertRedirect(route('admin.backups.index'))->assertSessionHas('success');

        $backup = app(PortfolioBackup::class);
        $archives = $backup->archives();
        $this->assertCount(1, $archives);
        $name = $archives[0]['name'];
        $file = $backup->file($name);
        $this->assertNotNull($file);
        $this->assertSame(0600, fileperms($file) & 0777);
        $this->assertSame(0700, fileperms(dirname($file)) & 0777);

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($file, ZipArchive::CHECKCONS));
        $this->assertSame('fake-dump-for-unit-tests', $zip->getFromName('database.dump'));
        $this->assertSame('fake-media', $zip->getFromName('media/portfolio/demo.txt'));
        $this->assertFalse($zip->getFromName('media/unrelated/secret.txt'));
        $this->assertSame('fake-private-document', $zip->getFromName('media/experience/'.str_repeat('a', 40).'.pdf'));
        $manifest = json_decode($zip->getFromName('manifest.json'), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(hash('sha256', 'fake-dump-for-unit-tests'), $manifest['database_sha256']);
        $this->assertSame(2, $manifest['media_files']);
        $zip->close();

        $url = route('admin.backups.download', $name);
        $this->get($url)->assertStatus(405);
        $this->post($url, ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $response = $this->post($url, ['current_password' => 'password'])->assertOk();
        $response->assertDownload($name)->assertHeader('Content-Type', 'application/zip');
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertNull($backup->file('../database.dump'));
        $this->post(route('admin.backups.download', 'unknown.zip'), ['current_password' => 'password'])->assertNotFound();
        $this->get(route('admin.backups.index'))->assertOk()->assertSee($name);
    }

    public function test_backup_rejects_symlink_archive_and_uses_unique_names(): void
    {
        $backup = app(PortfolioBackup::class);
        $first = $backup->create();
        $second = $backup->create();
        $this->assertNotSame($first, $second);
        $this->assertCount(2, $backup->archives());

        $path = $this->workspace.'/archives/portfolio-20261225T010203Z-012345abcdef.zip';
        symlink($backup->file($first), $path);
        $this->assertNull($backup->file(basename($path)));
        $this->assertCount(2, $backup->archives());
    }
}
