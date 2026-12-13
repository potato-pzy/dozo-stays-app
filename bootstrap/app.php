<?php

use App\Exceptions\MailDeliveryException;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsurePropertyRentalMode;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SetApplicationLocale;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $trustedProxies = trim((string) ($_ENV['TRUSTED_PROXIES'] ?? $_SERVER['TRUSTED_PROXIES'] ?? ''));

        $middleware->append(AddSecurityHeaders::class);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);
        $middleware->trustProxies(
            at: $trustedProxies === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))),
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO,
        );

        $middleware->web(append: [
            HandleAppearance::class,
            SetApplicationLocale::class,
            HandleInertiaRequests::class,
            // Capped: the full list (fonts included) makes a ~20 KB header
            // that some proxies and HTTP clients reject.
            AddLinkHeadersForPreloadedAssets::using(20),
            EnsureUserIsActive::class,
        ]);

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'property-rental-mode' => EnsurePropertyRentalMode::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (MailDeliveryException|TransportExceptionInterface $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('Email could not be sent. Check your mail settings and try again.'),
                ], 503);
            }

            Inertia::flash('toast', [
                'type' => 'error',
                'message' => __('Email could not be sent. Check your mail settings and try again.'),
            ]);

            return redirect()->back();
        });

        // invalid_text_representation: a non-numeric id in a URL such as
        // /tenants/applications/abc reached a bigint column. Not found, rather
        // than a server error.
        $exceptions->map(fn (QueryException $e) => $e->getCode() === '22P02'
            ? new NotFoundHttpException(previous: $e)
            : $e);

        $exceptions->render(function (QueryException $e) {
            if ($e->getCode() === '23503') {
                if (request()->isMethod('delete')) {
                    Inertia::flash('toast', ['type' => 'error', 'message' => __('This record cannot be deleted because other records depend on it.')]);
                }

                return redirect()->back();
            }
        });
    })->create();
