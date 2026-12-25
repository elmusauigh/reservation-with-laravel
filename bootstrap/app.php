<?php

use App\Http\Middleware\IsOwner;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(
    basePath: dirname(__DIR__)
)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'owner' => IsOwner::class,
        ]);

        // Un utilisateur déjà connecté retrouve son espace au lieu du formulaire.
        $middleware->redirectUsersTo(
            fn (Request $request) => route($request->user()->is_owner ? 'owner' : 'client')
        );

        $middleware->trimStrings(except: [
            'mot_de_passe',
            'confirmation',
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->dontFlash([
            'id_carte',
            'mot_de_passe',
            'confirmation',
        ]);

    })->create();
