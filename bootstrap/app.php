<?php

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
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, Request $request) {
            if ($request->query('_diag') === '1') {
                return response(
                    $e::class.': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine()
                    ."\npdo_pgsql=".(extension_loaded('pdo_pgsql') ? '1' : '0')
                    .' gd='.(extension_loaded('gd') ? '1' : '0')
                    .' storage_writable='.(is_writable(__DIR__.'/../storage') ? '1' : '0'),
                    500,
                    ['Content-Type' => 'text/plain']
                );
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();

if (! is_writable(__DIR__.'/../storage')) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
