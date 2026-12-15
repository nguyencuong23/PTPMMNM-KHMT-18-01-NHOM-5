<?php

use App\Http\Middleware\EnsureOwner;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['owner' => EnsureOwner::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontFlash(['token']);
        $exceptions->render(function (PostTooLargeException $exception, Request $request) {
            $message = 'Tệp tải lên vượt quá giới hạn dung lượng cho phép của máy chủ.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            if ($request->is('admin/invoices/*')) {
                return redirect()->route('admin.invoices.import', ['upload_error' => 'too_large']);
            }

            $previous = url()->previous();
            $parts = parse_url($previous);
            $scheme = strtolower((string) ($parts['scheme'] ?? ''));
            $host = strtolower((string) ($parts['host'] ?? ''));
            $port = $parts['port'] ?? null;

            $isSameOrigin = in_array($scheme, ['http', 'https'], true)
                && $host === strtolower($request->getHost())
                && ($port === null || (int) $port === $request->getPort());

            return redirect($isSameOrigin ? $previous : route('home'));
        });
    })->create();
