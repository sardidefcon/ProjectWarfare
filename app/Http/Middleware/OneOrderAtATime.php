<?php

namespace OGame\Http\Middleware;

use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Orders of the same player wait for each other. Two taps on a button, or two open tabs, would
 * otherwise both see the base as it was before the first one, and do the same thing twice.
 */
class OneOrderAtATime
{
    /**
     * Seconds that an order waits for its turn, and after which one that never ended is forgotten.
     */
    private const int PATIENCE = 10;
    private const int LIFETIME = 60;

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $userId = $request->user()?->id;
        // Some old addresses give orders with GET.
        $isOrder = !$request->isMethodSafe() || str_contains((string)$request->route()?->getName(), 'addbuildrequest');
        if ($userId === null || !$isOrder) {
            return $next($request);
        }

        $lock = Cache::lock("orders:{$userId}", self::LIFETIME);
        try {
            $lock->block(self::PATIENCE);
        } catch (LockTimeoutException) {
            abort(Response::HTTP_TOO_MANY_REQUESTS);
        }

        try {
            return $next($request);
        } finally {
            $lock->release();
        }
    }
}
