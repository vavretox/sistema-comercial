<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Controllers\Controller;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Kardex;
use App\Models\Inventario\Producto;
use App\Models\Inventario\StockAlmacen;
use App\Models\Inventario\Transferencia;
use App\Services\StockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class TransferenciaController extends Controller
{
    public function __construct(private readonly StockService $stockService)
    {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $almacenId = (int) $request->query('almacen_id', 0);
        $estado = trim((string) $request->query('estado', ''));
        $almacenes = Almacen::query()->orderBy('nombre')->get();

        $transferencias = Transferencia::query()
            ->with(['almacenOrigen', 'almacenDestino'])
            ->when($estado !== '', fn ($query) => $query->where('estado', $estado))
            ->when($almacenId > 0, fn ($query) => $query->where(function ($sub) use ($almacenId) {
                $sub->where('almacen_origen_id', $almacenId)
                    ->orWhere('almacen_destino_id', $almacenId);
            }))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('numero', 'like', "%{$q}%")
                        ->orWhere('observacion', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $resumen = [
            'total' => (clone Transferencia::query()
                ->when($estado !== '', fn ($query) => $query->where('estado', $estado))
                ->when($almacenId > 0, fn ($query) => $query->where(function ($sub) use ($almacenId) {
                    $sub->where('almacen_origen_id', $almacenId)
                        ->orWhere('almacen_destino_id', $almacenId);
                }))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('numero', 'like', "%{$q}%")
                            ->orWhere('observacion', 'like', "%{$q}%");
                    });
                }))->count(),
            'borrador' => (clone Transferencia::query()
                ->where('estado', 'borrador')
                ->when($almacenId > 0, fn ($query) => $query->where(function ($sub) use ($almacenId) {
                    $sub->where('almacen_origen_id', $almacenId)
                        ->orWhere('almacen_destino_id', $almacenId);
                }))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('numero', 'like', "%{$q}%")
                            ->orWhere('observacion', 'like', "%{$q}%");
                    });
                }))->count(),
            'confirmada' => (clone Transferencia::query()
                ->where('estado', 'confirmada')
                ->when($almacenId > 0, fn ($query) => $query->where(function ($sub) use ($almacenId) {
                    $sub->where('almacen_origen_id', $almacenId)
                        ->orWhere('almacen_destino_id', $almacenId);
                }))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('numero', 'like', "%{$q}%")
                            ->orWhere('observacion', 'like', "%{$q}%");
                    });
                }))->count(),
            'anulada' => (clone Transferencia::query()
                ->where('estado', 'anulada')
                ->when($almacenId > 0, fn ($query) => $query->where(function ($sub) use ($almacenId) {
                    $sub->where('almacen_origen_id', $almacenId)
                        ->orWhere('almacen_destino_id', $almacenId);
                }))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('numero', 'like', "%{$q}%")
                            ->orWhere('observacion', 'like', "%{$q}%");
                    });
                }))->count(),
        ];

        $ids = $transferencias->getCollection()->pluck('id')->all();
        $movs = Kardex::query()
            ->with(['producto', 'almacen'])
            ->where('documento_tipo', 'transferencia')
            ->whereIn('documento_id', $ids)
            ->orderByDesc('fecha')
            ->get()
            ->groupBy('documento_id');

        return view('inventario.transferencias.index', compact(
            'transferencias',
            'movs',
            'q',
            'almacenId',
            'estado',
            'almacenes',
            'resumen'
        ));
    }

    public function create(): View
    {
        $almacenes = Almacen::query()->where('activo', true)->orderBy('nombre')->get();
        $productos = Producto::query()
            ->where('estado', 'activo')
            ->orderBy('nombre')
            ->get(['id', 'codigo', 'nombre', 'unidad_medida_id'])
            ->load('unidadMedida');

        $stocks = StockAlmacen::query()
            ->select('producto_id', 'almacen_id', 'stock_actual')
            ->get()
            ->groupBy(fn ($x) => $x->producto_id . '-' . $x->almacen_id)
            ->map(fn ($g) => (float) ($g->first()->stock_actual ?? 0))
            ->all();

        return view('inventario.transferencias.create', compact('almacenes', 'productos', 'stocks'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fecha' => ['required', 'date'],
            'almacen_origen_id' => ['required', 'integer', 'exists:almacenes,id'],
            'almacen_destino_id' => ['required', 'integer', 'exists:almacenes,id', 'different:almacen_origen_id'],
            'producto_id' => ['required', 'integer', 'exists:productos,id'],
            'cantidad' => ['required', 'numeric', 'gt:0'],
            'observacion' => ['required', 'string', 'min:5'],
        ], [
            'observacion.required' => 'La descripcion de la transferencia es obligatoria.',
            'observacion.min' => 'La descripcion debe tener al menos 5 caracteres.',
        ]);

        $stockOrigen = (float) (StockAlmacen::query()
            ->where('producto_id', (int) $data['producto_id'])
            ->where('almacen_id', (int) $data['almacen_origen_id'])
            ->value('stock_actual') ?? 0);

        $cantidad = round((float) $data['cantidad'], 4);
        if ($stockOrigen < $cantidad) {
            return back()
                ->withInput()
                ->withErrors([
                    'cantidad' => 'Stock insuficiente en almacen origen. Disponible: ' . number_format($stockOrigen, 4),
                ]);
        }

        try {
            DB::transaction(function () use ($data, $cantidad) {
                $numero = 'TR-' . now()->format('YmdHis') . '-' . random_int(100, 999);
                $transferencia = Transferencia::create([
                    'numero' => $numero,
                    'almacen_origen_id' => (int) $data['almacen_origen_id'],
                    'almacen_destino_id' => (int) $data['almacen_destino_id'],
                    'fecha' => $data['fecha'],
                    'estado' => 'confirmada',
                    'observacion' => trim((string) $data['observacion']),
                    'created_by' => $this->actorId(),
                ]);

                $this->stockService->transferir(
                    (int) $data['producto_id'],
                    (int) $data['almacen_origen_id'],
                    (int) $data['almacen_destino_id'],
                    $cantidad,
                    (int) $transferencia->id,
                    trim((string) $data['observacion'])
                );
            });
        } catch (Throwable $e) {
            return back()
                ->withInput()
                ->with('warning', 'No se pudo registrar la transferencia: ' . $e->getMessage());
        }

        return redirect()->route('inventario.transferencias.index')->with(
            'success',
            'Transferencia registrada. Se desconto stock del almacen origen y se agrego al almacen destino.'
        );
    }

    public function show(Transferencia $transferencia): View
    {
        $transferencia->load(['almacenOrigen', 'almacenDestino']);
        $movimientos = Kardex::query()
            ->with(['producto', 'almacen'])
            ->where('documento_tipo', 'transferencia')
            ->where('documento_id', $transferencia->id)
            ->orderBy('id')
            ->get();

        return view('inventario.transferencias.show', compact('transferencia', 'movimientos'));
    }

    public function edit(Transferencia $transferencia): RedirectResponse
    {
        return redirect()->route('inventario.transferencias.show', $transferencia)
            ->with('warning', 'Edicion de transferencias no habilitada.');
    }

    public function update(Request $request, Transferencia $transferencia): RedirectResponse
    {
        return redirect()->route('inventario.transferencias.show', $transferencia)
            ->with('warning', 'Actualizacion de transferencias no habilitada.');
    }

    public function destroy(Transferencia $transferencia): RedirectResponse
    {
        return redirect()->route('inventario.transferencias.index')
            ->with('warning', 'Eliminacion de transferencias no habilitada.');
    }
}



