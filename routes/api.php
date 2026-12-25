<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\PropertyController;
use App\Http\Controllers\Api\V1\PropertyImageController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\LeadActivityController;
use App\Http\Controllers\Api\V1\LeadPropertyController;
use App\Http\Controllers\Api\V1\SiteVisitController;
use App\Http\Controllers\Api\V1\LeadSiteVisitController;
use App\Http\Controllers\Api\V1\ContactMessageController;
use App\Http\Controllers\Api\V1\PropertyOwnerSubmissionController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\ReportController;

use App\Http\Controllers\Api\V1\Public\PublicHomeController;
use App\Http\Controllers\Api\V1\Public\PublicPropertyController;
use App\Http\Controllers\Api\V1\Public\PublicMasterDataController;
use App\Http\Controllers\Api\V1\Public\PublicBlogController;
use App\Http\Controllers\Api\V1\Public\PublicContentController;

Route::prefix('v1')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Public API Routes
    |--------------------------------------------------------------------------
    */

    Route::prefix('auth')->middleware('throttle:5,1')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
    });

    // Public Website Form
    Route::post('/contact-messages', [
        ContactMessageController::class,
        'store',
    ])->middleware('throttle:5,1');

    Route::post('/owner-submissions', [
        PropertyOwnerSubmissionController::class,
        'store',
    ])->middleware('throttle:3,1');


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



    // Lead Management APIs
    Route::middleware('auth:sanctum')
    ->prefix('leads')
    ->group(function () {

        // Lead CRUD
        Route::get('/', [LeadController::class, 'index'])
            ->middleware('permission:lead.view');

        Route::post('/', [LeadController::class, 'store'])
            ->middleware('permission:lead.create');

        Route::get('/{lead}', [LeadController::class, 'show'])
            ->whereNumber('lead')
            ->middleware('permission:lead.view');

        Route::put('/{lead}', [LeadController::class, 'update'])
            ->whereNumber('lead')
            ->middleware('permission:lead.update');

        Route::patch('/{lead}', [LeadController::class, 'update'])
            ->whereNumber('lead')
            ->middleware('permission:lead.update');

        Route::delete('/{lead}', [LeadController::class, 'destroy'])
            ->whereNumber('lead')
            ->middleware('permission:lead.delete');

        // Assignment
        Route::patch(
            '/{lead}/assign',
            [LeadController::class, 'assign']
        )->whereNumber('lead')
            ->middleware('permission:lead.assign');

        // Status
        Route::patch(
            '/{lead}/status',
            [LeadController::class, 'updateStatus']
        )->whereNumber('lead')
            ->middleware('permission:lead.status.update');

        // Follow-up
        Route::patch(
            '/{lead}/follow-up',
            [LeadController::class, 'followUp']
        )->whereNumber('lead')
            ->middleware('permission:lead.follow_up.update');

        // Activities
        Route::get(
            '/{lead}/activities',
            [LeadActivityController::class, 'index']
        )->whereNumber('lead')
            ->middleware('permission:lead.activity.view');

        Route::post(
            '/{lead}/activities',
            [LeadActivityController::class, 'store']
        )->whereNumber('lead')
            ->middleware('permission:lead.activity.create');

        // Interested properties
        Route::put(
            '/{lead}/properties',
            [LeadPropertyController::class, 'sync']
        )->whereNumber('lead')
            ->middleware('permission:lead.property.manage');

        Route::delete(
            '/{lead}/properties/{property}',
            [LeadPropertyController::class, 'destroy']
        )->whereNumber('lead')
            ->whereNumber('property')
            ->middleware('permission:lead.property.manage');

        // Final pipeline actions
        Route::post(
            '/{lead}/convert',
            [LeadController::class, 'convert']
        )->whereNumber('lead')
            ->middleware('permission:lead.convert');

        Route::post(
            '/{lead}/mark-lost',
            [LeadController::class, 'markLost']
        )->whereNumber('lead')
            ->middleware('permission:lead.mark_lost');
    });
    
    Route::middleware('auth:sanctum')
    ->group(function () {

        Route::middleware('permission:site_visit.view')->group(function () {
            Route::get('/site-visits', [SiteVisitController::class, 'index']);

            Route::get('/site-visits/{siteVisit}', [
                SiteVisitController::class,
                'show',
            ]);

            Route::get('/leads/{lead}/site-visits', [
                LeadSiteVisitController::class,
                'index',
            ]);
        });

        Route::post('/site-visits', [
            SiteVisitController::class,
            'store',
        ]);

        Route::put('/site-visits/{siteVisit}', [
            SiteVisitController::class,
            'update',
        ]);

        Route::patch('/site-visits/{siteVisit}', [
            SiteVisitController::class,
            'update',
        ]);

        Route::patch('/site-visits/{siteVisit}/assign', [
            SiteVisitController::class,
            'assign',
        ]);

        Route::patch('/site-visits/{siteVisit}/confirm', [
            SiteVisitController::class,
            'confirm',
        ])->middleware('permission:site_visit.confirm');

        Route::patch('/site-visits/{siteVisit}/reschedule', [
            SiteVisitController::class,
            'reschedule',
        ]);

        Route::patch('/site-visits/{siteVisit}/complete', [
            SiteVisitController::class,
            'complete',
        ]);

        Route::patch('/site-visits/{siteVisit}/no-show', [
            SiteVisitController::class,
            'noShow',
        ])->middleware('permission:site_visit.no_show');

        Route::patch('/site-visits/{siteVisit}/cancel', [
            SiteVisitController::class,
            'cancel',
        ]);
    });

    Route::middleware('auth:sanctum')
    ->group(function () {

        // Contact messages
        Route::middleware('permission:contact_message.view')->group(function () {
            Route::get('/contact-messages', [
                ContactMessageController::class,
                'index',
            ]);

            Route::get('/contact-messages/{contactMessage}', [
                ContactMessageController::class,
                'show',
            ]);
        });

        Route::patch('/contact-messages/{contactMessage}/assign', [
            ContactMessageController::class,
            'assign',
        ]);

        Route::patch('/contact-messages/{contactMessage}/reply', [
            ContactMessageController::class,
            'reply',
        ]);

        Route::patch('/contact-messages/{contactMessage}/close', [
            ContactMessageController::class,
            'close',
        ])->middleware('permission:contact_message.close');


        // Owner submissions
        Route::middleware('permission:owner_submission.view')->group(function () {
            Route::get('/owner-submissions', [
                PropertyOwnerSubmissionController::class,
                'index',
            ]);

            Route::get('/owner-submissions/{submission}', [
                PropertyOwnerSubmissionController::class,
                'show',
            ]);
        });

        Route::patch('/owner-submissions/{submission}/assign-reviewer', [
            PropertyOwnerSubmissionController::class,
            'assignReviewer',
        ]);

        Route::patch('/owner-submissions/{submission}/approve', [
            PropertyOwnerSubmissionController::class,
            'approve',
        ])->middleware('permission:owner_submission.approve');

        Route::patch('/owner-submissions/{submission}/reject', [
            PropertyOwnerSubmissionController::class,
            'reject',
        ]);

        Route::post('/owner-submissions/{submission}/convert', [
            PropertyOwnerSubmissionController::class,
            'convert',
        ])->middleware('permission:owner_submission.convert');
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

    // Dashboard APIs
    Route::prefix('dashboard')
    ->middleware('permission:dashboard.view')
    ->group(function () {

        Route::get('/overview', [
            DashboardController::class,
            'overview',
        ]);

        Route::get('/property-stats', [
            DashboardController::class,
            'propertyStats',
        ]);

        Route::get('/lead-stats', [
            DashboardController::class,
            'leadStats',
        ]);

        Route::get('/site-visit-stats', [
            DashboardController::class,
            'siteVisitStats',
        ]);

        Route::get('/enquiry-stats', [
            DashboardController::class,
            'enquiryStats',
        ]);

        Route::get('/agent-performance', [
            DashboardController::class,
            'agentPerformance',
        ]);
    });


    // Reports APIs
    Route::prefix('reports')
    ->middleware('permission:reports.view')
    ->group(function () {

        Route::get('/leads', [
            ReportController::class,
            'leads',
        ]);

        Route::get('/properties', [
            ReportController::class,
            'properties',
        ]);

        Route::get('/site-visits', [
            ReportController::class,
            'siteVisits',
        ]);
    });

    /*
|--------------------------------------------------------------------------
| Public Website APIs
|--------------------------------------------------------------------------
*/

    Route::prefix('public')
    ->middleware('throttle:60,1')
    ->group(function () {

        // Homepage
        Route::get('/home', [PublicHomeController::class, 'index']);

        // Properties
        Route::get('/properties', [PublicPropertyController::class, 'index']);
        Route::get('/properties/featured', [PublicPropertyController::class, 'featured']);
        Route::get('/properties/latest', [PublicPropertyController::class, 'latest']);
        Route::get('/properties/{slug}', [PublicPropertyController::class, 'show']);

        // Master data
        Route::get('/categories', [PublicMasterDataController::class, 'categories']);
        Route::get('/locations', [PublicMasterDataController::class, 'locations']);
        Route::get('/amenities', [PublicMasterDataController::class, 'amenities']);

        // Blogs
        Route::get('/blogs', [PublicBlogController::class, 'index']);
        Route::get('/blogs/{slug}', [PublicBlogController::class, 'show']);
        Route::get('/blog-categories', [PublicMasterDataController::class, 'blogCategories']);

        // CMS pages
        Route::get('/pages/{slug}', [PublicContentController::class, 'page']);

        // Website content
        Route::get('/faqs', [PublicContentController::class, 'faqs']);
        Route::get('/testimonials', [PublicContentController::class, 'testimonials']);
        Route::get('/social-links', [PublicContentController::class, 'socialLinks']);
        Route::get('/settings', [PublicContentController::class, 'settings']);
    });

});

