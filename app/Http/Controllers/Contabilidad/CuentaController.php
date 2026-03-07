<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use App\Models\Contabilidad\PlanCuenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CuentaController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->string('q'));
        $tipo = trim((string) $request->string('tipo'));
        $activo = $request->input('activo');

        $query = PlanCuenta::query()
            ->withCount('detalles')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($inner) use ($q) {
                    $inner->where('codigo', 'like', '%' . $q . '%')
                        ->orWhere('nombre', 'like', '%' . $q . '%');
                });
            })
            ->when($tipo !== '', fn ($query) => $query->where('tipo', $tipo))
            ->when($activo !== null && $activo !== '', fn ($query) => $query->where('activo', (int) $activo === 1));

        $cuentas = (clone $query)
            ->orderBy('codigo')
            ->paginate(20)
            ->withQueryString();

        $resumen = [
            'total' => (clone $query)->count(),
            'grupos' => (clone $query)->where('tipo', 'grupo')->count(),
            'movimiento' => (clone $query)->where('tipo', 'cuenta')->count(),
            'activas' => (clone $query)->where('activo', true)->count(),
        ];

        return view('contabilidad.plan-cuentas.index', [
            'cuentas' => $cuentas,
            'resumen' => $resumen,
            'q' => $q,
            'tipo' => $tipo,
            'activo' => $activo,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()
            ->route('contabilidad.plan-cuentas.index')
            ->with('warning', 'La creacion de cuentas aun no esta habilitada desde interfaz.');
    }

    public function store(): RedirectResponse
    {
        return redirect()
            ->route('contabilidad.plan-cuentas.index')
            ->with('warning', 'La creacion de cuentas aun no esta habilitada desde interfaz.');
    }

    public function show($id = null): RedirectResponse
    {
        return redirect()->route('contabilidad.plan-cuentas.index');
    }

    public function edit($id = null): RedirectResponse
    {
        return redirect()->route('contabilidad.plan-cuentas.index');
    }

    public function update($id = null): RedirectResponse
    {
        return redirect()->route('contabilidad.plan-cuentas.index');
    }

    public function destroy($id = null): RedirectResponse
    {
        return redirect()->route('contabilidad.plan-cuentas.index');
    }
}
