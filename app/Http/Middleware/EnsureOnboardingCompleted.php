<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureOnboardingCompleted
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (
            $user &&
            !$user->onboarding_completed &&
            !$request->routeIs('onboarding.*')
        ) {
            return redirect()->route('onboarding.index');
        }

        return $next($request);
    }
}