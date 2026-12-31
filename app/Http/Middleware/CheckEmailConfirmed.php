<?php

namespace OGame\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use OGame\Services\EmailConfirmationService;
use Symfony\Component\HttpFoundation\Response;

class CheckEmailConfirmed
{
    public function __construct(private EmailConfirmationService $confirmation)
    {
    }

    /**
     * Whoever has not confirmed the email address in time has to do it before playing on.
     *
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !app('impersonate')->isImpersonating() && $this->confirmation->isOverdue($user)) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
