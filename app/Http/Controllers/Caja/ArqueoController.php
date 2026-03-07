<?php

namespace App\Http\Controllers\Caja;

use App\Http\Controllers\Controller;
use App\Models\Caja\Arqueo;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ArqueoController extends Controller
{
    public function show(Request $request, Arqueo $arqueo): View
    {
        $arqueo->load(['caja.usuario', 'creador']);
        $user = $request->user();
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        if (! $isAdmin && (int) ($arqueo->caja?->usuario_id ?? 0) !== (int) ($user?->id ?? 0)) {
            abort(403);
        }

        $caja = $arqueo->caja;

        $movimientos = $caja
            ? $caja->movimientos()
                ->with('creador')
                ->when($caja->abierta_at, fn ($query) => $query->where('created_at', '>=', $caja->abierta_at))
                ->when($caja->cerrada_at, fn ($query) => $query->where('created_at', '<=', $caja->cerrada_at))
                ->orderBy('created_at')
                ->orderBy('id')
                ->get()
            : collect();

        return view('caja.arqueo', compact('arqueo', 'caja', 'movimientos'));
    }
}


