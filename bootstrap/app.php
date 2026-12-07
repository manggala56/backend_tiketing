<?php

use App\Http\Middleware\AuthenticateKiosk;
use App\Http\Middleware\AuthenticateTechnician;
use App\Http\Middleware\EnsureKioskOperational;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'kiosk.auth' => AuthenticateKiosk::class,
            'kiosk.operational' => EnsureKioskOperational::class,
            'kiosk.tech' => AuthenticateTechnician::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/v1/kiosk/*')) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'VALIDATION_ERROR',
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) {
            if ($request->is('api/v1/kiosk/*')) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'RESOURCE_NOT_FOUND',
                    'message' => 'Resource tidak ditemukan.',
                    'errors' => null,
                ], 404);
            }
        });
    })->create();
