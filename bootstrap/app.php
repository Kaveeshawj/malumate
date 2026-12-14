<?php

use App\Http\Middleware\AddRequestIdToLogs;
use App\Modules\Auth\Middleware\EnsureOwner;
use App\Modules\Auth\Middleware\EnsureWorker;
use App\Support\Logging\BusinessLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(AddRequestIdToLogs::class);
        $middleware->alias([
            'owner' => EnsureOwner::class,
            'worker' => EnsureWorker::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $exception, Request $request) {
            return null;
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            return redirect()->route('login');
        });

        $exceptions->render(function (AuthorizationException|NotFoundHttpException|TooManyRequestsHttpException|TokenMismatchException|HttpException $exception, Request $request) {
            $status = $exception instanceof TokenMismatchException ? 419
                : ($exception instanceof TooManyRequestsHttpException ? 429
                    : ($exception instanceof AuthorizationException ? 403
                        : ($exception instanceof NotFoundHttpException ? 404
                            : ($exception instanceof HttpException ? $exception->getStatusCode() : 500))));

            if ($status === 403) {
                BusinessLog::warning('auth.authorization_denied', 'Authorization denied', [
                    'route' => $request->path(),
                    'target_id' => $request->route()?->parameter('id') ?? $request->route()?->parameter('worker') ?? $request->route()?->parameter('trip') ?? $request->route()?->parameter('boat'),
                    'reason' => 'forbidden',
                ]);
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => __('errors.code_'.$status)], $status);
            }

            return response()->view('errors.'.$status, [], $status);
        });

        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->expectsJson()) {
                $ref = 'ERR-'.strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 5));
                BusinessLog::error('app.unexpected_error', 'Unexpected application error', ['ref' => $ref], $exception);

                if (env('LOG_FULL_TRACE', false) && app()->environment('local')) {
                    file_put_contents(storage_path('logs/malumate-trace.log'), $exception->getTraceAsString().PHP_EOL.PHP_EOL, FILE_APPEND);
                }

                return response()->json(['message' => __('errors.unexpected'), 'ref' => $ref], 500);
            }

            $ref = 'ERR-'.strtoupper(substr(str_shuffle('ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 5));
            BusinessLog::error('app.unexpected_error', 'Unexpected application error', ['ref' => $ref], $exception);

            if (env('LOG_FULL_TRACE', false) && app()->environment('local')) {
                file_put_contents(storage_path('logs/malumate-trace.log'), $exception->getTraceAsString().PHP_EOL.PHP_EOL, FILE_APPEND);
            }

            $response = response()->view('errors.500', ['ref' => $ref], 500);
            $response->headers->set('X-Error-Ref', $ref);

            return $response;
        });
    })->create();
