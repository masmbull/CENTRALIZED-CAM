<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiTokenIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if (blank($bearer)) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $token = ApiToken::where('token', $bearer)
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->with('user')
            ->first();

        if (! $token || ! $token->user || ! $token->user->is_active) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($token->isExpired()) {
            return response()->json(['message' => 'Token expired.'], 401);
        }

        $token->update(['last_used_at' => now()]);

        // Set the user on the auth guard so Gate policies resolve the current user.
        Auth::guard()->setUser($token->user);

        return $next($request);
    }
}

