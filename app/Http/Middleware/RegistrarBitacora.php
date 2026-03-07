<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RegistrarBitacora
{
    public function handle(Request $request, Closure $next)
    {
        return $next($request);
    }
}
