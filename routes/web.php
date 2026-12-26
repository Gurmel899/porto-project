<?php

use App\Http\Controllers\CertificateFileController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CvController;
use App\Http\Controllers\ExperienceDocumentController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ProjectMediaController;
use App\Http\Controllers\RecordEventController;
use App\Http\Controllers\SearchEngineController;
use App\Http\Controllers\SeoImageController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortfolioController::class, 'index'])->name('portfolio.index');
Route::get('/sitemap.xml', [SearchEngineController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SearchEngineController::class, 'robots'])->name('seo.robots');
Route::get('/projects/{project}/media/{slot}', ProjectMediaController::class)->where('slot', 'cover|[0-7]')->name('project.media');
Route::get('/skills/{skill}/icon', [PortfolioController::class, 'skillIcon'])->name('skill.icon');
Route::get('/testimonials/{testimonial}/photo', [PortfolioController::class, 'testimonialPhoto'])->name('testimonials.photo');
Route::get('/website/{image}', SeoImageController::class)->whereIn('image', ['favicon', 'cover'])->name('seo.image');
Route::get('/profile/photo', [PortfolioController::class, 'photo'])->name('profile.photo');
Route::post('/contact', [PortfolioController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::get('/certificates/{certificate}/image', CertificateFileController::class)->name('certificates.image');
Route::get('/certificates/{certificate}/download', CertificateFileController::class)->name('certificates.download');

Route::get('/experience/{entry}/document', ExperienceDocumentController::class)->name('experience.document');

Route::get('/cv', [CvController::class, 'show'])->name('cv.show');
Route::get('/cv/download', [CvController::class, 'download'])->name('cv.download');

Route::post('/portfolio/events', RecordEventController::class)
    ->middleware('throttle:90,1,portfolio-events')->name('portfolio.events');

Route::get('/live-chat', [ChatController::class, 'visitor'])->name('chat.visitor');
Route::get('/chat', [ChatController::class, 'index'])->middleware('throttle:60,1,chat-read')->name('chat');
Route::post('/chat', [ChatController::class, 'store'])->middleware('throttle:12,1,chat-send');

Route::post('/chat/read/{message}', [ChatController::class, 'visitorRead'])->whereNumber('message')->middleware('throttle:60,1,visitor-read');

require __DIR__.'/admin.php';
