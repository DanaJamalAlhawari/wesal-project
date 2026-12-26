<?php

namespace App\Http\Middleware;

use App\Models\FamilyMember;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class FamilyAccessMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $member = $request->user();
        abort_unless($member instanceof FamilyMember
            && $member->currentAccessToken() instanceof PersonalAccessToken
            && $member->tokenCan('family') && $member->hasValidAccess(), 403);
        return $next($request);
    }
}
