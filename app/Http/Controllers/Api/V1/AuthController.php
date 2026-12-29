<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /**
     * Login and generate Sanctum token.
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('email', $validated['email'])
            ->where('status', 'active')
            ->first();

        if (
            !$user ||
            !Hash::check($validated['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (!$user->role || !$user->role->is_active) {
            return ApiResponse::error(
                'Your account role is inactive or not assigned.',
                403
            );
        }

        $token = $user->createToken(
            $validated['device_name'] ?? 'real-estate-api'
        );

        return ApiResponse::success([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => [
                    'id' => $user->role->id,
                    'name' => $user->role->name,
                    'slug' => $user->role->slug,
                ],
            ],
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ], 'Login successful.');
    }

    /**
     * Return authenticated user.
     */
    public function me(Request $request)
    {
        $user = $request->user()->load('role.permissions');

        return ApiResponse::success([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role?->name,
            'permissions' => $user->role?->slug === 'admin'
                ? Permission::active()->orderBy('module')->pluck('slug')
                : $user->role?->permissions
                    ->where('is_active', true)
                    ->pluck('slug')
                    ->values(),
        ], 'User profile retrieved successfully.');
    }

    /**
     * Revoke the current API token.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(
            null,
            'Logout successful.'
        );
    }
}
