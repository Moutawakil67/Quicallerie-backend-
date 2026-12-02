<?php

use App\Exceptions\MetierException;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\EnsureCompteActif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'permission' => CheckPermission::class,
            'compte.actif' => EnsureCompteActif::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (MetierException $e, Request $request) {
            $payload = [
                'message' => $e->getMessage(),
                'code' => $e->errorCode,
            ];

            if (! empty($e->errors)) {
                $payload['errors'] = $e->errors;
            }

            return response()->json($payload, $e->status);
        });
    })->create();
