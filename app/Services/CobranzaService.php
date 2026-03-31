<?php

namespace App\Services;

use App\Models\Caja\MovimientoCaja;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Cobranza;
use App\Models\Ventas\Venta;
use App\Support\ResolvesActorId;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CobranzaService
{
    use ResolvesActorId;

    public function __construct(
        private readonly CajaService $cajaService,
    ) {
    }

    public function assertCuentaCobroRequerida(array $data): void
    {
        $metodo = trim((string) ($data['metodo'] ?? ''));
        $cuentaCobroId = (int) ($data['cuenta_cobro_id'] ?? 0);

        if (in_array($metodo, ['QR', 'TRANSFERENCIA', 'DEPOSITO'], true) && $cuentaCobroId <= 0) {
            throw new RuntimeException('Cuando el cobro es por QR, transferencia o deposito debes indicar la cuenta de destino.');
        }
    }

    public function registrarCobranzaVenta(Venta $venta, array $data, float $monto): ?string
    {
        if ($venta->estado !== 'confirmada') {
            throw new RuntimeException('Solo se pueden registrar cobranzas en ventas confirmadas.');
        }

        if ((float) $venta->saldo <= 0) {
            throw new RuntimeException('Esta venta ya no tiene saldo pendiente.');
        }

        $this->assertCuentaCobroRequerida($data);

        $monto = round($monto, 2);
        $saldoActual = round((float) $venta->saldo, 2);
        if ($monto > $saldoActual) {
            throw new RuntimeException('El monto del cobro no puede superar el saldo pendiente de Bs ' . number_format($saldoActual, 2) . '.');
        }

        return DB::transaction(function () use ($venta, $data, $monto) {
            $ventaActual = Venta::query()
                ->whereKey($venta->id)
                ->lockForUpdate()
                ->first();

            if (! $ventaActual || $ventaActual->estado !== 'confirmada') {
                throw new RuntimeException('La venta ya no esta disponible para cobranza.');
            }

            $saldoVigente = round((float) $ventaActual->saldo, 2);
            if ($saldoVigente <= 0) {
                throw new RuntimeException('Esta venta ya no tiene saldo pendiente.');
            }

            if ($monto > $saldoVigente) {
                throw new RuntimeException('El monto del cobro no puede superar el saldo pendiente de Bs ' . number_format($saldoVigente, 2) . '.');
            }

            $this->aplicarCobranzaVenta($ventaActual, $data, $monto);

            return $this->registrarIngresoCaja($monto, 'Cobranza venta ' . $ventaActual->numero);
        });
    }

    public function registrarCobranzaCliente(Cliente $cliente, array $data, array $ventaIds, array $montosPorVenta): array
    {
        $this->assertCuentaCobroRequerida($data);

        if ($ventaIds === []) {
            throw new RuntimeException('Debes indicar las ventas del cliente a las que se aplicara el cobro.');
        }

        return DB::transaction(function () use ($cliente, $data, $ventaIds, $montosPorVenta) {
            $ventasAplicadas = 0;
            $montoTotal = 0.0;

            $ventas = Venta::query()
                ->whereIn('id', $ventaIds)
                ->where('cliente_id', $cliente->id)
                ->where('tipo', 'credito')
                ->where('estado', 'confirmada')
                ->where('saldo', '>', 0)
                ->orderBy('fecha')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($ventas->isEmpty()) {
                throw new RuntimeException('El cliente no tiene ventas pendientes disponibles para cobrar con ese filtro.');
            }

            foreach ($ventas as $venta) {
                $saldoVigente = round((float) $venta->saldo, 2);
                $montoAplicado = round((float) ($montosPorVenta[(int) $venta->id] ?? 0), 2);

                if ($saldoVigente <= 0 || $montoAplicado <= 0) {
                    continue;
                }

                if ($montoAplicado > $saldoVigente) {
                    throw new RuntimeException('El monto asignado a la venta ' . $venta->numero . ' no puede superar su saldo pendiente de Bs ' . number_format($saldoVigente, 2) . '.');
                }

                $this->aplicarCobranzaVenta($venta, $data, $montoAplicado);
                $ventasAplicadas++;
                $montoTotal = round($montoTotal + $montoAplicado, 2);
            }

            if ($ventasAplicadas === 0 || $montoTotal <= 0) {
                throw new RuntimeException('Debes indicar un monto mayor a cero en al menos una venta seleccionada.');
            }

            return [
                'ventas_aplicadas' => $ventasAplicadas,
                'monto_total' => $montoTotal,
                'caja_nombre' => $this->registrarIngresoCaja(
                    $montoTotal,
                    'Cobranza cliente ' . ($cliente->nombre ?: ('#' . $cliente->id)) . ' (' . $ventasAplicadas . ' ventas)'
                ),
            ];
        });
    }

    public function aplicarCobranzaVenta(Venta $venta, array $data, float $monto): void
    {
        $montoAplicado = round($monto, 2);
        $saldoVigente = round((float) $venta->saldo, 2);

        Cobranza::create([
            'venta_id' => $venta->id,
            'fecha' => $data['fecha'],
            'monto' => $montoAplicado,
            'metodo' => trim((string) ($data['metodo'] ?? '')) ?: null,
            'cuenta_cobro_id' => (int) ($data['cuenta_cobro_id'] ?? 0) > 0 ? (int) $data['cuenta_cobro_id'] : null,
            'observacion' => trim((string) ($data['observacion'] ?? '')) ?: null,
        ]);

        $venta->update([
            'monto_pagado' => round((float) $venta->monto_pagado + $montoAplicado, 2),
            'saldo' => round($saldoVigente - $montoAplicado, 2),
        ]);
    }

    public function registrarIngresoCaja(float $monto, string $concepto): ?string
    {
        $actorId = $this->actorId();

        $caja = $this->cajaService->asegurarCajaAbiertaParaUsuario($actorId);

        if (! $caja) {
            return null;
        }

        MovimientoCaja::create([
            'caja_id' => $caja->id,
            'tipo' => 'ingreso',
            'monto' => round($monto, 2),
            'concepto' => $concepto,
            'created_by' => $actorId,
        ]);

        $caja->update([
            'saldo_actual' => round((float) $caja->saldo_actual + $monto, 2),
        ]);

        return (string) $caja->nombre;
    }
}
