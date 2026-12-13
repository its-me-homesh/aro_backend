<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
class PrependBackendToRequestUri
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        // Log::info('🔍 Original full URL: ' . $request->fullUrl());

        // Get query params and remove malformed keys
        $queryParams = $request->query();
        foreach (array_keys($queryParams) as $key) {
            if (str_starts_with($key, '/api/')) {
                unset($queryParams[$key]);
            }
        }

        // Rebuild query string
        $cleanQueryString = http_build_query($queryParams);

        // Build clean URI
        $originalPath = $request->getPathInfo();
        $cleanUri = '/backend' . $originalPath . ($cleanQueryString ? '?' . $cleanQueryString : '');

        // Update the raw server variables to clean version
        $request->server->set('REQUEST_URI', $cleanUri);
        $request->server->set('QUERY_STRING', $cleanQueryString);

        // Also update PHP globals so Laravel uses clean URL for signature
        $_SERVER['REQUEST_URI'] = $cleanUri;
        $_SERVER['QUERY_STRING'] = $cleanQueryString;

        // Log::info('🔧 Cleaned URI used for validation: ' . $cleanUri);

        if (! URL::hasValidSignature($request)) {
            // Log::warning('⛔ Signature validation failed for: ' . $request->fullUrl());
            throw new InvalidSignatureException;
        }

        // Optionally restore original server vars after validation if needed
        // $request->server->set('REQUEST_URI', $originalUri);
        // $_SERVER['REQUEST_URI'] = $originalUri;

        return $next($request);
    }


}
