<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

$builder = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);

        $middleware->append(SecurityHeaders::class);

        // Behind a reverse proxy / load balancer (VPS, Docker, PaaS) set TRUSTED_PROXIES=* so HTTPS and client IPs are detected.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // One consistent JSON error envelope for the API, never leaking class names, SQL or stack traces:
        //   { "success": false, "message": "...", "errors": { field: [..] } }   (errors only for 422)
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! ($request->is('api/*') || $request->expectsJson())) {
                return null; // web requests use Laravel's normal error pages
            }

            if ($e instanceof ValidationException) {
                return response()->json([
                    'success' => false,
                    'message' => 'The given data was invalid.',
                    'errors' => $e->errors(),
                ], 422);
            }

            if ($e instanceof AuthenticationException) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated. Access token is missing or invalid.',
                ], 401);
            }

            if ($e instanceof AuthorizationException) {
                return response()->json(['success' => false, 'message' => 'You are not allowed to perform this action.'], 403);
            }

            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;

            $message = match (true) {
                $status === 404 => 'Resource not found.',
                $status === 403 => 'You are not allowed to perform this action.',
                $status === 405 => 'HTTP method not allowed for this endpoint.',
                $status === 429 => 'Too many requests. Please slow down.',
                $status >= 500 => 'Internal server error.',
                default => $e->getMessage() ?: 'Request could not be processed.',
            };

            $response = response()->json(['success' => false, 'message' => $message], $status);

            // Keep Retry-After etc. for throttling responses
            if ($e instanceof HttpExceptionInterface) {
                foreach ($e->getHeaders() as $name => $value) {
                    $response->headers->set($name, $value);
                }
            }

            return $response;
        });
    });

$app = $builder->create();

if (isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || env('VERCEL')) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
