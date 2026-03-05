<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureOnboardingCompleted
{
    /**
     * Redirect authenticated users to the onboarding screen
     * if they haven't chosen a business type yet.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (
            Auth::check() && is_null(Auth::user()->business_structure) && ! $request->routeIs('onboarding.*')
        ) {
            return redirect()->route('onboarding.select', ['locale' => app()->getLocale()]);
        }

        return $next($request);
    }
}
