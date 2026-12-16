<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityAndPerformanceHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Security Headers
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-XSS-Protection', '1; mode=block');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Gzip compression hint if output buffering isn't automatically doing it
        if (! $response->headers->has('Content-Encoding') && function_exists('ob_gzhandler') && extension_loaded('zlib')) {
            // ob_gzhandler managed by php.ini or web server
        }

        // Cache-Control for static assets vs dynamic pages
        if ($request->is('build/*', 'img/*', 'css/*', 'js/*')) {
            $response->headers->set('Cache-Control', 'public, max-age=31536000, immutable');
        } elseif (! $response->headers->has('Cache-Control')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        return $response;
    }
}
