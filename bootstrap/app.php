<?php

use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\AuditChanges;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Stripe signs its webhook calls instead of sending a CSRF token.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);

        $middleware->prepend(App\Http\Middleware\ScalarQueryString::class);
        $middleware->append(SecurityHeaders::class);

        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'admin.idle' => AdminIdleTimeout::class,
            'audit' => AuditChanges::class,
        ]);

        // Signed-in users who open /login or /register go to their own area.
        $middleware->redirectUsersTo(fn (Request $request) => $request->user()->homeUrl());
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Never put card details back into the session when a form fails validation.
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'card_number', 'card_cvc', 'card_expiry']);

        // Record refused requests (403) in the security log, then render as usual.
        $exceptions->render(function (Illuminate\Auth\Access\AuthorizationException $e) {
            App\Support\SecurityLog::record('access_denied', 'failure', ['reason' => $e->getMessage()]);
        });
        $exceptions->render(function (Symfony\Component\HttpKernel\Exception\HttpException $e) {
            if ($e->getStatusCode() === 403) {
                App\Support\SecurityLog::record('access_denied', 'failure');
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

// The school server keeps its settings in .env.server (its .env path gets blanked after
// uploads). Everywhere else, with no .env.server, Laravel reads .env as usual.
if (is_file($app->basePath('.env.server'))) {
    $app->loadEnvironmentFrom('.env.server');
}

return $app;
