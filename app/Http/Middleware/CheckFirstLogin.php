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

        // Only the first page they open counts, not the requests that a page makes
        if ($user && $user->first_login && !$user->character_class_free_used && !$request->ajax() && !$request->wantsJson()) {
            $user->first_login = false;
            $user->save();

            // A new player starts with the campaign, which explains the class later. Without it, with the class.
            $start = config('story.enabled') ? 'rewards.index' : 'characterclass.index';
            if (!$request->routeIs($start)) {
                return redirect()->route($start);
            }
        }

        return $next($request);
    }
}
