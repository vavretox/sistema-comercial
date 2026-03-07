<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePasswordChange
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if (! ($user->force_password_change ?? false)) {
            return $next($request);
        }

        $routeName = (string) ($request->route()?->getName() ?? '');
        if (in_array($routeName, ['password.first-login.form', 'password.first-login.update', 'logout'], true)) {
            return $next($request);
        }

        return redirect()
            ->route('password.first-login.form')
            ->with('warning', 'Debes cambiar tu contrasena antes de continuar.');
    }
}
