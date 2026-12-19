<?php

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
        // La langue est fixée pour chaque page web.
        $middleware->web(append: [\App\Http\Middleware\SetLocale::class]);
        // "role:admin" vérifie le rôle de l'utilisateur connecté.
        $middleware->alias(['role' => \App\Http\Middleware\EnsureRole::class]);
        // Un visiteur non connecté est renvoyé vers la page de connexion.
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
