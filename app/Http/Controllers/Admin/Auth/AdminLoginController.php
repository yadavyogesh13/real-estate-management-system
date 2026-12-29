<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AdminLoginController extends Controller
{
    public function create()
    {
        return view('admin.auth.login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'The provided credentials are incorrect.',
            ]);
        }

        $request->session()->regenerate();

        $user = Auth::user();

        if (!$user->hasAdminPanelAccess()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors([
                'email' => 'You do not have access to the admin panel.',
            ])->onlyInput('email');
        }

        if (
            $user->role?->slug === 'admin' ||
            $user->hasPermission('dashboard.view')
        ) {
            return redirect()->intended(route('admin.dashboard'));
        }

        foreach ($this->moduleLandingRoutes() as $permission => $route) {
            if ($user->hasPermission($permission)) {
                return redirect()->route($route);
            }
        }

        abort(403, 'No admin module is available for this account.');
    }

    private function moduleLandingRoutes(): array
    {
        return [
            'property.view' => 'admin.properties.index',
            'lead.view' => 'admin.leads.index',
            'site_visit.view' => 'admin.site-visits.index',
            'contact_message.view' => 'admin.contact-messages.index',
            'owner_submission.view' => 'admin.owner-submissions.index',
            'category.view' => 'admin.master-data.categories.index',
            'location.view' => 'admin.master-data.locations.index',
            'amenity.view' => 'admin.master-data.amenities.index',
            'blog_category.view' => 'admin.content.blog-categories.index',
            'blog.view' => 'admin.content.blogs.index',
            'page.view' => 'admin.content.pages.index',
            'faq.view' => 'admin.content.faqs.index',
            'testimonial.view' => 'admin.content.testimonials.index',
            'social_link.view' => 'admin.content.social-links.index',
            'setting.view' => 'admin.content.settings.index',
            'property_analytics.view' => 'admin.analytics.index',
            'reports.view' => 'admin.reports.index',
            'user.manage' => 'admin.agents.index',
        ];
    }

    public function destroy(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}