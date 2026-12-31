<?php

namespace OGame\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckFirstLogin
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Skip during testing to avoid breaking tests
        if (app()->environment('testing')) {
            return $next($request);
        }

        $user = $request->user();

        // Only the first page they open counts, not the requests that a page makes.
        if ($user && $user->first_login && !$request->ajax() && !$request->wantsJson()) {
            $user->first_login = false;
            $user->save();

            // Whoever leaves without finishing keeps the name they were given and plays without a class.
            if (!$user->commander_created && !$request->routeIs('commander.index')) {
                return redirect()->route('commander.index');
            }
        }

        return $next($request);
    }
}
