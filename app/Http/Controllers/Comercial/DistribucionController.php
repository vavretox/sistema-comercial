<?php

namespace App\Http\Controllers\Comercial;

use App\Http\Controllers\Controller;
use App\Models\DistribucionConfirmacion;
use App\Models\User;
use App\Models\Ventas\RutaVenta;
use App\Models\Ventas\Venta;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DistribucionController extends Controller
{
    public function index(Request $request): View
    {
        [$fecha, $vendedorId, $rutaId, $q] = $this->resolveFiltros($request);

        $baseQuery = $this->buildVentasQuery($fecha, $vendedorId, $rutaId, $q);

        $ventas = (clone $baseQuery)
            ->orderBy('fecha')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        $ventasColeccion = (clone $baseQuery)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $resumenProductos = $ventasColeccion
            ->flatMap(fn ($venta) => $venta->detalles->map(function ($detalle) {
                return [
                    'producto_id' => (int) $detalle->producto_id,
                    'producto' => (string) ($detalle->producto?->nombre ?? 'Producto'),
                    'codigo' => (string) ($detalle->producto?->codigo ?? ''),
                    'cantidad' => (float) ($detalle->cantidad ?? 0),
                ];
            }))
            ->groupBy('producto_id')
            ->map(function ($items) {
                $first = $items->first();
                return (object) [
                    'producto' => $first['producto'],
                    'codigo' => $first['codigo'],
                    'cantidad' => (float) $items->sum('cantidad'),
                ];
            })
            ->sortBy('producto')
            ->values();

        $vendedores = User::query()
            ->whereIn('user_type', ['VENDEDOR', 'DISTRIBUIDOR'])
            ->orWhereIn('id', Venta::query()->select('vendedor_id')->whereNotNull('vendedor_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name', 'first_name', 'last_name']);

        $rutas = RutaVenta::query()
            ->with('vendedor:id,name,first_name,last_name')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'vendedor_id']);

        $resumen = [
            'ventas' => (int) $ventasColeccion->count(),
            'clientes' => (int) $ventasColeccion->pluck('cliente_id')->filter()->unique()->count(),
            'unidades' => (float) $ventasColeccion->flatMap->detalles->sum('cantidad'),
            'monto' => (float) $ventasColeccion->sum('total'),
        ];

        $confirmacionesHabilitadas = Schema::hasTable('distribucion_confirmaciones');
        $confirmacionActual = null;
        $confirmacionesRecientes = collect();
        if ($confirmacionesHabilitadas) {
            $confirmacionActual = DistribucionConfirmacion::query()
                ->with(['vendedor:id,name,first_name,last_name', 'ruta:id,nombre', 'confirmadoPor:id,name,first_name,last_name'])
                ->where('fecha', $fecha)
                ->where('vendedor_id', $vendedorId > 0 ? $vendedorId : null)
                ->where('ruta_id', $rutaId > 0 ? $rutaId : null)
                ->latest('id')
                ->first();

            $confirmacionesRecientes = DistribucionConfirmacion::query()
                ->with(['vendedor:id,name,first_name,last_name', 'ruta:id,nombre', 'confirmadoPor:id,name,first_name,last_name'])
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->limit(20)
                ->get();
        }

        return view('comercial.distribucion.index', compact(
            'ventas',
            'fecha',
            'vendedorId',
            'rutaId',
            'q',
            'vendedores',
            'rutas',
            'resumen',
            'resumenProductos',
            'confirmacionesHabilitadas',
            'confirmacionActual',
            'confirmacionesRecientes'
        ));
    }

    public function confirmar(Request $request): RedirectResponse
    {
        if (! Schema::hasTable('distribucion_confirmaciones')) {
            return back()->with('warning', 'Primero ejecuta la migracion de confirmaciones de distribucion.');
        }

        $data = $request->validate([
            'fecha' => ['required', 'date'],
            'vendedor_id' => ['nullable', 'integer', 'exists:users,id'],
            'ruta_id' => ['nullable', 'integer', 'exists:rutas_ventas,id'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $fecha = trim((string) $data['fecha']);
        $vendedorId = (int) ($data['vendedor_id'] ?? 0);
        $rutaId = (int) ($data['ruta_id'] ?? 0);

        $ventas = $this->buildVentasQuery($fecha, $vendedorId, $rutaId, '')
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        if ($ventas->isEmpty()) {
            return back()->with('warning', 'No hay ventas confirmadas para registrar una confirmacion de distribucion con ese corte.');
        }

        DistribucionConfirmacion::query()->updateOrCreate(
            [
                'fecha' => $fecha,
                'vendedor_id' => $vendedorId > 0 ? $vendedorId : null,
                'ruta_id' => $rutaId > 0 ? $rutaId : null,
            ],
            [
                'total_ventas' => (int) $ventas->count(),
                'total_clientes' => (int) $ventas->pluck('cliente_id')->filter()->unique()->count(),
                'total_unidades' => (float) $ventas->flatMap->detalles->sum('cantidad'),
                'total_monto' => (float) $ventas->sum('total'),
                'observacion' => trim((string) ($data['observacion'] ?? '')) ?: null,
                'confirmado_por' => $this->actorId(),
                'confirmado_at' => now(),
            ]
        );

        return redirect()
            ->route('comercial.distribucion.index', array_filter([
                'fecha' => $fecha,
                'vendedor_id' => $vendedorId ?: null,
                'ruta_id' => $rutaId ?: null,
            ]))
            ->with('success', 'Distribucion confirmada correctamente para el corte seleccionado.');
    }

    public function imprimirVendedor(Request $request): Response
    {
        [$fecha, $vendedorId, $rutaId, $q] = $this->resolveFiltros($request);

        abort_if($vendedorId <= 0, 404);

        $ventas = $this->buildVentasQuery($fecha, $vendedorId, $rutaId, $q)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        $vendedor = $ventas->first()?->vendedor;

        return response()->view('comercial.distribucion.imprimir_vendedor', [
            'ventas' => $ventas,
            'fecha' => $fecha,
            'vendedor' => $vendedor,
            'rutaId' => $rutaId,
            'q' => $q,
        ]);
    }

    public function imprimirGeneral(Request $request): Response
    {
        [$fecha, $vendedorId, $rutaId, $q] = $this->resolveFiltros($request);

        $ventas = $this->buildVentasQuery($fecha, $vendedorId, $rutaId, $q)
            ->orderBy('fecha')
            ->orderBy('vendedor_id')
            ->orderBy('id')
            ->get();

        $ventasPorVendedor = $ventas
            ->groupBy(fn ($venta) => (string) ($venta->vendedor?->display_name ?? $venta->vendedor?->name ?? 'Sin vendedor'));

        return response()->view('comercial.distribucion.imprimir_general', [
            'ventasPorVendedor' => $ventasPorVendedor,
            'fecha' => $fecha,
            'vendedorId' => $vendedorId,
            'rutaId' => $rutaId,
            'q' => $q,
        ]);
    }

    public function imprimirConsolidado(Request $request): Response
    {
        [$fecha, $vendedorId, $rutaId, $q] = $this->resolveFiltros($request);

        $ventas = $this->buildVentasQuery($fecha, $vendedorId, $rutaId, $q)
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        return response()->view('comercial.distribucion.imprimir_consolidado', [
            'ventas' => $ventas,
            'fecha' => $fecha,
            'vendedorId' => $vendedorId,
            'rutaId' => $rutaId,
            'q' => $q,
        ]);
    }

    public function imprimirVenta(Venta $venta): Response
    {
        $venta->load([
            'cliente:id,nombre,company_name,telefono,direccion,gps_referencia,ruta_venta_id',
            'cliente.rutaVenta:id,nombre,vendedor_id',
            'vendedor:id,name,first_name,last_name',
            'almacen:id,nombre',
            'detalles.producto:id,nombre,codigo,codigo_barras',
        ]);

        abort_if($venta->estado !== 'confirmada', 404);

        return response()->view('comercial.distribucion.imprimir_venta', [
            'venta' => $venta,
        ]);
    }

    public function configuracion(): View
    {
        return view('comercial.distribucion.configuracion');
    }

    private function resolveFiltros(Request $request): array
    {
        return [
            trim((string) $request->query('fecha', now()->toDateString())),
            (int) $request->query('vendedor_id', 0),
            (int) $request->query('ruta_id', 0),
            trim((string) $request->query('q', '')),
        ];
    }

    private function buildVentasQuery(string $fecha, int $vendedorId, int $rutaId, string $q)
    {
        return Venta::query()
            ->with([
                'cliente:id,nombre,company_name,telefono,direccion,gps_referencia,ruta_venta_id',
                'cliente.rutaVenta:id,nombre,vendedor_id',
                'vendedor:id,name,first_name,last_name',
                'almacen:id,nombre',
                'detalles.producto:id,nombre,codigo,codigo_barras',
            ])
            ->where('estado', 'confirmada')
            ->when($fecha !== '', fn ($query) => $query->whereDate('fecha', $fecha))
            ->when($vendedorId > 0, fn ($query) => $query->where('vendedor_id', $vendedorId))
            ->when($rutaId > 0, fn ($query) => $query->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $rutaId)))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('numero', 'like', "%{$q}%")
                        ->orWhereHas('cliente', function ($clienteQuery) use ($q) {
                            $clienteQuery->where('nombre', 'like', "%{$q}%")
                                ->orWhere('company_name', 'like', "%{$q}%")
                                ->orWhere('direccion', 'like', "%{$q}%");
                        });
                });
            });
    }
}


