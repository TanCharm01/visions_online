<?php

/*
 * CS442 Task 1.4 - AI Declaration
 * File: bootstrap/app.php
 * AI Contribution: 60% AI-Assisted | 40% Independent Work
 * Note: this file started as Laravel/Breeze scaffolding. The split above covers only the
 *   custom changes; the untouched scaffolding is 0% AI / 100% Laravel Framework.
 *
 * AI-Assisted Sections:
 *   - What: AI generated the middleware registration, exception logging and .env.server
 *     loading added to the default bootstrap file.
 *   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
 *     own designs, prototype and written prompts, so that I could spend my time on the
 *     business rules, design and testing.
 *   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
 *     and repeat payments, weak password rules, unguarded uploads, and settings that only
 *     worked on localhost, not on the school server). I found these by auditing and stress-
 *     testing the site, and they were fixed in the security-hardening and stress-test commits.
 *
 * Independent Contribution:
 *   - What: I specified and drove the security middleware order, what is never flashed to the
 *     session, and the school-server settings file. I also reviewed, tested and debugged this
 *     file by hand before each commit.
 *   - Why: these decisions affect real customers' money, accounts and data, so they had to
 *     come from me (client alignment, security hardening and production reliability), not from
 *     a generated default.
 */

use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\AuditChanges;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\ReadableText;
use App\Http\Middleware\ScalarQueryString;
use App\Http\Middleware\SecurityHeaders;
use App\Support\SecurityLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Stripe signs its webhook calls instead of sending a CSRF token.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);

        $middleware->prepend(ScalarQueryString::class);
        $middleware->append(ReadableText::class);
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
        $exceptions->render(function (AuthorizationException $e) {
            SecurityLog::record('access_denied', 'failure', ['reason' => $e->getMessage()]);
        });
        $exceptions->render(function (HttpException $e) {
            if ($e->getStatusCode() === 403) {
                SecurityLog::record('access_denied', 'failure');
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
