<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\SitemapController;
use App\Http\Controllers\RobotsController;

use App\Http\Controllers\Admin\Auth\AdminLoginController;
use App\Http\Controllers\Admin\DashboardController;

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

Route::get('/robots.txt', [RobotsController::class, 'index'])->name('robots');

// Admin authentication routes
Route::prefix('admin')->name('admin.')->group(function () {

    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminLoginController::class, 'create'])
            ->name('login');

        Route::post('/login', [AdminLoginController::class, 'store'])
            ->middleware('throttle:5,1')
            ->name('login.store');
    });

    Route::middleware(['auth', 'admin.access'])->group(function () {

        Route::post('/logout', [AdminLoginController::class, 'destroy'])
            ->name('logout');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->name('dashboard');
    });
});

Route::get('/', function () {
    return view('welcome');
});
