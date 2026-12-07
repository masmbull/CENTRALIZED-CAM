<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! password_verify($request->validated('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => __('auth.inactive'),
            ]);
        }

        // Revoke existing tokens for this user (single active session)
        $user->apiTokens()->delete();

        $token = ApiToken::create([
            'user_id' => $user->id,
            'name' => 'api-token',
            'token' => Str::random(64),
            'expires_at' => now()->addDays(7),
        ]);

        $user->update(['last_login_at' => now()]);

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'role_id', 'is_active']),
            'token' => $token->token,
            'expires_at' => $token->expires_at,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->apiTokens()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($request->user()->load('role'));
    }
}
