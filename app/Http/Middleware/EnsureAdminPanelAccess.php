<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminPanelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('admin.login');
        }

        if ($user->status !== 'active') {
            auth()->logout();

            return redirect()->route('admin.login')
                ->withErrors(['email' => 'Your account is inactive.']);
        }

        $isAdmin = $user->role?->slug === 'admin';
        $canViewDashboard = $user->hasPermission('dashboard.view');

        if (!$isAdmin && !$canViewDashboard) {
            abort(403, 'You are not authorized to access the admin panel.');
        }

        return $next($request);
    }
}