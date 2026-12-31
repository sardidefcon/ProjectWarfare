<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use OGame\Http\Middleware\Admin;
use OGame\Http\Middleware\AnswerOrders;
use OGame\Http\Middleware\CheckBanned;
use OGame\Http\Middleware\CheckEmailConfirmed;
use OGame\Http\Middleware\CheckFirstLogin;
use OGame\Http\Middleware\GlobalGame;
use OGame\Http\Middleware\Locale;
use OGame\Http\Middleware\OneOrderAtATime;
use OGame\Http\Middleware\ServerTiming;
use OGame\Http\Middleware\TranslateAnswers;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        ['middleware' => ['web', 'auth']],
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->prepend(ServerTiming::class);
        // Locale must be APPENDED (not prepended) to the web group so that it executes
        // after StartSession. Prepending would place it before StartSession, making
        // $request->hasSession() return false and breaking session-based locale reading.
        // Appending still guarantees the locale is set before any route-specific middleware
        // (auth, globalgame, firstlogin) runs.
        $middleware->web(append: [Locale::class, TranslateAnswers::class]);
        $middleware->alias([
            'globalgame' => GlobalGame::class,
            'locale' => Locale::class,
            'oneorder' => OneOrderAtATime::class,
            'admin' => Admin::class,
            'answers' => AnswerOrders::class,
            'firstlogin' => CheckFirstLogin::class,
            'banned' => CheckBanned::class,
            'confirmed' => CheckEmailConfirmed::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
    })
    ->create();
