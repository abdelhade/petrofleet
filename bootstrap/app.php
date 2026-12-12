<?php

use App\Support\UserFacingError;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'scope.tenant' => \App\Http\Middleware\ScopeTenantCompany::class,
            'driver.auth' => \App\Http\Middleware\AuthenticateDriver::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $wantsJson = function (Request $request): bool {
            return $request->expectsJson() || $request->is('api/*') || $request->is('login');
        };

        $exceptions->shouldRenderJsonWhen(function (Request $request) use ($wantsJson) {
            return $wantsJson($request);
        });

        $exceptions->render(function (ValidationException $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            $first = collect($exception->errors())->flatten()->first();

            return response()->json([
                'success' => false,
                'message' => $first ?: 'البيانات المدخلة غير مكتملة أو غير صحيحة.',
                'errors' => $exception->errors(),
            ], $exception->status);
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'انتهت جلسة الدخول. سجّل الدخول مرة أخرى.',
            ], 401);
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'ليس لديك صلاحية تنفيذ هذه العملية.',
            ], 403);
        });

        $exceptions->render(function (ModelNotFoundException $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'العنصر المطلوب غير موجود أو تم حذفه.',
            ], 404);
        });

        $exceptions->render(function (TooManyRequestsHttpException $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => 'محاولات كثيرة. انتظر قليلاً ثم أعد المحاولة.',
            ], 429);
        });

        $exceptions->render(function (QueryException $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            report($exception);

            return response()->json([
                'success' => false,
                'message' => UserFacingError::fromQueryException($exception),
            ], 422);
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            $status = $exception->getStatusCode();
            $message = match ($status) {
                401 => 'انتهت جلسة الدخول. سجّل الدخول مرة أخرى.',
                403 => 'ليس لديك صلاحية تنفيذ هذه العملية.',
                404 => 'الصفحة أو العنصر المطلوب غير موجود.',
                419 => 'انتهت صلاحية الجلسة. حدّث الصفحة ثم أعد المحاولة.',
                429 => 'محاولات كثيرة. انتظر قليلاً ثم أعد المحاولة.',
                default => $status >= 500
                    ? 'حدث خطأ غير متوقع. حاول مرة أخرى.'
                    : 'تعذر إكمال الطلب. راجع البيانات ثم أعد المحاولة.',
            };

            return response()->json([
                'success' => false,
                'message' => $message,
            ], $status);
        });

        $exceptions->render(function (\Throwable $exception, Request $request) use ($wantsJson) {
            if (! $wantsJson($request)) {
                return null;
            }

            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ غير متوقع. حاول مرة أخرى.',
            ], 500);
        });
    })->create();
