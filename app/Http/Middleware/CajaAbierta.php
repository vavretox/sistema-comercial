<?php

namespace App\Http\Middleware;

use App\Services\CajaService;
use Closure;
use Illuminate\Http\Request;

class CajaAbierta
{
    public function __construct(
        private readonly CajaService $cajaService,
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $caja = $this->cajaService->cajaActivaParaUsuario((int) ($request->user()?->id ?? 0));
        if (! $caja) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Debes abrir una caja antes de usar este modulo.',
                ], 409);
            }

            return redirect()
                ->route('caja.apertura')
                ->with('warning', 'Debes abrir una caja antes de usar este modulo.');
        }

        return $next($request);
    }
}
