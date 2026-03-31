<?php

namespace App\Http\Controllers\Compras;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compras\StoreSolicitudCompraRequest;
use App\Models\Compras\DetalleSolicitudCompra;
use App\Models\Compras\SolicitudCompra;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Producto;
use App\Models\Inventario\StockAlmacen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SolicitudCompraController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $estado = $request->query('estado');

        $baseQuery = SolicitudCompra::query()
            ->when($q !== '', fn ($query) => $query->where('numero', 'like', "%{$q}%"))
            ->when(in_array($estado, ['pendiente', 'aprobado', 'rechazado'], true), fn ($query) => $query->where('estado', $estado))
            ->with(['almacen', 'creador']);

        $solicitudes = (clone $baseQuery)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $resumen = [
            'total' => (clone $baseQuery)->count(),
            'pendientes' => (clone $baseQuery)->where('estado', 'pendiente')->count(),
            'aprobadas' => (clone $baseQuery)->where('estado', 'aprobado')->count(),
            'rechazadas' => (clone $baseQuery)->where('estado', 'rechazado')->count(),
        ];

        return view('compras.solicitudes.index', compact('solicitudes', 'q', 'estado', 'resumen'));
    }

    public function create(Request $request): View
    {
        $almacenId = $request->query('almacen_id');
        $almacenes = Almacen::where('activo', true)->orderBy('nombre')->get();

        $productosBajoStock = $this->productosBajoStock($almacenId ? (int) $almacenId : null);

        return view('compras.solicitudes.create', [
            'almacenes' => $almacenes,
            'almacenId' => $almacenId,
            'productosBajoStock' => $productosBajoStock,
            'productos' => Producto::where('estado', 'activo')->orderBy('nombre')->get(),
        ]);
    }

    public function store(StoreSolicitudCompraRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $solicitud = DB::transaction(function () use ($data) {
            $solicitud = SolicitudCompra::create([
                'numero' => $this->generarNumero(),
                'almacen_id' => $data['almacen_id'] ?? null,
                'estado' => 'pendiente',
                'observacion' => $data['observacion'] ?? null,
                'created_by' => $this->actorId(),
            ]);

            foreach ($data['items'] as $item) {
                DetalleSolicitudCompra::create([
                    'solicitud_compra_id' => $solicitud->id,
                    'producto_id' => $item['producto_id'],
                    'cantidad_sugerida' => (float) $item['cantidad_sugerida'],
                    'stock_actual' => (float) ($item['stock_actual'] ?? 0),
                    'stock_minimo' => (float) ($item['stock_minimo'] ?? 0),
                    'observacion' => $item['observacion'] ?? null,
                ]);
            }

            return $solicitud;
        });

        return redirect()->route('compras.solicitudes.show', $solicitud)->with('success', 'Solicitud de compra registrada.');
    }

    public function show(SolicitudCompra $solicitude): View
    {
        $solicitude->load(['almacen', 'creador', 'detalles.producto.unidadMedida']);
        return view('compras.solicitudes.show', ['solicitud' => $solicitude]);
    }

    public function edit(SolicitudCompra $solicitude): RedirectResponse
    {
        return redirect()->route('compras.solicitudes.show', $solicitude)->with('warning', 'Edicion de solicitudes pendiente. Use aprobar/rechazar.');
    }

    public function update(Request $request, SolicitudCompra $solicitude): RedirectResponse
    {
        return redirect()->route('compras.solicitudes.show', $solicitude)->with('warning', 'Actualizacion de solicitudes pendiente.');
    }

    public function destroy(SolicitudCompra $solicitude): RedirectResponse
    {
        if ($solicitude->estado !== 'pendiente') {
            return back()->with('warning', 'Solo se puede eliminar solicitudes pendientes.');
        }

        $solicitude->delete();

        return redirect()->route('compras.solicitudes.index')->with('success', 'Solicitud eliminada.');
    }

    public function aprobar(SolicitudCompra $solicitude): RedirectResponse
    {
        if ($solicitude->estado !== 'pendiente') {
            return back()->with('warning', 'Solo se puede aprobar solicitudes pendientes.');
        }

        $solicitude->update([
            'estado' => 'aprobado',
            'aprobado_by' => $this->actorId(),
            'aprobado_at' => now(),
            'rechazado_by' => null,
            'rechazado_at' => null,
            'motivo_rechazo' => null,
        ]);

        return back()->with('success', 'Solicitud aprobada.');
    }

    public function rechazar(Request $request, SolicitudCompra $solicitude): RedirectResponse
    {
        if ($solicitude->estado !== 'pendiente') {
            return back()->with('warning', 'Solo se puede rechazar solicitudes pendientes.');
        }

        $solicitude->update([
            'estado' => 'rechazado',
            'rechazado_by' => $this->actorId(),
            'rechazado_at' => now(),
            'motivo_rechazo' => $request->input('motivo_rechazo'),
            'aprobado_by' => null,
            'aprobado_at' => null,
        ]);

        return back()->with('success', 'Solicitud rechazada.');
    }

    private function productosBajoStock(?int $almacenId = null)
    {
        $productos = Producto::with(['unidadMedida', 'stockAlmacenes' => function ($q) use ($almacenId) {
            if ($almacenId) {
                $q->where('almacen_id', $almacenId);
            }
        }])
            ->where('estado', 'activo')
            ->orderBy('nombre')
            ->get();

        return $productos
            ->map(function ($producto) {
                $stockActual = (float) $producto->stockAlmacenes->sum('stock_actual');
                $stockMinimo = (float) ($producto->stock_minimo ?? 0);
                $faltante = max(0, $stockMinimo - $stockActual);

                return [
                    'producto' => $producto,
                    'stock_actual' => $stockActual,
                    'stock_minimo' => $stockMinimo,
                    'cantidad_sugerida' => $faltante > 0 ? $faltante : 0,
                ];
            })
            ->filter(fn ($row) => $row['stock_actual'] <= $row['stock_minimo'])
            ->values();
    }

    private function generarNumero(): string
    {
        $next = ((int) SolicitudCompra::max('id')) + 1;
        return 'SC-' . str_pad((string) $next, 8, '0', STR_PAD_LEFT);
    }
}
