<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $user = $request->user();

        if (!$user || !($user->currentAccessToken() instanceof PersonalAccessToken)) {
            return response()->json([
                'message' => 'API token required.',
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'message' => 'Your account is not active.',
            ], 403);
        }

        if (
            !in_array($user->role, $roles, true)
            || !$user->tokenCan($user->role)
        ) {
            return response()->json([
                'message' => 'You do not have access to this resource.',
            ], 403);
        }

        return $next($request);
    }
}
