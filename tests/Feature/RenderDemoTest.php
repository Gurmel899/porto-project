<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RenderDemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_rejects_upload_and_local_backup_without_writing(): void
    {
        config(['deployment.ephemeral_demo' => true]);
        $this->actingAs(User::factory()->create(['is_admin' => true]));

        $this->patch('/admin/profile', [
            'photo' => UploadedFile::fake()->image('portrait.png'),
        ])->assertStatus(503);
        $this->post('/admin/backups')->assertStatus(503);
        $this->get('/admin/dashboard')->assertOk();
        $this->assertDatabaseCount('portfolio_profiles', 0);
    }

    public function test_non_demo_keeps_normal_request_validation(): void
    {
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        $this->patchJson('/admin/profile', [
            'photo' => UploadedFile::fake()->image('portrait.png'),
        ])->assertUnprocessable();
    }

    public function test_schema_gate_detects_pending_migration_without_running_it(): void
    {
        $this->artisan('portfolio:schema-ready')->expectsOutput('schema ready')->assertSuccessful();
        $migration = DB::table('migrations')->latest('id')->value('migration');
        DB::table('migrations')->where('migration', $migration)->delete();
        $this->artisan('portfolio:schema-ready')->expectsOutput('schema unavailable or pending migrations')->assertFailed();
        $this->assertDatabaseMissing('migrations', ['migration' => $migration]);
    }
}
