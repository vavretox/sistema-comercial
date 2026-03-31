<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ventas\StoreDevolucionVentaRequest;
use App\Models\Caja\Caja;
use App\Models\Caja\MovimientoCaja;
use App\Models\Inventario\Producto;
use App\Models\Inventario\StockAlmacen;
use App\Models\Ventas\DevolucionVenta;
use App\Models\Ventas\DetalleDevolucionVenta;
use App\Models\Ventas\Venta;
use App\Services\AccountingService;
use App\Services\DevolucionVentaFinanceService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class DevolucionVentaController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly AccountingService $accountingService,
        private readonly DevolucionVentaFinanceService $financeService,
    ) {
    }

    public function index(Request $request): View
    {
        $this->ensurePermission('ventas.devoluciones.ver');

        $q = trim((string) $request->query('q', ''));
        $fechaDesde = trim((string) $request->query('fecha_desde', ''));
        $fechaHasta = trim((string) $request->query('fecha_hasta', ''));
        $tipo = trim((string) $request->query('tipo', ''));
        $estado = trim((string) $request->query('estado', 'activa'));

        if ($fechaDesde !== '' && $fechaHasta !== '' && $fechaDesde > $fechaHasta) {
            [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
        }

        $baseQuery = DevolucionVenta::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('numero', 'like', "%{$q}%")
                        ->orWhereHas('venta', function ($ventaQuery) use ($q) {
                            $ventaQuery->where('numero', 'like', "%{$q}%")
                                ->orWhereHas('cliente', fn ($q2) => $q2->where('nombre', 'like', "%{$q}%"));
                        });
                });
            })
            ->when($fechaDesde !== '' && $fechaHasta !== '', fn ($query) => $query->whereBetween('fecha', [$fechaDesde, $fechaHasta]))
            ->when(in_array($tipo, ['devolucion', 'cambio'], true), fn ($query) => $query->where('tipo', $tipo))
            ->when(in_array($estado, ['activa', 'anulada'], true), fn ($query) => $query->where('estado', $estado));

        $devoluciones = (clone $baseQuery)
            ->with(['venta.cliente', 'almacen'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $resumen = [
            'total' => (int) (clone $baseQuery)->count(),
            'devolucion_cantidad' => (int) (clone $baseQuery)->where('tipo', 'devolucion')->count(),
            'cambio_cantidad' => (int) (clone $baseQuery)->where('tipo', 'cambio')->count(),
            'activa_cantidad' => (int) (clone $baseQuery)->where('estado', 'activa')->count(),
            'anulada_cantidad' => (int) (clone $baseQuery)->where('estado', 'anulada')->count(),
            'saldo_total' => (float) (clone $baseQuery)->where('estado', '!=', 'anulada')->sum('saldo'),
        ];

        return view('ventas.devoluciones.index', compact('devoluciones', 'q', 'fechaDesde', 'fechaHasta', 'tipo', 'estado', 'resumen'));
    }

    public function create(Request $request): View
    {
        $this->ensurePermission('ventas.devoluciones.crear');

        $ventaId = (int) $request->query('venta_id', 0);
        $ventas = Venta::query()
            ->where('estado', 'confirmada')
            ->with(['cliente', 'almacen', 'detalles.producto'])
            ->orderByDesc('id')
            ->limit(200)
            ->get();

        $productosCambio = Producto::query()
            ->where('estado', 'activo')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'precio_venta_minorista']);

        $ventasData = $ventas->map(function (Venta $venta) {
            $resumenVenta = $this->buildResumenVenta($venta);
            return [
                'id' => (int) $venta->id,
                'numero' => (string) $venta->numero,
                'cliente' => (string) ($venta->cliente?->nombre ?? ''),
                'almacen_id' => (int) $venta->almacen_id,
                'almacen' => (string) ($venta->almacen?->nombre ?? ''),
                'fecha' => optional($venta->fecha)->toDateString(),
                'lineas' => $resumenVenta['lineas'],
            ];
        })->values();

        $ventaSeleccionada = $ventaId > 0 ? $ventas->firstWhere('id', $ventaId) : $ventas->first();
        $ventaSeleccionadaId = (int) ($ventaSeleccionada?->id ?? 0);

        $oldDevueltos = collect((array) old('devueltos', []))
            ->mapWithKeys(fn ($item) => [(int) data_get($item, 'producto_id') => (float) data_get($item, 'cantidad', 0)])
            ->all();

        return view('ventas.devoluciones.create', [
            'ventas' => $ventas,
            'ventasData' => $ventasData,
            'ventaSeleccionadaId' => $ventaSeleccionadaId,
            'productosCambio' => $productosCambio,
            'oldDevueltos' => $oldDevueltos,
            'oldCambios' => old('cambios', [['producto_id' => null, 'cantidad' => null]]),
            'oldTipo' => old('tipo', 'devolucion'),
            'oldFecha' => old('fecha', now()->toDateString()),
            'oldMotivo' => old('motivo', ''),
        ]);
    }

    public function store(StoreDevolucionVentaRequest $request): RedirectResponse
    {
        $this->ensurePermission('ventas.devoluciones.crear');

        $data = $request->validated();

        $venta = Venta::query()
            ->whereKey((int) $data['venta_id'])
            ->where('estado', 'confirmada')
            ->with(['detalles.producto', 'almacen'])
            ->first();

        if (! $venta) {
            return back()->with('warning', 'La venta seleccionada no existe o no esta confirmada.')->withInput();
        }

        try {
            $devolucion = DB::transaction(function () use ($venta, $data) {
                $venta = Venta::query()
                    ->whereKey((int) $venta->id)
                    ->where('estado', 'confirmada')
                    ->with(['detalles.producto', 'almacen'])
                    ->lockForUpdate()
                    ->first();
                if (! $venta) {
                    throw new \RuntimeException('La venta ya no esta disponible para devolucion/cambio.');
                }

                $resumenVenta = $this->buildResumenVenta($venta);
                $lineasVenta = collect($resumenVenta['lineas'])->keyBy('producto_id');

                $devueltos = collect((array) ($data['devueltos'] ?? []))
                    ->filter(fn ($item) => (float) data_get($item, 'cantidad', 0) > 0)
                    ->values();

                $cambios = collect((array) ($data['cambios'] ?? []))
                    ->filter(fn ($item) => filled(data_get($item, 'producto_id')) && (float) data_get($item, 'cantidad', 0) > 0)
                    ->values();

                foreach ($devueltos as $linea) {
                    $productoId = (int) data_get($linea, 'producto_id');
                    $cantidad = (float) data_get($linea, 'cantidad', 0);
                    $lineaVenta = $lineasVenta->get($productoId);
                    if (! $lineaVenta) {
                        throw new \RuntimeException("El producto #{$productoId} no pertenece a la venta.");
                    }
                    if ($cantidad > ((float) $lineaVenta['cantidad_disponible'] + 0.0001)) {
                        throw new \RuntimeException(
                            'Cantidad devuelta excede disponible para '
                            . $lineaVenta['nombre']
                            . '. Disponible: '
                            . number_format((float) $lineaVenta['cantidad_disponible'], 4, '.', '')
                        );
                    }
                }

                $productoCambioIds = $cambios->pluck('producto_id')->map(fn ($id) => (int) $id)->unique()->values()->all();
                $productosCambioMap = Producto::query()
                    ->whereIn('id', $productoCambioIds)
                    ->get(['id', 'nombre', 'precio_venta_minorista'])
                    ->keyBy('id');

                foreach ($cambios as $linea) {
                    $productoId = (int) data_get($linea, 'producto_id');
                    $cantidad = (float) data_get($linea, 'cantidad', 0);
                    $stockActual = (float) (StockAlmacen::query()
                        ->where('almacen_id', (int) $venta->almacen_id)
                        ->where('producto_id', $productoId)
                        ->value('stock_actual') ?? 0);
                    if ($stockActual + 0.0001 < $cantidad) {
                        $nombre = (string) ($productosCambioMap->get($productoId)->nombre ?? ('Producto #' . $productoId));
                        throw new \RuntimeException(
                            "Stock insuficiente para cambio en {$nombre}. Disponible: "
                            . number_format($stockActual, 4, '.', '')
                        );
                    }
                }

                $totalDevuelto = 0.0;
                $totalEntregado = 0.0;
                $costoDevuelto = 0.0;
                $costoEntregado = 0.0;

                foreach ($devueltos as $linea) {
                    $productoId = (int) data_get($linea, 'producto_id');
                    $cantidad = (float) data_get($linea, 'cantidad', 0);
                    $precio = (float) ($lineasVenta->get($productoId)['precio_unitario_referencia'] ?? 0);
                    $totalDevuelto += round($cantidad * $precio, 2);
                }

                foreach ($cambios as $linea) {
                    $productoId = (int) data_get($linea, 'producto_id');
                    $cantidad = (float) data_get($linea, 'cantidad', 0);
                    $precio = (float) ($productosCambioMap->get($productoId)->precio_venta_minorista ?? 0);
                    $totalEntregado += round($cantidad * $precio, 2);
                }

                $numero = $this->generarNumero();
                $saldo = round($totalDevuelto - $totalEntregado, 2);

                $devolucion = DevolucionVenta::create([
                    'numero' => $numero,
                    'venta_id' => (int) $venta->id,
                    'tipo' => $data['tipo'],
                    'estado' => 'activa',
                    'almacen_id' => (int) $venta->almacen_id,
                    'fecha' => $data['fecha'],
                    'motivo' => $data['motivo'] ?? null,
                    'total' => round($totalDevuelto, 2),
                    'total_devuelto' => round($totalDevuelto, 2),
                    'total_entregado' => round($totalEntregado, 2),
                    'saldo' => $saldo,
                    'created_by' => $this->actorId(),
                ]);

                foreach ($devueltos as $linea) {
                    $productoId = (int) data_get($linea, 'producto_id');
                    $cantidad = (float) data_get($linea, 'cantidad', 0);
                    $lineaVenta = $lineasVenta->get($productoId);
                    $precio = (float) ($lineaVenta['precio_unitario_referencia'] ?? 0);

                    DetalleDevolucionVenta::create([
                        'devolucion_venta_id' => (int) $devolucion->id,
                        'tipo_linea' => 'devuelto',
                        'producto_id' => $productoId,
                        'cantidad' => $cantidad,
                        'precio_unitario' => $precio,
                        'subtotal' => round($cantidad * $precio, 2),
                        'observacion' => 'Producto devuelto por cliente',
                    ]);

                    $costo = $this->stockService->costoUnitarioSalida($productoId, (int) $venta->almacen_id);
                    $costoDevuelto += round($cantidad * $costo, 4);
                    $this->stockService->entradaStock(
                        $productoId,
                        (int) $venta->almacen_id,
                        $cantidad,
                        $costo,
                        'DEVOLUCION_VENTA',
                        'devolucion_venta',
                        (int) $devolucion->id,
                        null,
                        'Devolucion de venta ' . $venta->numero
                    );
                }

                foreach ($cambios as $linea) {
                    $productoId = (int) data_get($linea, 'producto_id');
                    $cantidad = (float) data_get($linea, 'cantidad', 0);
                    $producto = $productosCambioMap->get($productoId);
                    $precio = (float) ($producto->precio_venta_minorista ?? 0);

                    DetalleDevolucionVenta::create([
                        'devolucion_venta_id' => (int) $devolucion->id,
                        'tipo_linea' => 'cambio',
                        'producto_id' => $productoId,
                        'cantidad' => $cantidad,
                        'precio_unitario' => $precio,
                        'subtotal' => round($cantidad * $precio, 2),
                        'observacion' => 'Producto entregado en cambio',
                    ]);

                    $costoUnitario = $this->stockService->costoUnitarioSalida($productoId, (int) $venta->almacen_id);
                    $costoEntregado += round($cantidad * $costoUnitario, 4);
                    $this->stockService->salidaStock(
                        $productoId,
                        (int) $venta->almacen_id,
                        $cantidad,
                        'OUT',
                        'devolucion_venta_cambio',
                        (int) $devolucion->id,
                        null,
                        'Cambio por devolucion de venta ' . $venta->numero
                    );
                }

                $this->aplicarImpactoFinancieroEnVenta($venta, $saldo, $devolucion);
                $ajusteCosto = round($costoEntregado - $costoDevuelto, 2);
                $this->accountingService->asientoAjusteDevolucionVenta(
                    (int) $devolucion->id,
                    (int) $venta->id,
                    $saldo,
                    $ajusteCosto,
                    $venta->tipo === 'contado',
                    'Ajuste por cambio/devolucion de venta ' . $venta->numero
                );

                return $devolucion;
            });
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        }

        return redirect()
            ->route('ventas.devoluciones.show', $devolucion)
            ->with('success', 'Cambio/devolucion registrado y stock actualizado.');
    }

    public function show(DevolucionVenta $devolucione): View
    {
        $this->ensurePermission('ventas.devoluciones.ver');
        $devolucione->load(['venta.cliente', 'almacen', 'usuario', 'lineas.producto']);
        return view('ventas.devoluciones.show', ['devolucion' => $devolucione]);
    }

    public function edit($id = null): RedirectResponse
    {
        return $this->redirectUnavailable();
    }

    public function update($id = null): RedirectResponse
    {
        return $this->redirectUnavailable();
    }

    public function destroy($id = null): RedirectResponse
    {
        $this->ensurePermission('ventas.devoluciones.anular');

        $devolucion = DevolucionVenta::query()
            ->with(['lineas', 'venta'])
            ->whereKey((int) $id)
            ->first();
        if (! $devolucion) {
            return back()->with('warning', 'La devolucion no existe.');
        }

        if (($devolucion->estado ?? 'activa') === 'anulada') {
            return back()->with('warning', 'La devolucion ya esta anulada.');
        }

        try {
            DB::transaction(function () use ($devolucion) {
                $devolucion = DevolucionVenta::query()
                    ->whereKey((int) $devolucion->id)
                    ->lockForUpdate()
                    ->with(['lineas'])
                    ->first();
                if (! $devolucion) {
                    throw new \RuntimeException('No se encontro la devolucion para anular.');
                }
                if (($devolucion->estado ?? 'activa') === 'anulada') {
                    throw new \RuntimeException('La devolucion ya fue anulada.');
                }

                $venta = Venta::query()
                    ->whereKey((int) $devolucion->venta_id)
                    ->where('estado', 'confirmada')
                    ->lockForUpdate()
                    ->first();
                if (! $venta) {
                    throw new \RuntimeException('Solo se puede anular la devolucion si la venta sigue confirmada.');
                }

                $this->revertirMovimientosStockDevolucion($devolucion, $venta);
                $this->revertirImpactoFinancieroEnVenta($venta, (float) $devolucion->saldo, $devolucion);
                $this->accountingService->revertirAsientosPorReferencia(
                    'devolucion_venta',
                    (int) $devolucion->id,
                    'Anulacion de devolucion/cambio'
                );

                $devolucion->update([
                    'estado' => 'anulada',
                    'motivo_anulacion' => 'Anulada con reversa automatica',
                    'anulada_at' => now(),
                    'anulada_by' => $this->actorId(),
                ]);
            });
        } catch (Throwable $e) {
            return back()->with('warning', 'No se pudo anular la devolucion: ' . $e->getMessage());
        }

        return redirect()
            ->route('ventas.devoluciones.show', $devolucion->id)
            ->with('success', 'Devolucion anulada con reversa de stock, caja, venta y contabilidad.');
    }

    private function redirectUnavailable(): RedirectResponse
    {
        return redirect()
            ->route('ventas.devoluciones.index')
            ->with('warning', 'La edicion/eliminacion de devoluciones aun no esta habilitada.');
    }

    private function generarNumero(): string
    {
        $ultimo = DevolucionVenta::query()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('numero');

        $next = 1;
        if (preg_match('/^DV-(\d+)$/', (string) $ultimo, $matches) === 1) {
            $next = ((int) $matches[1]) + 1;
        } elseif ($ultimo !== null) {
            $next = ((int) DevolucionVenta::query()->max('id')) + 1;
        }

        do {
            $numero = 'DV-' . str_pad((string) $next, 8, '0', STR_PAD_LEFT);
            $next++;
        } while (DevolucionVenta::query()->where('numero', $numero)->exists());

        return $numero;
    }

    private function buildResumenVenta(Venta $venta): array
    {
        $vendidoPorProducto = $venta->detalles
            ->groupBy('producto_id')
            ->map(function ($rows, $productoId) {
                $cantidad = (float) $rows->sum('cantidad');
                $subtotal = (float) $rows->sum('subtotal');
                $precio = $cantidad > 0 ? round($subtotal / $cantidad, 4) : 0.0;
                $nombre = (string) ($rows->first()?->producto?->nombre ?? ('Producto #' . $productoId));

                return [
                    'producto_id' => (int) $productoId,
                    'nombre' => $nombre,
                    'cantidad_vendida' => $cantidad,
                    'precio_unitario_referencia' => $precio,
                ];
            });

        $devueltoPorProducto = DetalleDevolucionVenta::query()
            ->join('devoluciones_venta as dv', 'dv.id', '=', 'detalle_devoluciones_venta.devolucion_venta_id')
            ->where('dv.venta_id', (int) $venta->id)
            ->where('detalle_devoluciones_venta.tipo_linea', 'devuelto')
            ->when(
                Schema::hasColumn('devoluciones_venta', 'estado'),
                fn ($query) => $query->where('dv.estado', '!=', 'anulada')
            )
            ->groupBy('detalle_devoluciones_venta.producto_id')
            ->selectRaw('detalle_devoluciones_venta.producto_id, SUM(detalle_devoluciones_venta.cantidad) as cantidad')
            ->pluck('cantidad', 'detalle_devoluciones_venta.producto_id');

        $lineas = $vendidoPorProducto
            ->map(function ($linea, $productoId) use ($devueltoPorProducto) {
                $cantidadDevuelta = (float) ($devueltoPorProducto[(int) $productoId] ?? 0);
                $linea['cantidad_devuelta'] = $cantidadDevuelta;
                $linea['cantidad_disponible'] = max(0, (float) $linea['cantidad_vendida'] - $cantidadDevuelta);
                return $linea;
            })
            ->values()
            ->all();

        return ['lineas' => $lineas];
    }

    private function revertirMovimientosStockDevolucion(DevolucionVenta $devolucion, Venta $venta): void
    {
        foreach ($devolucion->lineas as $linea) {
            $productoId = (int) $linea->producto_id;
            $cantidad = (float) $linea->cantidad;
            if ($cantidad <= 0) {
                continue;
            }

            if ((string) $linea->tipo_linea === 'devuelto') {
                $this->stockService->salidaStock(
                    $productoId,
                    (int) $venta->almacen_id,
                    $cantidad,
                    'OUT',
                    'devolucion_venta_anulacion',
                    (int) $devolucion->id,
                    null,
                    'Anulacion de devolucion ' . ($devolucion->numero ?: ('#' . $devolucion->id))
                );
                continue;
            }

            $costo = $this->stockService->costoUnitarioSalida($productoId, (int) $venta->almacen_id);
            $this->stockService->entradaStock(
                $productoId,
                (int) $venta->almacen_id,
                $cantidad,
                $costo,
                'IN',
                'devolucion_venta_cambio_anulacion',
                (int) $devolucion->id,
                null,
                'Anulacion de cambio ' . ($devolucion->numero ?: ('#' . $devolucion->id))
            );
        }
    }

    private function ensurePermission(string $permission): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        if ($user->can($permission)) {
            return;
        }

        if ($this->hasVentasFallbackAccess($user, $permission)) {
            return;
        }

        abort(403);
    }

    private function hasVentasFallbackAccess(object $user, string $permission): bool
    {
        $menuPermissions = collect((array) ($user->menu_permissions ?? []));
        if ($menuPermissions->contains('control_total')) {
            return true;
        }

        if (str_starts_with($permission, 'ventas.devoluciones.') || $permission === 'ventas.ver') {
            return $user->can('ventas.ver') || $menuPermissions->contains('ventas');
        }

        return false;
    }

    private function aplicarImpactoFinancieroEnVenta(Venta $venta, float $saldoAjuste, DevolucionVenta $devolucion): void
    {
        $saldoAjuste = round($saldoAjuste, 2);
        if (abs($saldoAjuste) < 0.01) {
            return;
        }

        if ($venta->tipo === 'contado') {
            $this->registrarMovimientoCajaContado($saldoAjuste, $venta, $devolucion, false);
        }

        $payload = $this->financeService->aplicarAjuste(
            (float) $venta->total,
            (float) $venta->monto_pagado,
            $saldoAjuste,
            (string) $venta->tipo
        );
        $venta->update($payload);
    }

    private function revertirImpactoFinancieroEnVenta(Venta $venta, float $saldoAjuste, DevolucionVenta $devolucion): void
    {
        $saldoAjuste = round($saldoAjuste, 2);
        if (abs($saldoAjuste) < 0.01) {
            return;
        }

        if ($venta->tipo === 'contado') {
            $this->registrarMovimientoCajaContado($saldoAjuste, $venta, $devolucion, true);
        }

        $payload = $this->financeService->revertirAjuste(
            (float) $venta->total,
            (float) $venta->monto_pagado,
            $saldoAjuste,
            (string) $venta->tipo
        );
        $venta->update($payload);
    }

    private function registrarMovimientoCajaContado(
        float $saldoAjuste,
        Venta $venta,
        DevolucionVenta $devolucion,
        bool $esReversa
    ): void
    {
        if (abs($saldoAjuste) < 0.01) {
            return;
        }

        $actorId = $this->actorId();
        $caja = Caja::query()
            ->where('estado', 'abierta')
            ->where(function ($query) use ($actorId) {
                $query->where('usuario_id', $actorId)
                    ->orWhereNull('usuario_id');
            })
            ->orderByRaw('CASE WHEN usuario_id = ? THEN 0 ELSE 1 END', [$actorId])
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        if (! $caja) {
            throw new \RuntimeException('No hay caja abierta para registrar el ajuste de contado.');
        }

        $monto = round(abs($saldoAjuste), 2);
        $esEgresoBase = $saldoAjuste > 0;
        $esEgreso = $esReversa ? ! $esEgresoBase : $esEgresoBase;
        if ($esEgreso && (float) $caja->saldo_actual < $monto) {
            throw new \RuntimeException('La caja abierta no tiene saldo suficiente para el movimiento de reversa.');
        }

        MovimientoCaja::create([
            'caja_id' => (int) $caja->id,
            'tipo' => $esEgreso ? 'egreso' : 'ingreso',
            'monto' => $monto,
            'concepto' => ($esReversa ? 'Reversa ' : '')
                . ($esEgreso ? 'Devolucion contado ' : 'Cobro adicional cambio contado ')
                . ($venta->numero ?: ('#' . $venta->id))
                . ' / '
                . ($devolucion->numero ?: ('#' . $devolucion->id)),
            'created_by' => $actorId,
        ]);

        $nuevoSaldoCaja = $esEgreso
            ? round((float) $caja->saldo_actual - $monto, 2)
            : round((float) $caja->saldo_actual + $monto, 2);
        $caja->update(['saldo_actual' => $nuevoSaldoCaja]);
    }
}



