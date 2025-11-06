<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsBrand
{
    /**
     * Handle an incoming request.
     *
     * Ensures the authenticated user is a BRAND.
     *
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response) $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || $request->user()->user_type !== 'BRAND') {
            return response()->json([
                'success' => false,
                'message' => 'Access denied. Only brands can access this resource.',
                'errors'  => [
                    'error_code'    => 'user_type_mismatch',
                    'required_type' => 'BRAND',
                    'current_type'  => $request->user()?->user_type ?? 'guest',
                ],
            ], 403);
        }

        return $next($request);
    }
}
