<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        $middleware->alias([
            'admin' => AdminMiddleware::class,
            'role' => RoleMiddleware::class,
            'family' => \App\Http\Middleware\FamilyAccessMiddleware::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {

        // Keep API errors readable without exposing server files or stack traces.
        $exceptions->respond(function ($response, $exception, Request $request) {
            if ($request->is('api/*') && $response instanceof \Symfony\Component\HttpFoundation\JsonResponse) {
                $data = json_decode($response->getContent(), true);
                if (is_array($data)) {
                    unset($data['exception'], $data['file'], $data['line'], $data['trace']);
                    if ($response->getStatusCode() >= 500) {
                        $data = ['message' => 'An unexpected server error occurred.'];
                    }
                    $response->setData($data);
                }
            }
            return $response;
        });

        $exceptions->shouldRenderJsonWhen(
            function (Request $request, \Throwable $e) {
                return $request->is('api/*')
                    || $request->expectsJson();
            }
        );

    })->create();
