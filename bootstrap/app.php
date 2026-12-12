<?php

use App\Http\Middleware\EnsurePanelAccess;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // SEC-04: trust the reverse proxy, and only the reverse proxy.
        //
        // '*' made Laravel believe any X-Forwarded-For, which let a visitor
        // mint a fresh rate-limit key on every request and walk straight past
        // the CAPTCHA throttles on the public forms. The list is deliberately
        // just loopback (php artisan serve, cloudflared, nginx on the same box);
        // add your proxy's own CIDR through TRUSTED_PROXIES when you front the
        // app with a separate machine.
        $middleware->trustProxies(
            at: array_filter(array_map(
                'trim',
                explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))
            )),
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_HOST
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO
                | \Illuminate\Http\Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        // CORS belongs to the API group only. Appending it to the web group
        // sprayed CORS headers onto every HTML page and allowed browser
        // preflights the app never intended (SEC-11).
        $middleware->alias([
            'cors' => HandleCors::class,
            'security.headers' => SecurityHeaders::class,
            'panel' => EnsurePanelAccess::class,
        ]);

        $middleware->web(append: [
            SecurityHeaders::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
