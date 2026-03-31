<?php

namespace App\Http\Controllers\Ventas;

use App\Exceptions\StockInsuficienteException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ventas\StoreVentaRequest;
use App\Models\DistribucionConfirmacion;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Categoria;
use App\Models\Inventario\Producto;
use App\Models\Inventario\UnidadMedida;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\RutaVenta;
use App\Models\Ventas\Venta;
use App\Services\AccountingService;
use App\Services\PresentationService;
use App\Services\StockService;
use App\Services\VentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class VentaController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly AccountingService $accountingService,
        private readonly VentaService $ventaService,
        private readonly PresentationService $presentationService,
    ) {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $fechaDesde = trim((string) $request->query('fecha_desde', ''));
        $fechaHasta = trim((string) $request->query('fecha_hasta', ''));
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $rangoCompleto = $fechaDesde !== '' && $fechaHasta !== '';

        if ($rangoCompleto && $fechaDesde > $fechaHasta) {
            [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
        }

        $ventasBase = $this->buildVentasIndexQuery($q, $fechaDesde, $fechaHasta, $vendedorId, $rangoCompleto);

        $ventas = (clone $ventasBase)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $ventasResumenBase = (clone $ventasBase)
            ->where('estado', '!=', 'anulada');

        $resumen = [
            'ventas_total' => (int) (clone $ventasResumenBase)->count(),
            'borrador_cantidad' => (int) (clone $ventasBase)->where('estado', 'borrador')->count(),
            'confirmada_cantidad' => (int) (clone $ventasBase)->where('estado', 'confirmada')->count(),
            'anulada_cantidad' => (int) (clone $ventasBase)->where('estado', 'anulada')->count(),
            'contado_total' => (float) (clone $ventasResumenBase)
                ->where('tipo', 'contado')
                ->sum('total'),
            'contado_cantidad' => (int) (clone $ventasResumenBase)
                ->where('tipo', 'contado')
                ->count(),
            'credito_total' => (float) (clone $ventasResumenBase)
                ->where('tipo', 'credito')
                ->sum('total'),
            'credito_cantidad' => (int) (clone $ventasResumenBase)
                ->where('tipo', 'credito')
                ->count(),
            'total_general' => (float) (clone $ventasResumenBase)->sum('total'),
        ];

        $vendedores = User::query()
            ->whereIn('user_type', ['VENDEDOR', 'DISTRIBUIDOR'])
            ->orWhereIn('id', Venta::query()->select('vendedor_id')->whereNotNull('vendedor_id')->distinct())
            ->orderBy('name')
            ->get();

        return view('ventas.ventas.index', compact(
            'ventas',
            'q',
            'fechaDesde',
            'fechaHasta',
            'vendedorId',
            'vendedores',
            'resumen',
            'rangoCompleto'
        ));
    }

    public function notasMasivas(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $fechaDesde = trim((string) $request->query('fecha_desde', ''));
        $fechaHasta = trim((string) $request->query('fecha_hasta', ''));
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $rangoCompleto = $fechaDesde !== '' && $fechaHasta !== '';

        if ($rangoCompleto && $fechaDesde > $fechaHasta) {
            [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
        }

        $ventas = $this->buildVentasIndexQuery($q, $fechaDesde, $fechaHasta, $vendedorId, $rangoCompleto)
            ->where('estado', '!=', 'anulada')
            ->with('detalles.producto.unidadMedida', 'detalles.presentacion')
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        return response()->view('ventas.ventas.notas_masivas', [
            'ventas' => $ventas,
            'q' => $q,
            'fechaDesde' => $fechaDesde,
            'fechaHasta' => $fechaHasta,
            'vendedorId' => $vendedorId,
        ]);
    }

    public function create(): View
    {
        return view('ventas.ventas.create', [
            'venta' => new Venta(['fecha' => now()->toDateString(), 'tipo' => 'contado']),
        ] + $this->buildVentaFormData());
    }

    public function store(StoreVentaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        try {
            $venta = $this->guardarVenta($request, $data);
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        }

        return redirect()->route('ventas.ventas.show', $venta)->with('success', 'Venta creada en borrador.');
    }

    public function show(Venta $venta): View
    {
        $venta->load(['cliente.rutaVenta', 'almacen', 'vendedor', 'detalles.producto.unidadMedida', 'detalles.presentacion']);
        return view('ventas.ventas.show', compact('venta'));
    }

    public function notaVenta(Venta $venta): Response
    {
        $venta->load([
            'cliente.rutaVenta',
            'almacen',
            'vendedor',
            'detalles.producto.unidadMedida',
            'detalles.presentacion',
        ]);

        abort_if($venta->estado === 'anulada', 404);

        $diasCredito = $venta->tipo === 'credito' ? 3 : 0;
        $fechaEmision = $venta->fecha ?? now();
        $fechaVencimiento = $diasCredito > 0 ? $fechaEmision->copy()->addDays($diasCredito) : $fechaEmision;

        return response()->view('ventas.ventas.nota_venta', [
            'venta' => $venta,
            'diasCredito' => $diasCredito,
            'fechaVencimiento' => $fechaVencimiento,
        ]);
    }

    public function edit(Venta $venta): View|RedirectResponse
    {
        if ($venta->estado === 'anulada') {
            return redirect()->route('ventas.ventas.show', $venta)->with('warning', 'No se puede editar una venta anulada.');
        }
        if ($this->tieneDevolucionesActivas($venta)) {
            return redirect()->route('ventas.ventas.show', $venta)->with('warning', 'No se puede editar: la venta tiene cambios/devoluciones activos.');
        }

        $venta->loadMissing('detalles');

        return view('ventas.ventas.edit', [
            'venta' => $venta,
        ] + $this->buildVentaFormData($venta));
    }

    public function update(StoreVentaRequest $request, Venta $venta): RedirectResponse
    {
        if ($venta->estado === 'anulada') {
            return redirect()->route('ventas.ventas.show', $venta)->with('warning', 'No se puede actualizar una venta anulada.');
        }
        if ($this->tieneDevolucionesActivas($venta)) {
            return redirect()->route('ventas.ventas.show', $venta)->with('warning', 'No se puede actualizar: la venta tiene cambios/devoluciones activos.');
        }

        try {
            $this->guardarVenta($request, $request->validated(), $venta);
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        }

        return redirect()->route('ventas.ventas.show', $venta)->with('success', $venta->estado === 'confirmada'
            ? 'Venta confirmada editada. Se revirtio stock/contabilidad y quedo en borrador.'
            : 'Venta borrador actualizada.');
    }

    public function destroy(Venta $venta): RedirectResponse
    {
        if ($venta->estado !== 'borrador') {
            return back()->with('warning', 'Solo se puede eliminar ventas en borrador. Las confirmadas deben anularse.');
        }
        $venta->detalles()->delete();
        $venta->delete();
        return redirect()->route('ventas.ventas.index')->with('success', 'Venta eliminada.');
    }

    public function confirmar(Venta $venta): RedirectResponse
    {
        if ($venta->estado === 'confirmada') {
            return back()->with('warning', 'La venta ya esta confirmada.');
        }
        if ($venta->estado === 'anulada') {
            return back()->with('warning', 'No se puede confirmar una venta anulada.');
        }

        try {
            DB::transaction(function () use ($venta) {
                $clienteConfirm = Cliente::query()->find((int) $venta->cliente_id);
                if (! $clienteConfirm) {
                    throw new \RuntimeException('Cliente no encontrado.');
                }
                if (($clienteConfirm->estado ?? 'activo') !== 'activo') {
                    throw new \RuntimeException('No se puede confirmar la venta: el cliente esta inactivo.');
                }

                if ($venta->tipo === 'credito') {
                    $resumenCredito = $this->ventaService->buildResumenCreditoCliente($clienteConfirm, (float) $venta->saldo);
                    $this->ventaService->assertCreditoDisponible(
                        $resumenCredito,
                        'No se puede confirmar: el cliente supera su limite de credito.'
                    );
                }

                $this->ventaService->confirmarVenta($venta, 'Confirmacion de venta');
            });
        } catch (StockInsuficienteException $e) {
            return back()->with('warning', $e->getMessage());
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage());
        }

        return redirect()->route('ventas.ventas.show', $venta)->with('success', 'Venta confirmada y stock descontado.');
    }

    public function anular(Venta $venta): RedirectResponse
    {
        if ($venta->estado === 'anulada') {
            return back()->with('warning', 'La venta ya fue anulada.');
        }

        if ($venta->estado === 'confirmada' && $this->tieneDistribucionConfirmada($venta)) {
            return back()->with('warning', 'No se puede anular la venta: la distribucion de este corte ya fue confirmada.');
        }
        if ($this->tieneDevolucionesActivas($venta)) {
            return back()->with('warning', 'No se puede anular la venta: existen cambios/devoluciones activos asociados.');
        }

        if ($venta->estado === 'confirmada') {
            try {
                DB::transaction(function () use ($venta) {
                    $venta->loadMissing('detalles');

                    $this->stockService->revertirVentaConfirmada((int) $venta->id, 'Anulacion de venta');
                    $this->accountingService->revertirAsientosPorReferencia('venta', (int) $venta->id, 'Anulacion de venta');

                    $venta->update([
                        'estado' => 'anulada',
                        'motivo_anulacion' => 'Anulada con reversa automatica',
                        'anulada_at' => now(),
                        'anulada_by' => $this->actorId(),
                    ]);

                    $this->registrarBitacora('venta.anulada', Venta::class, (int) $venta->id, [
                        'numero' => $venta->numero,
                        'estado_anterior' => 'confirmada',
                    ]);
                });
            } catch (Throwable $e) {
                return back()->with('warning', 'No se pudo anular la venta: ' . $e->getMessage());
            }

            return redirect()->route('ventas.ventas.show', $venta)->with('success', 'Venta anulada con reversa de stock y contabilidad.');
        }

        $venta->update([
            'estado' => 'anulada',
            'motivo_anulacion' => 'Anulada manualmente',
            'anulada_at' => now(),
            'anulada_by' => $this->actorId(),
        ]);

        $this->registrarBitacora('venta.anulada', Venta::class, (int) $venta->id, [
            'numero' => $venta->numero,
            'estado_anterior' => 'borrador',
        ]);

        return redirect()->route('ventas.ventas.show', $venta)->with('success', 'Venta anulada.');
    }

    private function generarNumero(): string
    {
        $ultimoNumero = Venta::withTrashed()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('numero');

        $next = 1;
        if (preg_match('/^V-(\d+)$/', (string) $ultimoNumero, $matches) === 1) {
            $next = ((int) $matches[1]) + 1;
        } elseif ($ultimoNumero !== null) {
            $next = ((int) Venta::withTrashed()->max('id')) + 1;
        }

        do {
            $numero = 'V-' . str_pad((string) $next, 8, '0', STR_PAD_LEFT);
            $next++;
        } while (Venta::withTrashed()->where('numero', $numero)->exists());

        return $numero;
    }

    private function buildVentasIndexQuery(
        string $q,
        string $fechaDesde,
        string $fechaHasta,
        int $vendedorId,
        bool $rangoCompleto
    )
    {
        return Venta::query()
            ->with(['cliente.rutaVenta', 'almacen', 'vendedor'])
            ->when(! $rangoCompleto, fn ($query) => $query->whereRaw('1=0'))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('numero', 'like', "%{$q}%")
                        ->orWhereHas('cliente', fn ($q2) => $q2->where('nombre', 'like', "%{$q}%"));
                });
            })
            ->when($rangoCompleto, fn ($query) => $query->whereBetween('fecha', [$fechaDesde, $fechaHasta]))
            ->when($vendedorId > 0, fn ($query) => $query->where('vendedor_id', $vendedorId));
    }

    private function buildVentaFormData(?Venta $venta = null): array
    {
        $user = auth()->user();
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        $rutaVendedorId = $user ? (int) (RutaVenta::query()->where('vendedor_id', $user->id)->value('id') ?? 0) : 0;

        $clientesQuery = Cliente::query()->where(function ($query) use ($venta) {
            $query->where('estado', 'activo');
            if ($venta?->cliente_id) {
                $query->orWhere('id', $venta->cliente_id);
            }
        });
        if (! $isAdmin) {
            if ($rutaVendedorId > 0) {
                $clientesQuery->where('ruta_venta_id', $rutaVendedorId);
            } else {
                $clientesQuery->whereRaw('1=0');
            }
        }

        return [
            'clientes' => $clientesQuery->orderBy('nombre')->get(),
            'almacenes' => Almacen::where('activo', true)->orderBy('nombre')->get(),
            'productos' => Producto::where('estado', 'activo')
                ->with(['presentaciones' => fn ($q) => $q->where('activo', true)->orderByDesc('es_base')->orderBy('id')])
                ->orderBy('nombre')
                ->get(),
            'rutasVenta' => RutaVenta::query()
                ->when(! $isAdmin && $rutaVendedorId > 0, fn ($query) => $query->where('id', $rutaVendedorId))
                ->where('activo', true)
                ->orderBy('nombre')
                ->get(),
            'categorias' => Categoria::where('activo', true)->orderBy('nombre')->get(),
            'unidades' => UnidadMedida::orderBy('nombre')->get(),
            'vendedorActual' => $venta?->vendedor ?? $user,
        ];
    }

    private function tieneDistribucionConfirmada(Venta $venta): bool
    {
        if (! Schema::hasTable('distribucion_confirmaciones')) {
            return false;
        }

        $venta->loadMissing('cliente:id,ruta_venta_id');
        $fecha = optional($venta->fecha)->toDateString();
        if (! $fecha) {
            return false;
        }

        $rutaId = (int) ($venta->cliente?->ruta_venta_id ?? 0);

        return DistribucionConfirmacion::query()
            ->whereDate('fecha', $fecha)
            ->where(function ($query) use ($venta) {
                $query->whereNull('vendedor_id');
                if (! is_null($venta->vendedor_id)) {
                    $query->orWhere('vendedor_id', (int) $venta->vendedor_id);
                }
            })
            ->where(function ($query) use ($rutaId) {
                $query->whereNull('ruta_id');
                if ($rutaId > 0) {
                    $query->orWhere('ruta_id', $rutaId);
                }
            })
            ->exists();
    }

    private function tieneDevolucionesActivas(Venta $venta): bool
    {
        if (! Schema::hasTable('devoluciones_venta')) {
            return false;
        }

        $query = DB::table('devoluciones_venta')->where('venta_id', (int) $venta->id);
        if (Schema::hasColumn('devoluciones_venta', 'estado')) {
            $query->where('estado', '!=', 'anulada');
        }

        return $query->exists();
    }

    private function guardarVenta(Request $request, array $data, ?Venta $venta = null): Venta
    {
        $clienteBase = Cliente::query()->find((int) $data['cliente_id']);
        if (! $clienteBase) {
            throw new \RuntimeException('Cliente no encontrado.');
        }

        $user = $request->user();
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        if (! $isAdmin) {
            $rutaVendedorId = $user ? (int) (RutaVenta::query()->where('vendedor_id', $user->id)->value('id') ?? 0) : 0;
            if ($rutaVendedorId <= 0 || (int) ($clienteBase->ruta_venta_id ?? 0) !== $rutaVendedorId) {
                throw new \RuntimeException('No puedes vender a clientes fuera de tu ruta asignada.');
            }
        }
        if (($clienteBase->estado ?? 'activo') !== 'activo') {
            throw new \RuntimeException('No se puede registrar la venta: el cliente esta inactivo.');
        }

        return DB::transaction(function () use ($data, $venta) {
            $estadoOriginal = $venta?->estado;
            if ($venta && $estadoOriginal === 'confirmada') {
                $this->stockService->revertirVentaConfirmada((int) $venta->id, 'Edicion de venta confirmada');
                $this->accountingService->revertirAsientosPorReferencia('venta', (int) $venta->id, 'Edicion de venta confirmada');
            }

            $items = $this->ventaService->normalizarItems((array) ($data['items'] ?? []));
            if (count($items) === 0) {
                throw new \RuntimeException('Debes agregar al menos un item.');
            }
            $items = $this->presentationService->enrichSaleItems($items);

            $descuentoDoc = (float) ($data['descuento'] ?? 0);
            $tipo = $data['tipo'];
            $documento = $this->ventaService->prepararDocumento($items, $descuentoDoc, 13, $tipo);

            if ($tipo === 'credito') {
                $cliente = Cliente::query()->find((int) $data['cliente_id']);
                if (! $cliente) {
                    throw new \RuntimeException('Cliente no encontrado.');
                }

                $resumenCredito = $this->ventaService->buildResumenCreditoCliente($cliente, (float) $documento['saldo'], $venta?->id);
                $this->ventaService->assertCreditoDisponible(
                    $resumenCredito,
                    'El credito excede el limite del cliente.'
                );
            }

            $payload = [
                'cliente_id' => $data['cliente_id'],
                'almacen_id' => $data['almacen_id'],
                'caja_id' => null,
                'vendedor_id' => $this->actorId(),
                'fecha' => $data['fecha'],
                'tipo' => $tipo,
                'estado' => 'borrador',
                'subtotal' => $documento['subtotal'],
                'descuento' => $documento['descuento'],
                'impuesto' => $documento['impuesto'],
                'total' => $documento['total'],
                'monto_pagado' => $documento['monto_pagado'],
                'saldo' => $documento['saldo'],
                'observacion' => $data['observacion'] ?? null,
            ];

            return $this->ventaService->guardarBorrador(
                $venta,
                $payload + ['estado' => 'borrador'],
                $documento['lineas'],
                [
                    'numero' => $this->generarNumero(),
                    'created_by' => $this->actorId(),
                ]
            );
        });
    }

    private function registrarBitacora(string $accion, string $modelo, int $modeloId, array $payload = []): void
    {
        try {
            DB::table('bitacora')->insert([
                'user_id' => $this->actorIdOrNull(),
                'accion' => $accion,
                'modelo' => $modelo,
                'modelo_id' => $modeloId,
                'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
                'ip' => request()->ip(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (Throwable) {
            // No interrumpe la operacion principal.
        }
    }

}

