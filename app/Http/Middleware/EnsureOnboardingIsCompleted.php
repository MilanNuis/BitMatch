<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingIsCompleted
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user !== null &&
            is_null($user->onboarding_completed_at) &&
            ! $request->routeIs('onboarding.*')
        ) {
            return redirect()->route('onboarding.create');
        }

        return $next($request);
    }
}
