<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Replays the first response for a repeated Idempotency-Key (per user, for 24 hours).
 */
class EnsureIdempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! $key || ! $request->isMethod('POST')) {
            return $next($request);
        }

        $cacheKey = 'idempotency:'.$request->user()?->getAuthIdentifier().':'.sha1($key);

        return Cache::lock($cacheKey.':lock', 10)->block(5, function () use ($cacheKey, $request, $next) {
            if ($cached = Cache::get($cacheKey)) {
                return response($cached['body'], $cached['status'], [
                    'Content-Type' => $cached['type'],
                    'Idempotent-Replayed' => 'true',
                ]);
            }

            $response = $next($request);

            if ($response->getStatusCode() < 500) {
                Cache::put($cacheKey, [
                    'status' => $response->getStatusCode(),
                    'type' => $response->headers->get('Content-Type'),
                    'body' => $response->getContent(),
                ], now()->addDay());
            }

            return $response;
        });
    }
}
