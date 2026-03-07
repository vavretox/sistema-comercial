<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'permiso' => \App\Http\Middleware\VerificarPermiso::class,
            'bitacora' => \App\Http\Middleware\RegistrarBitacora::class,
            'caja.abierta' => \App\Http\Middleware\CajaAbierta::class,
            'menu.access' => \App\Http\Middleware\EnsureMenuAccess::class,
            'password.change.required' => \App\Http\Middleware\EnsurePasswordChange::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $exception, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'La sesion expiro. Vuelve a intentarlo.',
                ], 419);
            }

            return redirect()
                ->route('login')
                ->with('warning', 'La sesion expiro. Recarga la pagina e intenta ingresar nuevamente.');
        });
    })->create();
