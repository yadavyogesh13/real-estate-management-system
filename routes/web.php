<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\SitemapController;
use App\Http\Controllers\RobotsController;

use App\Http\Controllers\Admin\Auth\AdminLoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PropertyController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\LeadActivityController;
use App\Http\Controllers\Admin\LeadSiteVisitController;
use App\Http\Controllers\Admin\LeadPropertyController as AdminLeadPropertyController;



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

        // Lead Management
        Route::middleware('permission:lead.view')->group(function () {

            Route::get('/leads', [LeadController::class, 'index'])
                ->name('leads.index');

            // AJAX listing and statistics
            Route::get('/leads/data', [LeadController::class, 'data'])
                ->name('leads.data');

            // AJAX filter options
            Route::get('/leads/options', [LeadController::class, 'options'])
                ->name('leads.options');
            
            Route::get('/leads/{lead}/view', [LeadController::class, 'showPage'])
                ->name('leads.show-page');

            Route::get('/leads/{lead}/details', [LeadController::class, 'show'])
                ->name('leads.show');
        });

        Route::middleware('permission:lead.create')->group(function () {
            Route::post('/leads', [LeadController::class, 'store'])
                ->name('leads.store');
        });

        Route::middleware('permission:lead.update')->group(function () {
            Route::get('/leads/{lead}/edit-data', [LeadController::class, 'editData'])
                ->name('leads.edit-data');

            Route::put('/leads/{lead}', [LeadController::class, 'update'])
                ->name('leads.update');
        });


        Route::prefix('leads/{lead}')
            ->name('leads.')
            ->group(function () {

                Route::middleware('permission:lead.activity.view')->group(function () {
                    Route::get('/activities', [
                        LeadActivityController::class,
                        'index'
                    ])->name('activities.index');
                });

                Route::middleware('permission:lead.activity.create')->group(function () {
                    Route::post('/activities', [
                        LeadActivityController::class,
                        'store'
                    ])->name('activities.store');
                });

                Route::middleware('permission:lead.follow_up.update')->group(function () {
                    Route::patch('/follow-up', [
                        LeadActivityController::class,
                        'followUp'
                    ])->name('follow-up');
                });

                // Assign lead to an agent
                Route::patch('/assign', [
                    LeadController::class,
                    'assign'
                ])
                ->middleware('permission:lead.assign')
                ->name('assign');

                // Update lead status
                Route::patch('/status', [
                    LeadController::class,
                    'updateStatus'
                ])
                ->middleware('permission:lead.status.update')
                ->name('status');

                // Update lead priority
                Route::patch('/priority', [
                    LeadController::class,
                    'updatePriority'
                ])
                ->middleware('permission:lead.update')
                ->name('priority');

                Route::post('/convert', [
                    LeadController::class,
                    'convert'
                ])->middleware('permission:lead.convert')->name('convert');

                Route::post('/mark-lost', [
                    LeadController::class,
                    'markLost'
                ])->middleware('permission:lead.mark_lost')->name('mark-lost');

                 // View visits
                Route::get('/site-visits', [LeadSiteVisitController::class, 'index'])
                    ->middleware('permission:site_visit.view')
                    ->name('site-visits.index');
                
                Route::get('/site-visits/options', [LeadSiteVisitController::class, 'options'])
                    ->middleware('permission:site_visit.view')
                    ->name('site-visits.options');

                // Schedule a visit
                Route::post('/site-visits', [LeadSiteVisitController::class, 'store'])
                    ->middleware('permission:site_visit.create')
                    ->name('site-visits.store');

                // Update visit details
                Route::put('/site-visits/{siteVisit}', [LeadSiteVisitController::class, 'update'])
                    ->middleware('permission:site_visit.update')
                    ->name('site-visits.update');

                // Assign visit to an agent
                Route::patch('/site-visits/{siteVisit}/assign', [LeadSiteVisitController::class, 'assign'])
                    ->middleware('permission:site_visit.assign')
                    ->name('site-visits.assign');

                // Confirm visit
                Route::patch('/site-visits/{siteVisit}/confirm', [LeadSiteVisitController::class, 'confirm'])
                    ->middleware('permission:site_visit.confirm')
                    ->name('site-visits.confirm');

                // Reschedule visit
                Route::patch('/site-visits/{siteVisit}/reschedule', [LeadSiteVisitController::class, 'reschedule'])
                    ->middleware('permission:site_visit.reschedule')
                    ->name('site-visits.reschedule');

                // Complete visit
                Route::patch('/site-visits/{siteVisit}/complete', [LeadSiteVisitController::class, 'complete'])
                    ->middleware('permission:site_visit.complete')
                    ->name('site-visits.complete');

                // Mark no-show
                Route::patch('/site-visits/{siteVisit}/no-show', [LeadSiteVisitController::class, 'noShow'])
                    ->middleware('permission:site_visit.no_show')
                    ->name('site-visits.no-show');

                // Cancel visit
                Route::patch('/site-visits/{siteVisit}/cancel', [LeadSiteVisitController::class, 'cancel'])
                    ->middleware('permission:site_visit.cancel')
                    ->name('site-visits.cancel');

            });


            Route::prefix('leads/{lead}/properties')->name('leads.properties.')->group(function () {

                Route::get('/', [AdminLeadPropertyController::class, 'index'])
                    ->middleware('permission:lead.view')
                    ->name('index');

                Route::get('/options', [AdminLeadPropertyController::class, 'options'])
                    ->middleware('permission:lead.property.manage')
                    ->name('options');

                Route::put('/', [AdminLeadPropertyController::class, 'sync'])
                    ->middleware('permission:lead.property.manage')
                    ->name('sync');

                Route::delete('/{property}', [AdminLeadPropertyController::class, 'destroy'])
                    ->middleware('permission:lead.property.manage')
                    ->name('destroy');
            });

        });
         
    });

Route::get('/', function () {
    return view('welcome');
});
