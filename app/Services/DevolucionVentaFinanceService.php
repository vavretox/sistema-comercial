<?php

namespace App\Services;

class DevolucionVentaFinanceService
{
    public function aplicarAjuste(float $totalActual, float $montoPagado, float $saldoAjuste, string $tipoVenta): array
    {
        $totalActual = round($totalActual, 2);
        $montoPagado = round($montoPagado, 2);
        $saldoAjuste = round($saldoAjuste, 2);
        $totalNuevo = round($totalActual - $saldoAjuste, 2);

        if ($totalNuevo < 0) {
            throw new \RuntimeException('El ajuste financiero excede el total de la venta.');
        }

        if ($tipoVenta === 'credito' && $totalNuevo + 0.0001 < $montoPagado) {
            throw new \RuntimeException(
                'El ajuste deja la venta por debajo de lo ya cobrado. '
                . 'Primero debes gestionar nota de credito/reembolso de cobranzas.'
            );
        }

        if ($tipoVenta === 'credito') {
            return [
                'total' => $totalNuevo,
                'monto_pagado' => $montoPagado,
                'saldo' => round($totalNuevo - $montoPagado, 2),
            ];
        }

        return [
            'total' => $totalNuevo,
            'monto_pagado' => $totalNuevo,
            'saldo' => 0.0,
        ];
    }

    public function revertirAjuste(float $totalActual, float $montoPagado, float $saldoAjuste, string $tipoVenta): array
    {
        $totalActual = round($totalActual, 2);
        $montoPagado = round($montoPagado, 2);
        $saldoAjuste = round($saldoAjuste, 2);
        $totalNuevo = round($totalActual + $saldoAjuste, 2);

        if ($totalNuevo < 0) {
            throw new \RuntimeException('La reversa financiera genero total negativo.');
        }

        if ($tipoVenta === 'credito') {
            return [
                'total' => $totalNuevo,
                'monto_pagado' => $montoPagado,
                'saldo' => round($totalNuevo - $montoPagado, 2),
            ];
        }

        return [
            'total' => $totalNuevo,
            'monto_pagado' => $totalNuevo,
            'saldo' => 0.0,
        ];
    }
}

