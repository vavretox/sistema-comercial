<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerificarPermiso
{
    public function handle(Request $request, Closure $next, string $permiso)
    {
        if (! $request->user() || ! $request->user()->can($permiso)) {
            abort(403, 'No autorizado');
        }

        return $next($request);
    }
}
