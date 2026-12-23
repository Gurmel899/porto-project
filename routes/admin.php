<?php

use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\ContactReplyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FooterController;
use App\Http\Controllers\Admin\InboxController;
use App\Http\Controllers\Admin\PortfolioProfileController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\PublicContactController;
use App\Http\Controllers\Admin\SeoController;
use App\Http\Controllers\Admin\ServiceController;
use App\Http\Controllers\Admin\SessionController;
use App\Http\Controllers\Admin\SkillController;
use App\Http\Controllers\Admin\TestimonialController;
use App\Http\Controllers\Admin\TimelineController;
use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::get('login', [SessionController::class, 'create'])->name('login');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:5,1,admin-login')->name('admin.login');
    Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth')->name('admin.logout');

    Route::middleware(['auth', 'auth.session', 'can:access-admin'])->name('admin.')->group(function () {
        Route::redirect('/', '/admin/dashboard');
        Route::get('dashboard', DashboardController::class)->name('dashboard');
        Route::get('unread', [InboxController::class, 'unread'])->name('unread');
        Route::get('contacts', [InboxController::class, 'contacts'])->name('contacts');
        Route::post('contacts/{contact}/read', [InboxController::class, 'readContact'])->name('contact.read');
        Route::get('contacts/{contact}', [ContactReplyController::class, 'show'])->name('contact');
        Route::post('contacts/{contact}', [ContactReplyController::class, 'store'])->middleware('throttle:6,1,contact-reply')->name('contact.reply');
        Route::get('inbox/{conversation?}', [InboxController::class, 'index'])->name('inbox');
        Route::post('inbox/{conversation}/close', [InboxController::class, 'close'])->name('close');
        Route::get('chat/{conversation}', [ChatController::class, 'show'])->name('chat');
        Route::post('chat/{conversation}', [ChatController::class, 'reply'])->middleware('throttle:60,1,reply');
        Route::post('chat/{conversation}/read/{message}', [ChatController::class, 'read'])->whereNumber('message');
        Route::get('profile', [PortfolioProfileController::class, 'edit'])->name('profile');
        Route::patch('profile', [PortfolioProfileController::class, 'update'])->middleware('throttle:20,1')->name('profile.update');
        Route::resource('certificates', CertificateController::class)->except(['show', 'destroy']);
        Route::patch('certificates/{certificate}/archive', [CertificateController::class, 'archive'])->name('certificates.archive');
        Route::patch('certificates/{certificate}/restore', [CertificateController::class, 'restore'])->name('certificates.restore');
        Route::prefix('timeline/{kind}')->where(['kind' => 'work|education'])
            ->name('timeline.')->controller(TimelineController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('create', 'form')->name('create');
                Route::post('/', 'save')->name('store');
                Route::get('{entry}/edit', 'form')->name('edit');
                Route::patch('{entry}', 'save')->name('update');
                Route::patch('{entry}/archive', 'archive')->name('archive');
                Route::patch('{entry}/restore', 'restore')->name('restore');
            });
        Route::get('footer', [FooterController::class, 'edit'])->name('footer');
        Route::patch('footer', [FooterController::class, 'update'])->name('footer.update');
        Route::get('public-contact', [PublicContactController::class, 'edit'])->name('public-contact');
        Route::patch('public-contact', [PublicContactController::class, 'update'])->name('public-contact.update');
        Route::resource('services', ServiceController::class)->except(['show', 'destroy']);
        Route::resource('testimonials', TestimonialController::class)->except(['show', 'destroy']);
        Route::patch('services/{service}/archive', [ServiceController::class, 'archive'])->name('services.archive');
        Route::patch('testimonials/{testimonial}/archive', [TestimonialController::class, 'archive'])->name('testimonials.archive');
        Route::patch('services/{service}/restore', [ServiceController::class, 'restore'])->name('services.restore');
        Route::patch('testimonials/{testimonial}/restore', [TestimonialController::class, 'restore'])->name('testimonials.restore');
        Route::resource('projects', ProjectController::class)->except(['show', 'destroy']);
        Route::patch('projects/{project}/archive', [ProjectController::class, 'archive'])->name('projects.archive');
        Route::patch('projects/{project}/restore', [ProjectController::class, 'restore'])->name('projects.restore');
        Route::get('skills', [SkillController::class, 'index'])->name('skills');
        Route::get('skills/{skill}/edit', [SkillController::class, 'index'])->name('skills.edit');
        Route::post('skills', [SkillController::class, 'store'])->name('skills.store');
        Route::patch('skills/{skill}', [SkillController::class, 'update'])->name('skills.update');
        Route::patch('skills/{skill}/archive', [SkillController::class, 'archive'])->name('skills.archive');
        Route::patch('skills/{skill}/restore', [SkillController::class, 'restore'])->name('skills.restore');
        Route::get('seo', [SeoController::class, 'edit'])->name('seo');
        Route::patch('seo', [SeoController::class, 'update'])->name('seo.update');
        Route::get('account', [AccountController::class, 'edit'])->name('account');
        Route::patch('account', [AccountController::class, 'update'])->middleware('throttle:6,1,admin-account')->name('account.update');
    });
});
