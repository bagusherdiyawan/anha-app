<?php

use App\Exceptions\ApiException;
use App\Http\Middleware\EnsureAdminSession;
use GuzzleHttp\Exception\TransferException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin.session' => EnsureAdminSession::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $renderConnectionError = function (\Throwable $e, Request $request, int $status = 503, ?string $message = null) {
            $errorMessage = $message ?: 'Koneksi ke server sedang terganggu. Silakan coba lagi beberapa saat.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                ], $status);
            }

            if (! $request->isMethod('GET')) {
                return back()->withInput()->with('error', $errorMessage);
            }

            return response()->view('errors.503', [
                'message' => $errorMessage,
            ], $status);
        };

        $exceptions->render(function (ConnectionException $e, Request $request) use ($renderConnectionError) {
            return $renderConnectionError($e, $request, 503);
        });

        $exceptions->render(function (TransferException $e, Request $request) use ($renderConnectionError) {
            return $renderConnectionError($e, $request, 503);
        });

        $exceptions->render(function (ApiException $e, Request $request) use ($renderConnectionError) {
            $status = $e->status >= 400 && $e->status < 600 ? $e->status : 503;

            return $renderConnectionError($e, $request, $status, $e->getMessage());
        });
    })->create();
