<?php

use App\Domain\Shared\Exceptions\InvalidStateTransitionException;
use App\Http\Middleware\EnsureChamberAccess;
use App\Http\Middleware\EnsureClientPortalUser;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Support\HomePath;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->statefulApi();
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);

        $middleware->alias([
            'chamber' => EnsureChamberAccess::class,
            'client.portal' => EnsureClientPortalUser::class,
            'platform.admin' => EnsurePlatformAdmin::class,
            'user.active' => EnsureUserIsActive::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => HomePath::for(Auth::user()));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (InvalidStateTransitionException $e, $request) {
            return $e->render($request);
        });
    })->create();
