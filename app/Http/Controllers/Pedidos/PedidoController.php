<?php

namespace App\Http\Controllers\Pedidos;

use App\Http\Controllers\Controller;
use App\Models\Pedidos\Pedido;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PedidoController extends Controller
{
    public function index(Request $request)
    {
        $filtros = $this->pedidoFilters($request);
        $query = $this->buildPedidoQuery($filtros);

        $pedidos = (clone $query)
            ->with(['cliente', 'distribuidor'])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $resumen = [
            'total_pedidos' => (clone $query)->count(),
            'total_monto' => (float) ((clone $query)->sum('total') ?: 0),
            'pendientes' => (clone $query)->whereIn('estado', ['pendiente', 'asignado', 'en_ruta'])->count(),
            'cerrados' => (clone $query)->whereIn('estado', ['entregado', 'cobrado'])->count(),
        ];

        $porEstado = (clone $query)
            ->selectRaw('estado, COUNT(*) as cantidad, COALESCE(SUM(total), 0) as monto')
            ->groupBy('estado')
            ->orderBy('estado')
            ->get();

        $resumen['hoy'] = (clone $query)->whereDate('fecha', now()->toDateString())->count();
        $resumen['asignados'] = (clone $query)->whereIn('estado', ['asignado', 'en_ruta'])->count();

        return view('pedidos.index', [
            'pedidos' => $pedidos,
            'resumen' => $resumen,
            'porEstado' => $porEstado,
            'filtros' => $filtros,
        ]);
    }

    public function create()
    {
        return view('pedidos.create');
    }

    public function store(): RedirectResponse
    {
        return redirect()
            ->route('pedidos.pedidos.index')
            ->with('warning', 'La creacion operativa de pedidos aun no esta habilitada.');
    }

    public function show(Pedido $pedido)
    {
        $pedido->load(['cliente', 'distribuidor', 'detalles.producto']);

        return view('pedidos.show', [
            'pedido' => $pedido,
            'totalItems' => (float) $pedido->detalles->sum('cantidad'),
            'totalLineas' => (int) $pedido->detalles->count(),
        ]);
    }

    public function edit(Pedido $pedido): RedirectResponse
    {
        return redirect()
            ->route('pedidos.pedidos.show', $pedido)
            ->with('warning', 'La edicion de pedidos aun no esta habilitada.');
    }

    public function update(Pedido $pedido): RedirectResponse
    {
        return redirect()
            ->route('pedidos.pedidos.show', $pedido)
            ->with('warning', 'La edicion de pedidos aun no esta habilitada.');
    }

    public function destroy(Pedido $pedido): RedirectResponse
    {
        return redirect()
            ->route('pedidos.pedidos.show', $pedido)
            ->with('warning', 'La anulacion directa de pedidos aun no esta habilitada.');
    }

    public function cambiarEstado(Request $request, Pedido $pedido): RedirectResponse
    {
        $data = $request->validate([
            'estado' => 'required|in:pendiente,asignado,en_ruta,entregado,cobrado,anulado',
        ]);

        $pedido->update(['estado' => $data['estado']]);

        return redirect()
            ->back()
            ->with('success', 'Estado del pedido actualizado.');
    }

    public function ruta(Request $request, User $distribuidor)
    {
        $filtros = $this->pedidoFilters($request);
        $filtros['distribuidor_id'] = (int) $distribuidor->id;

        $query = $this->buildPedidoQuery($filtros);

        $pedidos = (clone $query)
            ->with(['cliente'])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $resumen = [
            'total_pedidos' => (clone $query)->count(),
            'total_monto' => (float) ((clone $query)->sum('total') ?: 0),
            'en_ruta' => (clone $query)->where('estado', 'en_ruta')->count(),
            'entregados' => (clone $query)->whereIn('estado', ['entregado', 'cobrado'])->count(),
            'pendientes' => (clone $query)->whereIn('estado', ['pendiente', 'asignado'])->count(),
        ];

        return view('pedidos.ruta', [
            'distribuidor' => $distribuidor,
            'pedidos' => $pedidos,
            'resumen' => $resumen,
            'filtros' => $filtros,
        ]);
    }

    private function pedidoFilters(Request $request): array
    {
        return [
            'q' => trim((string) $request->string('q')),
            'estado' => trim((string) $request->string('estado')),
            'fecha_desde' => trim((string) $request->string('fecha_desde')),
            'fecha_hasta' => trim((string) $request->string('fecha_hasta')),
            'distribuidor_id' => $request->filled('distribuidor_id') ? (int) $request->input('distribuidor_id') : null,
        ];
    }

    private function buildPedidoQuery(array $filtros)
    {
        return Pedido::query()
            ->when($filtros['q'] !== '', function ($query) use ($filtros) {
                $query->where(function ($inner) use ($filtros) {
                    $inner->where('numero', 'like', '%' . $filtros['q'] . '%')
                        ->orWhereHas('cliente', fn ($cliente) => $cliente->where('nombre', 'like', '%' . $filtros['q'] . '%'))
                        ->orWhereHas('distribuidor', fn ($usuario) => $usuario->where('name', 'like', '%' . $filtros['q'] . '%'));
                });
            })
            ->when($filtros['estado'] !== '', fn ($query) => $query->where('estado', $filtros['estado']))
            ->when($filtros['fecha_desde'] !== '', fn ($query) => $query->whereDate('fecha', '>=', $filtros['fecha_desde']))
            ->when($filtros['fecha_hasta'] !== '', fn ($query) => $query->whereDate('fecha', '<=', $filtros['fecha_hasta']))
            ->when($filtros['distribuidor_id'], fn ($query, $distribuidorId) => $query->where('distribuidor_id', $distribuidorId));
    }
}
