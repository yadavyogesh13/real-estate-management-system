<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\SitemapController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\Admin\Auth\AdminLoginController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PropertyController;
use App\Http\Controllers\Admin\SiteVisitController;
use App\Http\Controllers\Admin\LeadController;
use App\Http\Controllers\Admin\LeadActivityController;
use App\Http\Controllers\Admin\LeadSiteVisitController;
use App\Http\Controllers\Admin\LeadPropertyController as AdminLeadPropertyController;
use App\Http\Controllers\Admin\PropertyImageController;
use App\Http\Controllers\Admin\PropertyDocumentController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\AmenityController;
use App\Http\Controllers\Admin\ManagementPageController;
use App\Http\Controllers\Admin\AgentController;


Route::get('/sitemap.xml', [SitemapController::class, 'index'])
    ->name('sitemap');

Route::get('/robots.txt', [RobotsController::class, 'index'])
    ->name('robots');

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')
    ->name('admin.')
    ->group(function () {
        // Admin authentication routes.
        Route::middleware('guest')->group(function () {
            Route::get('/login', [AdminLoginController::class, 'create'])
                ->name('login');

            Route::post('/login', [AdminLoginController::class, 'store'])
                ->middleware('throttle:5,1')
                ->name('login.store');
        });

        // Routes for authenticated admin-panel users.
        Route::middleware(['auth', 'admin.access'])->group(function () {
            Route::post('/logout', [AdminLoginController::class, 'destroy'])
                ->name('logout');

            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->middleware('permission:dashboard.view')
                ->name('dashboard');

            Route::prefix('content')->name('content.')->group(function () {
                Route::get('/blog-categories', [ManagementPageController::class, 'cms'])
                    ->defaults('module', 'blog-categories')
                    ->middleware('permission:blog_category.view')
                    ->name('blog-categories.index');

                Route::get('/blogs', [ManagementPageController::class, 'cms'])
                    ->defaults('module', 'blogs')
                    ->middleware('permission:blog.view')
                    ->name('blogs.index');

                Route::get('/pages', [ManagementPageController::class, 'cms'])
                    ->defaults('module', 'pages')
                    ->middleware('permission:page.view')
                    ->name('pages.index');

                Route::get('/faqs', [ManagementPageController::class, 'cms'])
                    ->defaults('module', 'faqs')
                    ->middleware('permission:faq.view')
                    ->name('faqs.index');

                Route::get('/testimonials', [ManagementPageController::class, 'cms'])
                    ->defaults('module', 'testimonials')
                    ->middleware('permission:testimonial.view')
                    ->name('testimonials.index');

                Route::get('/social-links', [ManagementPageController::class, 'cms'])
                    ->defaults('module', 'social-links')
                    ->middleware('permission:social_link.view')
                    ->name('social-links.index');

                Route::get('/settings', [ManagementPageController::class, 'cms'])
                    ->defaults('module', 'settings')
                    ->middleware('permission:setting.view')
                    ->name('settings.index');
            });

            Route::get('/owner-submissions', [ManagementPageController::class, 'ownerSubmissions'])
                ->middleware('permission:owner_submission.view')
                ->name('owner-submissions.index');

            Route::get('/analytics', [ManagementPageController::class, 'analytics'])
                ->middleware('permission:property_analytics.view')
                ->name('analytics.index');

            Route::get('/reports', [ManagementPageController::class, 'reports'])
                ->middleware('permission:reports.view')
                ->name('reports.index');

            Route::prefix('agents')
                ->name('agents.')
                ->middleware('permission:user.manage')
                ->group(function () {
                    Route::get('/', [AgentController::class, 'index'])
                        ->name('index');
                    Route::get('/data', [AgentController::class, 'data'])
                        ->name('data');
                    Route::post('/', [AgentController::class, 'store'])
                        ->name('store');
                    Route::get('/{agent}', [AgentController::class, 'show'])
                        ->whereNumber('agent')
                        ->name('show');
                    Route::put('/{agent}', [AgentController::class, 'update'])
                        ->whereNumber('agent')
                        ->name('update');
                    Route::patch('/{agent}/status', [AgentController::class, 'status'])
                        ->whereNumber('agent')
                        ->name('status');
                });

            
            // Site Visit Management
            Route::prefix('site-visits')
                ->name('site-visits.')
                ->middleware('permission:site_visit.view')
                ->group(function () {

                    // AJAX listing and filters
                    Route::get('/data', [SiteVisitController::class, 'data'])
                        ->name('data');

                    // Dashboard statistics
                    Route::get('/statistics', [SiteVisitController::class, 'statistics'])
                        ->name('statistics');

                    // Main page
                    Route::get('/', [SiteVisitController::class, 'index'])
                        ->name('index');
                    
                    // Site Visit creation options
                    Route::get('/options', [SiteVisitController::class, 'options'])
                        ->middleware('permission:site_visit.create')
                        ->name('options');

                    // Schedule a new site visit
                    Route::post('/', [SiteVisitController::class, 'store'])
                        ->middleware('permission:site_visit.create')
                        ->name('store');

                    // Update editable site visit details
                    Route::put('/{siteVisit}', [SiteVisitController::class, 'update'])
                        ->middleware('permission:site_visit.update')
                        ->name('update');
                    
                    // Reschedule an existing site visit
                    Route::patch('/{siteVisit}/reschedule',[SiteVisitController::class, 'reschedule'])
                        ->middleware('permission:site_visit.reschedule')
                        ->name('reschedule');

                    // Reassign a site visit to another agent
                    Route::patch('/{siteVisit}/assign', [SiteVisitController::class, 'assign'])
                        ->middleware('permission:site_visit.assign')
                        ->name('assign');

                        // Complete site visit
                        Route::patch('/{siteVisit}/complete',[SiteVisitController::class, 'complete'])
                            ->middleware('permission:site_visit.complete')
                            ->name('complete');

                        // Mark site visit as no-show
                        Route::patch('/{siteVisit}/no-show',[SiteVisitController::class, 'noShow'])
                            ->middleware('permission:site_visit.no_show')
                            ->name('no-show');

                        // Cancel site visit
                        Route::patch('/{siteVisit}/cancel',[SiteVisitController::class, 'cancel'])
                            ->middleware('permission:site_visit.cancel')
                            ->name('cancel');
                        
                        Route::get('/calendar-data',[SiteVisitController::class, 'calendarData'])
                            ->middleware('permission:site_visit.view')
                            ->name('calendar-data');


                });


            // Property management.
            Route::get('/properties', [PropertyController::class, 'index'])
                ->middleware('permission:property.view')
                ->name('properties.index');

            Route::prefix('properties')
                ->name('properties.')
                ->group(function () {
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
                    
                    Route::get('/{property}/enquiries', [PropertyController::class, 'enquiries'])
                        ->middleware('permission:contact_message.view')
                        ->name('enquiries');

                    Route::delete('/{property}', [PropertyController::class, 'destroy'])
                        ->middleware('permission:property.delete')
                        ->name('destroy');

                    // Property Status History
                    Route::get('/{property}/status-history', [PropertyController::class,'statusHistory'])
                        ->middleware('permission:property.view')
                        ->name('status-history');
            });

            // Lead list and read-only endpoints.
            Route::middleware('permission:lead.view')->group(function () {
                Route::get('/leads', [LeadController::class, 'index'])
                    ->name('leads.index');

                Route::get('/leads/data', [LeadController::class, 'data'])
                    ->name('leads.data');

                Route::get('/leads/options', [LeadController::class, 'options'])
                    ->name('leads.options');

                Route::get('/leads/export', [LeadController::class, 'export'])
                    ->name('leads.export');

                Route::get('/leads/{lead}/view', [LeadController::class, 'showPage'])
                    ->name('leads.show-page');

                Route::get('/leads/{lead}/details', [LeadController::class, 'show'])
                    ->name('leads.show');

                Route::get('/leads/{lead}/properties', [AdminLeadPropertyController::class, 'index'])
                    ->name('leads.properties.index');
            });

            // Lead creation and editing.
            Route::post('/leads', [LeadController::class, 'store'])
                ->middleware('permission:lead.create')
                ->name('leads.store');

            Route::get('/leads/{lead}/edit-data', [LeadController::class, 'editData'])
                ->middleware('permission:lead.update')
                ->name('leads.edit-data');

            Route::put('/leads/{lead}', [LeadController::class, 'update'])
                ->middleware('permission:lead.update')
                ->name('leads.update');

            // Lead activities, assignment, pipeline, and closing actions.
            Route::prefix('leads/{lead}')
                ->name('leads.')
                ->group(function () {
                    Route::get('/activities', [LeadActivityController::class, 'index'])
                        ->middleware('permission:lead.activity.view')
                        ->name('activities.index');

                    Route::post('/activities', [LeadActivityController::class, 'store'])
                        ->middleware('permission:lead.activity.create')
                        ->name('activities.store');

                    Route::patch('/follow-up', [LeadActivityController::class, 'followUp'])
                        ->middleware('permission:lead.follow_up.update')
                        ->name('follow-up');

                    Route::patch('/assign', [LeadController::class, 'assign'])
                        ->middleware('permission:lead.assign')
                        ->name('assign');

                    Route::patch('/status', [LeadController::class, 'updateStatus'])
                        ->middleware('permission:lead.status.update')
                        ->name('status');

                    Route::patch('/priority', [LeadController::class, 'updatePriority'])
                        ->middleware('permission:lead.update')
                        ->name('priority');

                    Route::post('/convert', [LeadController::class, 'convert'])
                        ->middleware('permission:lead.convert')
                        ->name('convert');

                    Route::post('/mark-lost', [LeadController::class, 'markLost'])
                        ->middleware('permission:lead.mark_lost')
                        ->name('mark-lost');

                    // Site visits for this lead.
                    Route::get('/site-visits', [LeadSiteVisitController::class, 'index'])
                        ->middleware('permission:site_visit.view')
                        ->name('site-visits.index');

                    Route::get('/site-visits/options', [LeadSiteVisitController::class, 'options'])
                        ->middleware('permission:site_visit.view')
                        ->name('site-visits.options');

                    Route::post('/site-visits', [LeadSiteVisitController::class, 'store'])
                        ->middleware('permission:site_visit.create')
                        ->name('site-visits.store');

                    Route::put('/site-visits/{siteVisit}', [LeadSiteVisitController::class, 'update'])
                        ->middleware('permission:site_visit.update')
                        ->name('site-visits.update');

                    Route::patch('/site-visits/{siteVisit}/assign', [LeadSiteVisitController::class, 'assign'])
                        ->middleware('permission:site_visit.assign')
                        ->name('site-visits.assign');

                    Route::patch('/site-visits/{siteVisit}/confirm', [LeadSiteVisitController::class, 'confirm'])
                        ->middleware('permission:site_visit.confirm')
                        ->name('site-visits.confirm');

                    Route::patch('/site-visits/{siteVisit}/reschedule', [LeadSiteVisitController::class, 'reschedule'])
                        ->middleware('permission:site_visit.reschedule')
                        ->name('site-visits.reschedule');

                    Route::patch('/site-visits/{siteVisit}/complete', [LeadSiteVisitController::class, 'complete'])
                        ->middleware('permission:site_visit.complete')
                        ->name('site-visits.complete');

                    Route::patch('/site-visits/{siteVisit}/no-show', [LeadSiteVisitController::class, 'noShow'])
                        ->middleware('permission:site_visit.no_show')
                        ->name('site-visits.no-show');

                    Route::patch('/site-visits/{siteVisit}/cancel', [LeadSiteVisitController::class, 'cancel'])
                        ->middleware('permission:site_visit.cancel')
                        ->name('site-visits.cancel');
                });

            // Properties associated with a lead.
            Route::prefix('leads/{lead}/properties')
                ->name('leads.properties.')
                ->group(function () {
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

            // Bulk lead actions.
            Route::prefix('leads/bulk')->name('leads.bulk.')->group(function () {
                Route::post('/assign', [LeadController::class, 'bulkAssign'])
                    ->middleware('permission:lead.assign')
                    ->name('assign');

                Route::post('/status', [LeadController::class, 'bulkUpdateStatus'])
                    ->middleware('permission:lead.status.update')
                    ->name('status');

                Route::post('/priority', [LeadController::class, 'bulkUpdatePriority'])
                    ->middleware('permission:lead.update')
                    ->name('priority');
            });


            // Property Image Gallery
            Route::get('/properties/{property}/images', [
                PropertyImageController::class,
                'index'
            ])
                ->middleware('permission:property.view')
                ->name('properties.images.index');

            Route::post('/properties/{property}/images', [
                PropertyImageController::class,
                'store'
            ])
                ->middleware('permission:property.update')
                ->name('properties.images.store');

            Route::patch('/properties/{property}/images/{image}/primary', [
                PropertyImageController::class,
                'setPrimary'
            ])
                ->middleware('permission:property.update')
                ->name('properties.images.primary');

            Route::delete('/properties/{property}/images/{image}', [
                PropertyImageController::class,
                'destroy'
            ])
                ->middleware('permission:property.update')
                ->name('properties.images.destroy');


            /*
            |--------------------------------------------------------------------------
            | Property Document Management
            |--------------------------------------------------------------------------
            */
            Route::get('/properties/{property}/documents', [PropertyDocumentController::class,'index'])
                ->middleware('permission:property.view')
                ->name('properties.documents.index');

            Route::post('/properties/{property}/documents', [PropertyDocumentController::class,'store'])
                ->middleware('permission:property.update')
                ->name('properties.documents.store');

            Route::get('/properties/{property}/documents/{document}/download', [PropertyDocumentController::class,'download'])
                ->middleware('permission:property.view')
                ->name('properties.documents.download');

            Route::delete('/properties/{property}/documents/{document}', [PropertyDocumentController::class,'destroy'])
                ->middleware('permission:property.update')
                ->name('properties.documents.destroy');
            Route::patch('/properties/{property}/featured',[PropertyController::class, 'updateFeatured'])
                ->middleware('permission:property.update')
                ->name('properties.featured');
            
                
                /*
                |--------------------------------------------------------------------------
                | Contact Message Management
                |--------------------------------------------------------------------------
                */

                Route::prefix('contact-messages')
                    ->name('contact-messages.')
                    ->group(function () {

                        // Main page
                        Route::get('/', [ContactMessageController::class, 'index'])
                            ->middleware('permission:contact_message.view')
                            ->name('index');

                        // AJAX listing
                        Route::get('/data', [ContactMessageController::class, 'data'])
                            ->middleware('permission:contact_message.view')
                            ->name('data');
                        
                        Route::get('/options', [ContactMessageController::class, 'options'])
                            ->middleware('permission:contact_message.assign')
                            ->name('options');

                        // View individual message
                        Route::get('/{contactMessage}', [ContactMessageController::class, 'show'])
                            ->middleware('permission:contact_message.view')
                            ->name('show');

                        // Assign message
                        Route::patch('/{contactMessage}/assign', [ContactMessageController::class, 'assign'])
                            ->middleware('permission:contact_message.assign')
                            ->name('assign');

                        // Reply to message
                        Route::patch('/{contactMessage}/reply', [ContactMessageController::class, 'reply'])
                            ->middleware('permission:contact_message.reply')
                            ->name('reply');

                        // Close message
                        Route::patch('/{contactMessage}/close', [ContactMessageController::class, 'close'])
                            ->middleware('permission:contact_message.close')
                            ->name('close');
                });


/*
|--------------------------------------------------------------------------
| Master Data Management
|--------------------------------------------------------------------------
*/

Route::prefix('master-data')->name('master-data.')->group(function () {

    // Categories
    Route::prefix('categories')->name('categories.')->group(function () {

        Route::get('/', [CategoryController::class, 'index'])
            ->middleware('permission:category.view')
            ->name('index');

        Route::get('/data', [CategoryController::class, 'data'])
            ->middleware('permission:category.view')
            ->name('data');

        Route::get('/{category}', [CategoryController::class, 'show'])
            ->middleware('permission:category.view')
            ->name('show');

        Route::post('/', [CategoryController::class, 'store'])
            ->middleware('permission:category.create')
            ->name('store');

        Route::put('/{category}', [CategoryController::class, 'update'])
            ->middleware('permission:category.update')
            ->name('update');

        Route::patch('/{category}/status', [CategoryController::class, 'status'])
            ->middleware('permission:category.update')
            ->name('status');
        
        Route::get('/options', [CategoryController::class, 'options'])
            ->middleware('permission:category.view')
            ->name('options');
    });

    // Locations
    Route::prefix('locations')->name('locations.')->group(function () {

        Route::get('/', [LocationController::class, 'index'])
            ->middleware('permission:location.view')
            ->name('index');

        Route::get('/data', [LocationController::class, 'data'])
            ->middleware('permission:location.view')
            ->name('data');

        Route::get('/{location}', [LocationController::class, 'show'])
            ->middleware('permission:location.view')
            ->name('show');

        Route::post('/', [LocationController::class, 'store'])
            ->middleware('permission:location.create')
            ->name('store');

        Route::put('/{location}', [LocationController::class, 'update'])
            ->middleware('permission:location.update')
            ->name('update');

        Route::patch('/{location}/status', [LocationController::class, 'status'])
            ->middleware('permission:location.update')
            ->name('status');

        Route::get('/options', [LocationController::class, 'options'])
            ->middleware('permission:location.view')
            ->name('options');
    });

    // Amenities
    Route::prefix('amenities')->name('amenities.')->group(function () {

        Route::get('/', [AmenityController::class, 'index'])
            ->middleware('permission:amenity.view')
            ->name('index');

        Route::get('/data', [AmenityController::class, 'data'])
            ->middleware('permission:amenity.view')
            ->name('data');

        Route::get('/{amenity}', [AmenityController::class, 'show'])
            ->middleware('permission:amenity.view')
            ->name('show');

        Route::post('/', [AmenityController::class, 'store'])
            ->middleware('permission:amenity.create')
            ->name('store');

        Route::put('/{amenity}', [AmenityController::class, 'update'])
            ->middleware('permission:amenity.update')
            ->name('update');

        Route::patch('/{amenity}/status', [AmenityController::class, 'status'])
            ->middleware('permission:amenity.update')
            ->name('status');

        Route::get('/options', [AmenityController::class, 'options'])
            ->middleware('permission:amenity.view')
            ->name('options');
    });
});


        });
    });
