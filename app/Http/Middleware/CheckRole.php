<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
                'data' => null,
            ], 401);
        }

        if (
            !$user->role ||
            !$user->role->is_active ||
            !in_array($user->role->slug, $roles, true)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Access denied.',
                'data' => null,
            ], 403);
        }

        return $next($request);
    }
}
