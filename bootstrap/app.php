<?php

use App\Exceptions\RuleViolationException;
use App\Exceptions\StaleIssueException;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'admin' => EnsureAdmin::class,
        ]);
        $middleware->web(append: [
            EnsureUserIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (StaleIssueException $e, $request) {
            return back()->withInput()->withErrors(['version' => $e->getMessage()]);
        });
        $exceptions->render(function (RuleViolationException $e, $request) {
            return back()->withInput()->withErrors(['rule' => $e->getMessage()]);
        });
    })->create();
