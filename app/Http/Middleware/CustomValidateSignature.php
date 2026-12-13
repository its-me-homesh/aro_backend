<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Log;

class CustomValidateSignature
{
    public function handle(Request $request, Closure $next)
    {
        Log::info('Before signature validation - original URI: ' . $request->getRequestUri());

        $original = $request->getRequestUri();

        // Temporarily prepend /backend for validation
        $request->server->set('REQUEST_URI', '/backend' . $original);

        Log::info('During signature validation - modified URI: ' . $request->getRequestUri());

        if (! URL::hasValidSignature($request)) {
            Log::warning('Signature validation failed for: ' . $request->fullUrl());
            throw new InvalidSignatureException;
        }

        // Restore original URI after validation
        $request->server->set('REQUEST_URI', $original);

        Log::info('After signature validation - restored URI: ' . $request->getRequestUri());

        return $next($request);
    }
}

