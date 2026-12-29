<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\AdminNetwork;
use App\Http\Middleware\EnsureDevice;
use App\Http\Middleware\EnsurePerm;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Payment providers call back without a browser session; each URL carries its own secret token.
        $middleware->validateCsrfTokens(except: ['api/webhooks/*']);
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/login');
        $middleware->alias(['perm' => EnsurePerm::class, 'adminnet' => AdminNetwork::class]);
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [EnsureDevice::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());

        // Everything under /api answers { ok:false, error, code }: the till never shows a stack trace.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') && ! $request->is('pair*') && ! $request->is('clock') && ! $request->is('feedback/*')) {
                return null;
            }
            if ($e instanceof ApiException) {
                return response()->json($e->body(), $e->status);
            }
            if ($e instanceof AuthenticationException) {
                return response()->json(['ok' => false, 'error' => 'Please sign in.', 'code' => 'UNAUTHENTICATED'], 401);
            }
            if ($e instanceof ValidationException) {
                return response()->json(['ok' => false, 'error' => $e->validator->errors()->first(), 'code' => 'VALIDATION', 'fields' => $e->errors()], 422);
            }
            if ($e instanceof ModelNotFoundException) {
                return response()->json(['ok' => false, 'error' => 'Not found.', 'code' => 'NOT_FOUND'], 404);
            }
            if ($e instanceof HttpExceptionInterface) {
                return response()->json(['ok' => false, 'error' => $e->getMessage() ?: 'Request failed.', 'code' => 'HTTP_'.$e->getStatusCode()], $e->getStatusCode());
            }
            report($e);

            return response()->json(['ok' => false, 'error' => config('app.debug') ? $e->getMessage() : 'Something went wrong on our side.', 'code' => 'SERVER_ERROR'], 500);
        });
    })->create();
