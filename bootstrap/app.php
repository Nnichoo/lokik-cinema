<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        // A share tunnel (Expose) runs on this computer and tells us the visitor used HTTPS. Only local proxies are believed.
        $middleware->trustProxies(at: ['127.0.0.1', '::1'], headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        // Changing a password signs the account out everywhere else.
        $middleware->authenticateSessions();
        $middleware->alias(['petugas' => \App\Http\Middleware\EnsureStaff::class, 'admin' => \App\Http\Middleware\EnsureAdmin::class, 'pelanggan' => \App\Http\Middleware\EnsureCustomer::class, 'json' => \App\Http\Middleware\JsonAnswer::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // The Java app always gets JSON, also when it forgets the Accept header.
        $exceptions->shouldRenderJsonWhen(fn(Request $r) => $r->is('api/*') || $r->expectsJson());
    })
    ->create();
