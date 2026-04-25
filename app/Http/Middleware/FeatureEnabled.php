<?php

namespace App\Http\Middleware;

use App\Models\Feature;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FeatureEnabled
{
    /**
     * Check if the requested feature flag is enabled.
     * Usage: ->middleware('feature:facebook_feed')
     */
    public function handle(Request $request, Closure $next, string $key): Response
    {
        if (!Feature::isEnabled($key)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Feature not enabled'], 403);
            }
            return redirect()->route('dashboard')->with('error', 'This feature is not yet enabled.');
        }

        return $next($request);
    }
}
