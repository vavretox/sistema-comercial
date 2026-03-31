<?php

namespace App\Services;

use App\Models\Inventario\Producto;
use App\Models\Inventario\StockAlmacen;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Venta;
use App\Support\ResolvesActorId;

class VentaService
{
    use ResolvesActorId;

    public function __construct(
        private readonly StockService $stockService,
        private readonly AccountingService $accountingService,
        private readonly CajaService $cajaService,
    ) {
    }

    public function normalizarItems(array $items): array
    {
        return collect($items)
            ->filter(fn ($item) => filled(data_get($item, 'producto_id')))
            ->map(function ($item) {
                $item['descuento'] = $item['descuento'] ?? 0;
                $item['es_bonificacion'] = filter_var($item['es_bonificacion'] ?? false, FILTER_VALIDATE_BOOLEAN);

                return $item;
            })
            ->values()
            ->all();
    }

    public function prepararDocumento(
        array $items,
        float $descuentoDocumento,
        float $impuestoPorcentaje,
        string $tipo
    ): array {
        $subtotal = 0.0;
        $lineas = [];

        foreach ($items as $item) {
            $cantidadPresentacion = (float) $item['cantidad'];
            $factorPresentacion = max(0.0001, (float) ($item['factor_presentacion'] ?? 1));
            $cantidadBase = round($cantidadPresentacion * $factorPresentacion, 4);
            $esBonificacion = filter_var($item['es_bonificacion'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $precioPresentacion = $esBonificacion ? 0.0 : (float) $item['precio_unitario'];
            $precioBase = $factorPresentacion > 0 ? round($precioPresentacion / $factorPresentacion, 4) : 0.0;
            $descuentoLinea = $esBonificacion ? 0.0 : (float) ($item['descuento'] ?? 0);
            $subtotalLinea = max(0, round(($cantidadPresentacion * $precioPresentacion) - $descuentoLinea, 2));

            $subtotal += $subtotalLinea;
            $lineas[] = [
                'producto_id' => (int) $item['producto_id'],
                'presentacion_id' => data_get($item, 'presentacion_id'),
                'presentacion_codigo' => data_get($item, 'presentacion_codigo'),
                'presentacion_nombre' => data_get($item, 'presentacion_nombre'),
                'factor_presentacion' => $factorPresentacion,
                'cantidad' => $cantidadBase,
                'cantidad_presentacion' => $cantidadPresentacion,
                'precio_unitario' => $precioBase,
                'precio_unitario_presentacion' => $precioPresentacion,
                'descuento' => $descuentoLinea,
                'subtotal' => $subtotalLinea,
                'es_bonificacion' => $esBonificacion,
            ];
        }

        $base = max(0, $subtotal - $descuentoDocumento);
        $impuesto = round($base * (max(0, min(100, $impuestoPorcentaje)) / 100), 2);
        $total = round($base + $impuesto, 2);

        return [
            'lineas' => $lineas,
            'subtotal' => $subtotal,
            'descuento' => $descuentoDocumento,
            'impuesto' => $impuesto,
            'total' => $total,
            'monto_pagado' => $tipo === 'contado' ? $total : 0.0,
            'saldo' => $tipo === 'contado' ? 0.0 : $total,
        ];
    }

    public function confirmarVenta(Venta $venta, string $detalleMovimiento): void
    {
        $venta->loadMissing('detalles');
        $this->assertStockDisponibleParaVenta($venta);
        $costoTotal = 0.0;

        foreach ($venta->detalles as $detalle) {
            $costoUnitario = $this->stockService->costoUnitarioSalida(
                (int) $detalle->producto_id,
                (int) $venta->almacen_id
            );

            $costoLinea = round((float) $detalle->cantidad * $costoUnitario, 2);
            $costoTotal += $costoLinea;

            $detalle->update([
                'costo_unitario_historico' => $costoUnitario,
                'costo_total_historico' => $costoLinea,
            ]);

            $cantidadPresentacion = (float) ($detalle->cantidad_presentacion ?: $detalle->cantidad);
            $factorPresentacion = max(0.0001, (float) ($detalle->factor_presentacion ?: 1));
            $presentacionNombre = trim((string) ($detalle->presentacion_nombre ?: $detalle->presentacion_codigo ?: 'UND'));
            $observacion = sprintf(
                '%s | %s %s (factor %.4f => %.4f und base)',
                $detalleMovimiento,
                number_format($cantidadPresentacion, 4, '.', ''),
                $presentacionNombre,
                $factorPresentacion,
                (float) $detalle->cantidad
            );
            if ($detalle->es_bonificacion) {
                $observacion .= ' | bonificada';
            }

            $this->stockService->salidaStock(
                (int) $detalle->producto_id,
                (int) $venta->almacen_id,
                (float) $detalle->cantidad,
                'OUT',
                'venta',
                (int) $venta->id,
                null,
                $observacion
            );
        }

        $venta->update(['estado' => 'confirmada']);

        $this->accountingService->asientoVenta(
            (int) $venta->id,
            (float) $venta->subtotal,
            (float) $venta->descuento,
            (float) $venta->impuesto,
            (float) $venta->total,
            (float) round($costoTotal, 2),
            $venta->tipo === 'contado'
        );

        if ($venta->tipo === 'contado') {
            $this->registrarIngresoCajaVentaContado($venta);
        }
    }

    public function guardarBorrador(
        ?Venta $venta,
        array $payload,
        array $lineas,
        array $createAttributes = [],
        array $freshRelations = ['cliente', 'almacen', 'detalles.producto']
    ): Venta {
        if ($venta) {
            $venta->update($payload);
            $venta->detalles()->delete();
        } else {
            $venta = Venta::create($payload + $createAttributes);
        }

        $venta->detalles()->createMany($lineas);

        return $venta->fresh($freshRelations);
    }

    public function buildResumenCreditoCliente(Cliente $cliente, float $saldoNuevo, ?int $ventaIgnoradaId = null): array
    {
        $deudaVentas = (float) Venta::query()
            ->where('cliente_id', $cliente->id)
            ->where('estado', 'confirmada')
            ->where('saldo', '>', 0)
            ->when($ventaIgnoradaId !== null, fn ($query) => $query->where('id', '!=', $ventaIgnoradaId))
            ->sum('saldo');

        $deudaManual = (float) ($cliente->deuda_manual ?? 0);
        $deudaActual = $deudaVentas + $deudaManual;
        $limite = (float) ($cliente->limite_credito ?? 0);
        $sinLimite = (bool) ($cliente->credito_sin_limite ?? false);

        return [
            'deuda_actual' => $deudaActual,
            'limite' => $limite,
            'sin_limite' => $sinLimite,
            'deuda_proyectada' => $deudaActual + $saldoNuevo,
        ];
    }

    public function assertCreditoDisponible(array $resumenCredito, string $prefix): void
    {
        if ((bool) ($resumenCredito['sin_limite'] ?? false)) {
            return;
        }

        if ((float) $resumenCredito['limite'] <= 0) {
            throw new \RuntimeException('Este cliente no tiene limite de credito habilitado.');
        }

        if ((float) $resumenCredito['deuda_proyectada'] > (float) $resumenCredito['limite']) {
            throw new \RuntimeException($prefix . ' Deuda actual: Bs '
                . number_format((float) $resumenCredito['deuda_actual'], 2)
                . ', limite: Bs ' . number_format((float) $resumenCredito['limite'], 2)
                . ', deuda proyectada: Bs ' . number_format((float) $resumenCredito['deuda_proyectada'], 2) . '.');
        }
    }

    public function clienteBloqueadoPorCredito(Cliente $cliente): bool
    {
        if ((bool) ($cliente->credito_sin_limite ?? false)) {
            return false;
        }

        $limiteCredito = (float) ($cliente->limite_credito ?? 0);
        if ($limiteCredito <= 0) {
            return false;
        }

        $deudaVentas = (float) Venta::query()
            ->where('cliente_id', $cliente->id)
            ->where('estado', 'confirmada')
            ->where('saldo', '>', 0)
            ->sum('saldo');

        $deudaTotal = $deudaVentas + (float) ($cliente->deuda_manual ?? 0);

        return $deudaTotal >= $limiteCredito;
    }

    private function assertStockDisponibleParaVenta(Venta $venta): void
    {
        $puedeNegativo = auth()->user()?->can('inventario.stock-negativo');
        if ($puedeNegativo) {
            return;
        }

        $requeridoPorProducto = $venta->detalles
            ->groupBy('producto_id')
            ->map(fn ($rows) => (float) $rows->sum('cantidad'));

        if ($requeridoPorProducto->isEmpty()) {
            throw new \RuntimeException('No hay detalles para confirmar la venta.');
        }

        $productoIds = $requeridoPorProducto->keys()->map(fn ($id) => (int) $id)->all();
        $stockMap = StockAlmacen::query()
            ->where('almacen_id', (int) $venta->almacen_id)
            ->whereIn('producto_id', $productoIds)
            ->get(['producto_id', 'stock_actual'])
            ->keyBy('producto_id');
        $nombres = Producto::query()
            ->whereIn('id', $productoIds)
            ->pluck('nombre', 'id');

        $errores = [];
        foreach ($requeridoPorProducto as $productoId => $cantidadRequerida) {
            $stockActual = (float) ($stockMap->get($productoId)->stock_actual ?? 0);
            if ($stockActual + 0.0001 < (float) $cantidadRequerida) {
                $faltante = (float) $cantidadRequerida - $stockActual;
                $errores[] = sprintf(
                    '%s (disponible %.4f, requerido %.4f, faltante %.4f)',
                    (string) ($nombres->get((int) $productoId) ?? ('Producto #' . (int) $productoId)),
                    $stockActual,
                    (float) $cantidadRequerida,
                    $faltante
                );
            }
        }

        if ($errores !== []) {
            throw new \RuntimeException('Stock insuficiente para confirmar la venta: ' . implode('; ', $errores) . '.');
        }
    }

    private function registrarIngresoCajaVentaContado(Venta $venta): void
    {
        $actorId = $this->actorId();
        $caja = $this->cajaService->asegurarCajaAbiertaParaUsuario($actorId);

        if (! $caja) {
            throw new \RuntimeException('No se pudo abrir o localizar una caja para registrar la venta al contado.');
        }

        $this->cajaService->registrarMovimiento(
            $caja,
            'ingreso',
            (float) $venta->total,
            'Venta contado ' . (string) $venta->numero . ' | ' . strtoupper((string) ($venta->metodo_pago ?: 'EFECTIVO')),
            $actorId
        );

        $venta->update([
            'caja_id' => (int) $caja->id,
        ]);
    }
}
