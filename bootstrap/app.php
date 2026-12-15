<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role'    => \App\Http\Middleware\EnsureRole::class,
            'api.key' => \App\Http\Middleware\VerifyApiKey::class,
        ]);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->appendToGroup('web', [\App\Http\Middleware\CleanQueryString::class, \App\Http\Middleware\SignOutInactive::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The REST services always answer in the IFA format, even for a wrong URL or a server fault,
        // and never show database details to the caller (the error is still written to the log).
        $exceptions->render(function (Throwable $e, Illuminate\Http\Request $request) {
            if (! $request->is('api/*') || $e instanceof Illuminate\Validation\ValidationException) {
                return null;
            }
            $http = $e instanceof Symfony\Component\HttpKernel\Exception\HttpExceptionInterface ? $e->getStatusCode() : 500;

            return App\Support\ApiResponse::error($http === 404 ? 'No such service' : ($http === 500 ? 'The service hit an error. It has been logged.' : $e->getMessage()), $http, $request);
        });
    })->create();
