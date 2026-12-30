<?php

namespace OGame\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Orders that end by sending the browser to a page answer the interface with their message instead.
 */
class AnswerOrders
{
    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (!$request->expectsJson() || !$response instanceof RedirectResponse) {
            return $response;
        }

        $error = $request->session()->pull('error');
        $message = $error ?? $request->session()->pull('success') ?? $request->session()->pull('status');

        return response()->json(['success' => $error === null, 'message' => $message, 'url' => $response->getTargetUrl()]);
    }
}
