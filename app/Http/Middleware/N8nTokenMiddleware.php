<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class N8nTokenMiddleware
{
    /**
     * Validate that the request comes from N8N by checking the X-N8N-Token header.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-N8N-Token');
        $expected = config('n8n.internal_token');

        if (!$token || !$expected || $token !== $expected) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return $next($request);
    }
}
