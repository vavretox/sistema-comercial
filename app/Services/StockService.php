<?php

namespace App\Services;

use App\Exceptions\StockInsuficienteException;
use App\Models\Compras\DetalleCompra;
use App\Models\Inventario\{Kardex, Lote, Producto, StockAlmacen};
use App\Support\ResolvesActorId;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class StockService
{
    use ResolvesActorId;

    public function entradaStock(
        int $productoId,
        int $almacenId,
        float $cantidad,
        float $costoUnitario,
        string $tipo,
        string $docTipo,
        int $docId,
        ?int $loteId = null,
        ?string $observacion = null
    ): void {
        DB::transaction(function () use ($productoId, $almacenId, $cantidad, $costoUnitario, $tipo, $docTipo, $docId, $loteId, $observacion) {
            $stock = StockAlmacen::firstOrCreate(
                ['producto_id' => $productoId, 'almacen_id' => $almacenId],
                ['stock_actual' => 0, 'costo_promedio' => 0]
            );

            $stockAnterior = (float) $stock->stock_actual;
            $valorActual = (float) $stock->stock_actual * (float) $stock->costo_promedio;
            $valorNuevo = $cantidad * $costoUnitario;
            $stockTotal = (float) $stock->stock_actual + $cantidad;
            $nuevoCostoPromedio = $stockTotal > 0 ? (($valorActual + $valorNuevo) / $stockTotal) : $costoUnitario;

            $stock->update([
                'stock_actual' => $stockTotal,
                'costo_promedio' => $nuevoCostoPromedio,
            ]);

            if ($loteId) {
                $lote = Lote::whereKey($loteId)->lockForUpdate()->first();
                if ($lote) {
                    $lote->update([
                        'stock_disponible' => (float) $lote->stock_disponible + $cantidad,
                        'costo_unitario' => $costoUnitario,
                    ]);
                }
            }

            Kardex::create([
                'producto_id' => $productoId,
                'almacen_id' => $almacenId,
                'lote_id' => $loteId,
                'tipo' => $tipo,
                'documento_tipo' => $docTipo,
                'documento_id' => $docId,
                'cantidad' => $cantidad,
                'costo_unitario' => $costoUnitario,
                'costo_total' => $cantidad * $costoUnitario,
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockTotal,
                'observacion' => $observacion,
                'created_by' => $this->actorId(),
                'fecha' => now(),
            ]);
        });
    }

    public function salidaStock(
        int $productoId,
        int $almacenId,
        float $cantidad,
        string $tipo,
        string $docTipo,
        int $docId,
        ?int $loteId = null,
        ?string $observacion = null
    ): void {
        DB::transaction(function () use ($productoId, $almacenId, $cantidad, $tipo, $docTipo, $docId, $loteId, $observacion) {
            $stock = StockAlmacen::where([
                'producto_id' => $productoId,
                'almacen_id' => $almacenId,
            ])->lockForUpdate()->first();

            if (! $stock || (float) $stock->stock_actual < $cantidad) {
                $puedeNegativo = auth()->user()?->can('inventario.stock-negativo');
                if (! $puedeNegativo) {
                    throw new StockInsuficienteException("Stock insuficiente para el producto ID: {$productoId}");
                }
            }

            $stockAnterior = (float) ($stock->stock_actual ?? 0);
            $costoPromedio = $this->resolverCostoUnitario($productoId, $almacenId, $stock, true);
            $stockNuevo = $stockAnterior - $cantidad;

            if ($stock) {
                $stock->update(['stock_actual' => $stockNuevo]);
            }

            if ($loteId) {
                $lote = Lote::whereKey($loteId)->lockForUpdate()->first();
                if ($lote) {
                    $lote->update([
                        'stock_disponible' => (float) $lote->stock_disponible - $cantidad,
                    ]);
                }
            }

            Kardex::create([
                'producto_id' => $productoId,
                'almacen_id' => $almacenId,
                'lote_id' => $loteId,
                'tipo' => $tipo,
                'documento_tipo' => $docTipo,
                'documento_id' => $docId,
                'cantidad' => -$cantidad,
                'costo_unitario' => $costoPromedio,
                'costo_total' => -($cantidad * $costoPromedio),
                'stock_anterior' => $stockAnterior,
                'stock_nuevo' => $stockNuevo,
                'observacion' => $observacion,
                'created_by' => $this->actorId(),
                'fecha' => now(),
            ]);
        });
    }

    public function transferir(
        int $productoId,
        int $almacenOrigenId,
        int $almacenDestinoId,
        float $cantidad,
        int $transferenciaId,
        ?int $loteId = null,
        ?string $observacion = null
    ): void
    {
        DB::transaction(function () use (
            $productoId,
            $almacenOrigenId,
            $almacenDestinoId,
            $cantidad,
            $transferenciaId,
            $loteId,
            $observacion
        ) {
            $obsSalida = $observacion ? 'Transferencia salida: ' . $observacion : 'Transferencia salida';
            $obsEntrada = $observacion ? 'Transferencia entrada: ' . $observacion : 'Transferencia entrada';

            $stockOrigen = StockAlmacen::query()
                ->where('producto_id', $productoId)
                ->where('almacen_id', $almacenOrigenId)
                ->lockForUpdate()
                ->first();

            $costoPromedioOrigen = $this->resolverCostoUnitario($productoId, $almacenOrigenId, $stockOrigen, true);

            $this->salidaStock(
                $productoId,
                $almacenOrigenId,
                $cantidad,
                'TRANSFERENCIA',
                'transferencia',
                $transferenciaId,
                $loteId,
                $obsSalida
            );

            $this->entradaStock(
                $productoId,
                $almacenDestinoId,
                $cantidad,
                $costoPromedioOrigen,
                'TRANSFERENCIA',
                'transferencia',
                $transferenciaId,
                null,
                $obsEntrada
            );
        });
    }

    public function revertirCompraConfirmada(int $compraId, ?string $observacion = null): void
    {
        $movimientos = Kardex::where('documento_tipo', 'compra')
            ->where('documento_id', $compraId)
            ->whereIn('tipo', ['IN', 'DEVOLUCION_VENTA'])
            ->orderByDesc('id')
            ->get();

        foreach ($movimientos as $mov) {
            $cantidad = abs((float) $mov->cantidad);
            if ($cantidad <= 0) {
                continue;
            }

        $this->salidaStock(
            (int) $mov->producto_id,
            (int) $mov->almacen_id,
            $cantidad,
            'DEVOLUCION_COMPRA',
            'compra_anulacion',
            $compraId,
            $mov->lote_id ? (int) $mov->lote_id : null,
            $observacion ?? 'Reversa por anulacion de compra'
        );
        }
    }

    public function revertirVentaConfirmada(int $ventaId, ?string $observacion = null): void
    {
        $movimientos = Kardex::where('documento_tipo', 'venta')
            ->where('documento_id', $ventaId)
            ->whereIn('tipo', ['OUT'])
            ->orderByDesc('id')
            ->get();

        foreach ($movimientos as $mov) {
            $cantidad = abs((float) $mov->cantidad);
            if ($cantidad <= 0) {
                continue;
            }

            $this->entradaStock(
                (int) $mov->producto_id,
                (int) $mov->almacen_id,
                $cantidad,
                (float) $mov->costo_unitario,
                'DEVOLUCION_VENTA',
                'venta_anulacion',
                $ventaId,
                $mov->lote_id ? (int) $mov->lote_id : null,
                $observacion ?? 'Reversa por anulacion de venta'
            );
        }
    }

    public function productosBajoStockMinimo(): Collection
    {
        return Producto::with(['stockAlmacenes.almacen', 'categoria'])
            ->whereHas('stockAlmacenes', function ($q) {
                $q->whereRaw('stock_actual <= (SELECT stock_minimo FROM productos WHERE productos.id = stock_almacenes.producto_id)');
            })
            ->where('estado', 'activo')
            ->get();
    }

    public function lotesPorVencer(int $dias = 30): Collection
    {
        $desde = now()->startOfDay()->toDateString();
        $hasta = now()->addDays($dias)->endOfDay()->toDateString();

        return Lote::with(['producto', 'almacen'])
            ->whereDate('fecha_vencimiento', '<=', $hasta)
            ->whereDate('fecha_vencimiento', '>=', $desde)
            ->where('stock_disponible', '>', 0)
            ->orderBy('fecha_vencimiento')
            ->get();
    }

    public function costoUnitarioSalida(int $productoId, int $almacenId): float
    {
        $stock = StockAlmacen::query()
            ->where('producto_id', $productoId)
            ->where('almacen_id', $almacenId)
            ->lockForUpdate()
            ->first();

        return $this->resolverCostoUnitario($productoId, $almacenId, $stock, true);
    }

    private function resolverCostoUnitario(
        int $productoId,
        int $almacenId,
        ?StockAlmacen $stock = null,
        bool $persistir = false
    ): float {
        $costoPromedio = (float) ($stock?->costo_promedio ?? 0);
        if ($costoPromedio > 0) {
            return $costoPromedio;
        }

        $costoCompra = (float) (DetalleCompra::query()
            ->join('compras', 'compras.id', '=', 'detalle_compras.compra_id')
            ->where('detalle_compras.producto_id', $productoId)
            ->where('compras.estado', 'confirmada')
            ->where('compras.almacen_id', $almacenId)
            ->orderByDesc('compras.fecha')
            ->orderByDesc('compras.id')
            ->orderByDesc('detalle_compras.id')
            ->value('detalle_compras.costo_unitario') ?? 0);

        if ($costoCompra <= 0) {
            $costoCompra = (float) (Producto::query()->whereKey($productoId)->value('precio_compra') ?? 0);
        }

        if ($persistir && $stock && $costoCompra > 0 && (float) $stock->costo_promedio <= 0) {
            $stock->update(['costo_promedio' => $costoCompra]);
        }

        return max(0, $costoCompra);
    }
}
