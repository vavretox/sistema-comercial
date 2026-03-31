<?php

namespace App\Http\Controllers\Compras;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compras\StoreCompraRequest;
use App\Models\Compras\Compra;
use App\Models\Compras\DetalleCompra;
use App\Models\Compras\Proveedor;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Categoria;
use App\Models\Inventario\Lote;
use App\Models\Inventario\Producto;
use App\Models\Inventario\UnidadMedida;
use App\Services\AccountingService;
use App\Services\PresentationService;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class CompraController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly AccountingService $accountingService,
        private readonly PresentationService $presentationService,
    ) {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $estado = trim((string) $request->query('estado', ''));
        $verAnuladas = $request->boolean('ver_anuladas', false);
        $baseQuery = Compra::query()
            ->when(! $verAnuladas, fn ($query) => $query->where('estado', '!=', 'anulada'))
            ->when(in_array($estado, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('estado', $estado))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('numero', 'like', "%{$q}%")
                        ->orWhereHas('proveedor', fn ($q2) => $q2->where('nombre', 'like', "%{$q}%"));
                });
            });

        $compras = (clone $baseQuery)
            ->with(['proveedor', 'almacen'])
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $resumen = [
            'total' => (int) (clone $baseQuery)->count(),
            'borrador_cantidad' => (int) (clone $baseQuery)->where('estado', 'borrador')->count(),
            'confirmada_cantidad' => (int) (clone $baseQuery)->where('estado', 'confirmada')->count(),
            'anulada_cantidad' => (int) (clone $baseQuery)->where('estado', 'anulada')->count(),
            'total_monto' => (float) (clone $baseQuery)->where('estado', '!=', 'anulada')->sum('total'),
        ];

        return view('compras.compras.index', compact('compras', 'q', 'estado', 'verAnuladas', 'resumen'));
    }

    public function create(): View
    {
        return view('compras.compras.create', [
            'compra' => new Compra(['fecha' => now()->toDateString(), 'estado' => 'borrador']),
            'proveedores' => Proveedor::where('estado', 'activo')->orderBy('nombre')->get(),
            'almacenes' => Almacen::where('activo', true)->orderBy('nombre')->get(),
            'productos' => Producto::where('estado', 'activo')
                ->with(['presentaciones' => fn ($q) => $q->where('activo', true)->orderByDesc('es_base')->orderBy('id')])
                ->orderBy('nombre')
                ->get(),
            'categorias' => Categoria::where('activo', true)->orderBy('nombre')->get(),
            'unidades' => UnidadMedida::orderBy('nombre')->get(),
            'diasAlertaVencimiento' => 30,
        ]);
    }

    public function store(StoreCompraRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $compra = DB::transaction(function () use ($data) {
            $subtotal = 0;
            $items = [];
            $productos = Producto::query()
                ->with('presentaciones')
                ->whereIn('id', collect($data['items'])->pluck('producto_id')->filter()->all())
                ->get()
                ->keyBy('id');

            foreach ($data['items'] as $item) {
                $productoId = $this->resolverProductoCompra($item, $this->actorId());
                $producto = $productos->get($productoId) ?? Producto::query()->with('presentaciones')->findOrFail($productoId);
                $linea = $this->presentationService->normalizePurchaseLine(
                    $producto,
                    $item['presentacion_id'] ?? null,
                    (float) $item['cantidad'],
                    (float) $item['costo_unitario']
                );

                $subtotal += (float) $linea['subtotal'];
                $items[] = array_merge([
                    'producto_id' => $productoId,
                    'fecha_vencimiento' => $item['fecha_vencimiento'] ?? null,
                ], $linea);
            }

            $impuesto = 0.00;
            $total = round($subtotal, 2);

            $compra = Compra::create([
                'numero' => $this->generarNumero(),
                'proveedor_id' => $data['proveedor_id'],
                'almacen_id' => $data['almacen_id'],
                'fecha' => $data['fecha'],
                'estado' => 'borrador',
                'subtotal' => $subtotal,
                'impuesto' => $impuesto,
                'total' => $total,
                'observacion' => trim((string) ($data['observacion'] ?? '')) ?: null,
                'created_by' => $this->actorId(),
            ]);

            foreach ($items as $item) {
                $item['compra_id'] = $compra->id;
                DetalleCompra::create($item);
            }

            return $compra;
        });

        if (($data['estado'] ?? 'borrador') === 'confirmada') {
            return $this->confirmar($compra);
        }

        return redirect()->route('compras.compras.show', $compra)->with('success', 'Compra creada en borrador.');
    }

    public function show(Compra $compra): View
    {
        $compra->load(['proveedor', 'almacen', 'detalles.producto', 'detalles.presentacion']);
        $diasAlertaVencimiento = 30;
        $detallesProximosVencer = $compra->detalles
            ->filter(fn ($detalle) => $detalle->fecha_vencimiento && $detalle->fecha_vencimiento->isBetween(now()->startOfDay(), now()->addDays($diasAlertaVencimiento)->endOfDay()))
            ->values();

        return view('compras.compras.show', compact('compra', 'diasAlertaVencimiento', 'detallesProximosVencer'));
    }

    public function edit(Compra $compra): View|RedirectResponse
    {
        $compra->load('detalles');

        return view('compras.compras.edit', [
            'compra' => $compra,
            'proveedores' => Proveedor::where('estado', 'activo')->orderBy('nombre')->get(),
            'almacenes' => Almacen::where('activo', true)->orderBy('nombre')->get(),
            'productos' => Producto::where('estado', 'activo')
                ->with(['presentaciones' => fn ($q) => $q->where('activo', true)->orderByDesc('es_base')->orderBy('id')])
                ->orderBy('nombre')
                ->get(),
            'categorias' => Categoria::where('activo', true)->orderBy('nombre')->get(),
            'unidades' => UnidadMedida::orderBy('nombre')->get(),
            'diasAlertaVencimiento' => 30,
        ]);
    }

    public function update(StoreCompraRequest $request, Compra $compra): RedirectResponse
    {
        $data = $request->validated();
        $estadoOriginal = $compra->estado;

        DB::transaction(function () use ($compra, $data, $estadoOriginal) {
            if ($estadoOriginal === 'confirmada') {
                $this->stockService->revertirCompraConfirmada((int) $compra->id, 'Edicion de compra confirmada');
                $this->accountingService->revertirAsientosPorReferencia('compra', (int) $compra->id, 'Edicion de compra confirmada');
            }

            $subtotal = 0;
            $items = [];
            $productos = Producto::query()
                ->with('presentaciones')
                ->whereIn('id', collect($data['items'])->pluck('producto_id')->filter()->all())
                ->get()
                ->keyBy('id');

            foreach ($data['items'] as $item) {
                $productoId = $this->resolverProductoCompra($item, $this->actorId());
                $producto = $productos->get($productoId) ?? Producto::query()->with('presentaciones')->findOrFail($productoId);
                $linea = $this->presentationService->normalizePurchaseLine(
                    $producto,
                    $item['presentacion_id'] ?? null,
                    (float) $item['cantidad'],
                    (float) $item['costo_unitario']
                );

                $subtotal += (float) $linea['subtotal'];
                $items[] = array_merge([
                    'producto_id' => $productoId,
                    'fecha_vencimiento' => $item['fecha_vencimiento'] ?? null,
                ], $linea);
            }

            $impuesto = 0.00;
            $total = round($subtotal, 2);

            $compra->update([
                'proveedor_id' => $data['proveedor_id'],
                'almacen_id' => $data['almacen_id'],
                'fecha' => $data['fecha'],
                'estado' => 'borrador',
                'subtotal' => $subtotal,
                'impuesto' => $impuesto,
                'total' => $total,
                'observacion' => trim((string) ($data['observacion'] ?? '')) ?: null,
            ]);

            $compra->detalles()->delete();
            foreach ($items as $item) {
                $item['compra_id'] = $compra->id;
                DetalleCompra::create($item);
            }
        });

        if (($data['estado'] ?? 'borrador') === 'confirmada') {
            return $this->confirmar($compra->fresh());
        }

        return redirect()->route('compras.compras.show', $compra)->with('success', $estadoOriginal === 'confirmada'
            ? 'Compra confirmada editada. Se revirtio stock/contabilidad y quedo en borrador.'
            : 'Compra actualizada correctamente.');
    }

    public function destroy(Compra $compra): RedirectResponse
    {
        if ($compra->estado !== 'borrador') {
            return back()->with('warning', 'Solo se puede eliminar compras en borrador.');
        }
        $compra->detalles()->delete();
        $compra->delete();
        return redirect()->route('compras.compras.index')->with('success', 'Compra eliminada.');
    }

    public function confirmar(Compra $compra): RedirectResponse
    {
        if ($compra->estado === 'confirmada') {
            return back()->with('warning', 'La compra ya esta confirmada.');
        }

        try {
            DB::transaction(function () use ($compra) {
                $compra->loadMissing('detalles.producto');

                // Compras netas: si el registro viene de datos antiguos, se normaliza antes de confirmar.
                $subtotal = round((float) $compra->detalles->sum(fn ($d) => (float) $d->subtotal), 2);
                $compra->update([
                    'subtotal' => $subtotal,
                    'impuesto' => 0.00,
                    'total' => $subtotal,
                ]);

                foreach ($compra->detalles->values() as $index => $detalle) {
                    $loteId = $this->registrarLoteCompra($compra, $detalle, $index);
                    $cantidadPresentacion = (float) ($detalle->cantidad_presentacion ?: $detalle->cantidad);
                    $factorPresentacion = max(0.0001, (float) ($detalle->factor_presentacion ?: 1));
                    $presentacionNombre = trim((string) ($detalle->presentacion_nombre ?: $detalle->presentacion_codigo ?: 'UND'));
                    $observacion = sprintf(
                        'Confirmacion de compra | %s %s (factor %.4f => %.4f und base)',
                        number_format($cantidadPresentacion, 4, '.', ''),
                        $presentacionNombre,
                        $factorPresentacion,
                        (float) $detalle->cantidad
                    );

                    $this->stockService->entradaStock(
                        (int) $detalle->producto_id,
                        (int) $compra->almacen_id,
                        (float) $detalle->cantidad,
                        (float) $detalle->costo_unitario,
                        'IN',
                        'compra',
                        (int) $compra->id,
                        $loteId,
                        $observacion
                    );

                    $productoUpdate = [
                        'precio_compra' => (float) $detalle->costo_unitario,
                        'impuesto_porcentaje' => 0,
                    ];

                    if ($detalle->fecha_vencimiento) {
                        $productoUpdate['control_vencimiento'] = true;
                    }

                    Producto::whereKey((int) $detalle->producto_id)->update($productoUpdate);
                }

                $compra->update(['estado' => 'confirmada']);

                $this->accountingService->asientoCompra(
                    (int) $compra->id,
                    (float) $compra->subtotal,
                    0.00,
                    (float) $compra->total,
                    false
                );
            });
        } catch (Throwable $e) {
            return back()->with('warning', 'No se pudo confirmar la compra: ' . $e->getMessage());
        }

        return redirect()
            ->route('inventario.stock.index', ['almacen_id' => $compra->almacen_id, 'solo_con_stock' => 1])
            ->with('success', 'Compra confirmada y stock ingresado. Redirigido a Inventario.');
    }

    public function anular(Compra $compra): RedirectResponse
    {
        if ($compra->estado === 'anulada') {
            return back()->with('warning', 'La compra ya fue anulada.');
        }
        if ($compra->estado === 'confirmada') {
            try {
                DB::transaction(function () use ($compra) {
                    $compra->loadMissing('detalles');

                    $this->stockService->revertirCompraConfirmada((int) $compra->id, 'Anulacion de compra');
                    $this->accountingService->revertirAsientosPorReferencia('compra', (int) $compra->id, 'Anulacion de compra');

                    $compra->update(['estado' => 'anulada']);

                    $this->registrarBitacora('compra.anulada', Compra::class, (int) $compra->id, [
                        'numero' => $compra->numero,
                        'estado_anterior' => 'confirmada',
                    ]);
                });
            } catch (Throwable $e) {
                return back()->with('warning', 'No se pudo anular la compra: ' . $e->getMessage());
            }

            return redirect()->route('compras.compras.show', $compra)->with('success', 'Compra anulada con reversa de stock y contabilidad.');
        }

        $compra->update(['estado' => 'anulada']);
        $this->registrarBitacora('compra.anulada', Compra::class, (int) $compra->id, [
            'numero' => $compra->numero,
            'estado_anterior' => 'borrador',
        ]);
        return redirect()->route('compras.compras.show', $compra)->with('success', 'Compra anulada.');
    }

    private function generarNumero(): string
    {
        $ultimoNumero = Compra::query()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('numero');

        $next = 1;
        if (preg_match('/^C-(\d+)$/', (string) $ultimoNumero, $matches) === 1) {
            $next = ((int) $matches[1]) + 1;
        } elseif ($ultimoNumero !== null) {
            $next = ((int) Compra::query()->max('id')) + 1;
        }

        do {
            $numero = 'C-' . str_pad((string) $next, 8, '0', STR_PAD_LEFT);
            $next++;
        } while (Compra::query()->where('numero', $numero)->exists());

        return $numero;
    }

    private function resolverProductoCompra(array $item, int $userId): int
    {
        if (! empty($item['producto_id'])) {
            return (int) $item['producto_id'];
        }

        $nombre = trim((string) ($item['producto_nombre_nuevo'] ?? ''));
        if ($nombre === '') {
            throw new \InvalidArgumentException('Debe seleccionar o crear un producto para la compra.');
        }

        $existente = Producto::withTrashed()
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])
            ->first();

        if ($existente) {
            if (method_exists($existente, 'trashed') && $existente->trashed()) {
                $existente->restore();
                $existente->update(['estado' => 'activo']);
            }
            return (int) $existente->id;
        }

        $categoria = Categoria::firstOrCreate(
            ['nombre' => 'General'],
            ['slug' => 'general', 'activo' => true]
        );

        $unidad = UnidadMedida::firstOrCreate(
            ['abreviatura' => 'UND'],
            ['nombre' => 'Unidad']
        );

        $codigo = $this->generarCodigoAutomatico($nombre);

        $producto = Producto::create([
            'codigo' => $codigo,
            'nombre' => $nombre,
            'categoria_id' => $categoria->id,
            'unidad_medida_id' => $unidad->id,
            'precio_compra' => (float) ($item['costo_unitario'] ?? 0),
            'precio_venta_minorista' => 0,
            'precio_venta_mayorista' => 0,
            'margen_porcentaje' => 0,
            'impuesto_porcentaje' => 0,
            'stock_minimo' => 10,
            'stock_maximo' => 300,
            'control_lote' => false,
            'control_vencimiento' => false,
            'estado' => 'activo',
            'created_by' => $userId,
        ]);

        return (int) $producto->id;
    }

    private function generarCodigoAutomatico(string $nombre): string
    {
        $base = strtoupper(Str::limit(Str::slug($nombre, ''), 10, ''));
        $base = $base !== '' ? $base : 'PROD';

        do {
            $codigo = 'AUTO-' . $base . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (Producto::withTrashed()->where('codigo', $codigo)->exists());

        return $codigo;
    }

    private function registrarLoteCompra(Compra $compra, DetalleCompra $detalle, int $index): ?int
    {
        if (! $detalle->fecha_vencimiento) {
            return null;
        }

        $numeroLote = 'COMP-' . (int) $compra->id . '-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT);

        $lote = Lote::firstOrCreate(
            [
                'producto_id' => (int) $detalle->producto_id,
                'almacen_id' => (int) $compra->almacen_id,
                'numero_lote' => $numeroLote,
            ],
            [
                'fecha_vencimiento' => $detalle->fecha_vencimiento->format('Y-m-d'),
                'stock_disponible' => 0,
                'costo_unitario' => (float) $detalle->costo_unitario,
            ]
        );

        $lote->update([
            'fecha_vencimiento' => $detalle->fecha_vencimiento->format('Y-m-d'),
            'costo_unitario' => (float) $detalle->costo_unitario,
        ]);

        return (int) $lote->id;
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
            // Evita bloquear la operacion principal si la bitacora falla.
        }
    }
}





