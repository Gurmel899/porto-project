<?php

use App\Http\Controllers\CvController;
use App\Http\Controllers\PortfolioController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortfolioController::class, 'index'])->name('portfolio.index');
Route::post('/contact', [PortfolioController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

Route::get('/cv', [CvController::class, 'show'])->name('cv.show');
Route::get('/cv/download', [CvController::class, 'download'])->name('cv.download');
