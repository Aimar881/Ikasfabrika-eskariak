<?php

use App\Http\Middleware\ErabiltzaileAktiboa;
use App\Http\Middleware\SegurtasunGoiburuak;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Nginx alderantzizko proxy gisa (eta, beharbada, ikastetxeko suebakia) aurrean daude.
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '127.0.0.1,172.16.0.0/12,10.0.0.0/8,192.168.0.0/16'));
        $middleware->redirectGuestsTo(fn () => route('saioa.hasi'));
        $middleware->redirectUsersTo(fn () => route('ataria'));
        $middleware->web(append: [SegurtasunGoiburuak::class, ErabiltzaileAktiboa::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
