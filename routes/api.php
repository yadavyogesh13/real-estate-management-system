<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\PropertyImageController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Public API Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('auth')->middleware('throttle:5,1')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
    });


    Route::middleware('auth:sanctum')
    ->prefix('properties')
    ->group(function () {

        // Property CRUD
        Route::get('/', [PropertyController::class, 'index'])
            ->middleware('permission:property.view');

        // Register slug route before the {property} route.
        Route::get('/slug/{slug}', [PropertyController::class, 'showBySlug'])
            ->middleware('permission:property.view');

        Route::post('/', [PropertyController::class, 'store']);

        Route::get('/{property}', [PropertyController::class, 'show'])
            ->whereNumber('property')
            ->middleware('permission:property.view');

        Route::put('/{property}', [PropertyController::class, 'update'])
            ->whereNumber('property');

        Route::patch('/{property}', [PropertyController::class, 'update'])
            ->whereNumber('property');

        Route::delete('/{property}', [PropertyController::class, 'destroy'])
            ->whereNumber('property');

        // Property status
        Route::patch(
            '/{property}/status',
            [PropertyController::class, 'updateStatus']
        )->whereNumber('property');

        // Amenities
        Route::get(
            '/{property}/amenities',
            [PropertyController::class, 'amenities']
        )->whereNumber('property');

        Route::put(
            '/{property}/amenities',
            [PropertyController::class, 'syncAmenities']
        )->whereNumber('property');

        // Images
        Route::post(
            '/{property}/images',
            [PropertyImageController::class, 'store']
        )->whereNumber('property');

        Route::delete(
            '/{property}/images/{image}',
            [PropertyImageController::class, 'destroy']
        )->whereNumber('property');

        Route::patch(
            '/{property}/images/{image}/primary',
            [PropertyImageController::class, 'setPrimary']
        )->whereNumber('property');

    });
    
    /*
    |--------------------------------------------------------------------------
    | Protected API Routes
    |--------------------------------------------------------------------------
    */

    Route::middleware('auth:sanctum')->group(function () {

        Route::prefix('auth')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
        });

        /*
        |--------------------------------------------------------------------------
        | Permission Testing Routes
        |--------------------------------------------------------------------------
        */

        Route::get('/admin/dashboard', function () {
            return \App\Support\ApiResponse::success(
                ['message' => 'Admin dashboard access granted.'],
                'Dashboard access successful.'
            );
        })->middleware('permission:dashboard.view');

        Route::get('/properties/manage', function () {
            return \App\Support\ApiResponse::success(
                ['message' => 'Property management access granted.'],
                'Permission verified.'
            );
        })->middleware('permission:property.view');

        Route::get('/admin/users', function () {
            return \App\Support\ApiResponse::success(
                ['message' => 'User management access granted.'],
                'Role verified.'
            );
        })->middleware('role:admin');

    });

});
