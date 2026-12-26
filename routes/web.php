<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\SitemapController;
use App\Http\Controllers\RobotsController;

use App\Http\Controllers\Admin\Auth\AdminLoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PropertyController;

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

        // Admin Properties routes
        Route::get('/properties', [PropertyController::class, 'index'])
            ->name('properties.index')
            ->middleware('permission:property.view');

        Route::prefix('properties')->name('properties.')->group(function () {

            Route::get('/data', [PropertyController::class, 'data'])
                ->middleware('permission:property.view')
                ->name('data');

            Route::get('/options', [PropertyController::class, 'options'])
                ->middleware('permission:property.create')
                ->name('options');

            Route::post('/', [PropertyController::class, 'store'])
                ->middleware('permission:property.create')
                ->name('store');

            Route::get('/{property}', [PropertyController::class, 'show'])
                ->middleware('permission:property.update')
                ->name('show');

            Route::put('/{property}', [PropertyController::class, 'update'])
                ->middleware('permission:property.update')
                ->name('update');

            Route::patch('/{property}/status', [PropertyController::class, 'updateStatus'])
                ->middleware('permission:property.update')
                ->name('status');

            Route::patch('/{property}/images/{image}/primary', [PropertyController::class, 'setPrimaryImage'])
                ->middleware('permission:property.update')
                ->name('images.primary');

            Route::delete('/{property}/images/{image}', [PropertyController::class, 'deleteImage'])
                ->middleware('permission:property.update')
                ->name('images.delete');

            Route::delete('/{property}', [PropertyController::class, 'destroy'])
                ->middleware('permission:property.delete')
                ->name('destroy');
        });
    });

    
});

Route::get('/', function () {
    return view('welcome');
});
