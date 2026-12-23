<?php

namespace Tests\Feature;

use App\Http\Controllers\CvController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CvTest extends TestCase
{
    use RefreshDatabase;

    public function test_missing_cv_has_no_broken_links(): void
    {
        Storage::fake('local');
        $this->app->usePublicPath(storage_path('framework/testing/empty-public'));

        $this->get('/')->assertOk()->assertSee('CV belum tersedia')->assertDontSee('Unduh CV');
        $this->get('/cv')->assertNotFound();
        $this->get('/cv/download')->assertNotFound();
    }

    public function test_cv_can_be_previewed_and_downloaded(): void
    {
        Storage::fake('local')->put(CvController::PATH, '%PDF-1.4');

        $this->get('/')->assertOk()->assertDontSee('Lihat CV')
            ->assertSee('class="cta" href="'.route('cv.download').'" download>Unduh CV</a>', false);
        $this->get('/cv')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=CV-Gurmel-Singh.pdf');
        $this->get('/cv/download')->assertDownload('CV-Gurmel-Singh.pdf');
        $this->assertDatabaseHas('analytics_events', ['event' => 'cv_view']);
        $this->assertDatabaseHas('analytics_events', ['event' => 'cv_download']);
    }
}
