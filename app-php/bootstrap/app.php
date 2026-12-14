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

            $target = $request->is('admin/invoices/*')
                ? route('admin.invoices.import')
                : url()->previous();

            return redirect($target)->with('error', $message);
        });
    })->create();
