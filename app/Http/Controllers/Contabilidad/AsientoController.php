<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use App\Models\Contabilidad\Asiento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AsientoController extends Controller
{
    public function index(Request $request)
    {
        return $this->renderListado($request, false);
    }

    public function create(): RedirectResponse
    {
        return redirect()
            ->route('contabilidad.asientos.index')
            ->with('warning', 'Los asientos se generan automaticamente desde compras y ventas.');
    }

    public function store(): RedirectResponse
    {
        return redirect()
            ->route('contabilidad.asientos.index')
            ->with('warning', 'Los asientos se generan automaticamente desde compras y ventas.');
    }

    public function show(Asiento $asiento)
    {
        $asiento->load(['creador', 'detalles.cuenta']);

        return view('contabilidad.asientos.show', [
            'asiento' => $asiento,
            'totalDebe' => (float) $asiento->detalles->sum('debe'),
            'totalHaber' => (float) $asiento->detalles->sum('haber'),
        ]);
    }

    public function edit($id = null): RedirectResponse
    {
        return redirect()->route('contabilidad.asientos.index');
    }

    public function update($id = null): RedirectResponse
    {
        return redirect()->route('contabilidad.asientos.index');
    }

    public function destroy($id = null): RedirectResponse
    {
        return redirect()->route('contabilidad.asientos.index');
    }

    public function libroDiario(Request $request)
    {
        return $this->renderListado($request, true);
    }

    private function renderListado(Request $request, bool $esLibroDiario)
    {
        $filtros = [
            'q' => trim((string) $request->string('q')),
            'tipo' => trim((string) $request->string('tipo')),
            'estado' => trim((string) $request->string('estado')),
            'fecha_desde' => trim((string) $request->string('fecha_desde')),
            'fecha_hasta' => trim((string) $request->string('fecha_hasta')),
        ];

        $query = Asiento::query()
            ->with(['creador'])
            ->withSum('detalles as total_debe', 'debe')
            ->withSum('detalles as total_haber', 'haber')
            ->when($filtros['q'] !== '', function ($query) use ($filtros) {
                $query->where(function ($inner) use ($filtros) {
                    $inner->where('numero', 'like', '%' . $filtros['q'] . '%')
                        ->orWhere('descripcion', 'like', '%' . $filtros['q'] . '%')
                        ->orWhere('referencia_tipo', 'like', '%' . $filtros['q'] . '%');
                });
            })
            ->when($filtros['tipo'] !== '', fn ($query) => $query->where('tipo', $filtros['tipo']))
            ->when($filtros['estado'] !== '', fn ($query) => $query->where('estado', $filtros['estado']))
            ->when($filtros['fecha_desde'] !== '', fn ($query) => $query->whereDate('fecha', '>=', $filtros['fecha_desde']))
            ->when($filtros['fecha_hasta'] !== '', fn ($query) => $query->whereDate('fecha', '<=', $filtros['fecha_hasta']));

        $asientos = (clone $query)
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $resumen = (clone $query)
            ->leftJoin('detalle_asientos', 'detalle_asientos.asiento_id', '=', 'asientos.id')
            ->selectRaw('COUNT(DISTINCT asientos.id) as total_asientos')
            ->selectRaw('COALESCE(SUM(detalle_asientos.debe), 0) as total_debe')
            ->selectRaw('COALESCE(SUM(detalle_asientos.haber), 0) as total_haber')
            ->first();

        return view('contabilidad.asientos.index', [
            'asientos' => $asientos,
            'resumen' => [
                'total_asientos' => (int) ($resumen->total_asientos ?? 0),
                'total_debe' => (float) ($resumen->total_debe ?? 0),
                'total_haber' => (float) ($resumen->total_haber ?? 0),
            ],
            'filtros' => $filtros,
            'esLibroDiario' => $esLibroDiario,
        ]);
    }
}
