<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Public API Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('auth')->middleware('throttle:5,1')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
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
