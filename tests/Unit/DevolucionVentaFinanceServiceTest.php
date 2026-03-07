<?php

namespace Tests\Unit;

use App\Services\DevolucionVentaFinanceService;
use PHPUnit\Framework\TestCase;

class DevolucionVentaFinanceServiceTest extends TestCase
{
    private DevolucionVentaFinanceService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new DevolucionVentaFinanceService();
    }

    public function test_aplicar_ajuste_credito_recalcula_saldo(): void
    {
        $payload = $this->service->aplicarAjuste(100, 40, 15, 'credito');

        $this->assertSame(85.0, $payload['total']);
        $this->assertSame(40.0, $payload['monto_pagado']);
        $this->assertSame(45.0, $payload['saldo']);
    }

    public function test_aplicar_ajuste_credito_falla_si_queda_menor_a_lo_cobrado(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('por debajo de lo ya cobrado');

        $this->service->aplicarAjuste(100, 80, 30, 'credito');
    }

    public function test_aplicar_ajuste_contado_mantiene_saldo_en_cero(): void
    {
        $payload = $this->service->aplicarAjuste(100, 100, 20, 'contado');

        $this->assertSame(80.0, $payload['total']);
        $this->assertSame(80.0, $payload['monto_pagado']);
        $this->assertSame(0.0, $payload['saldo']);
    }

    public function test_revertir_ajuste_credito_restituye_total_y_saldo(): void
    {
        $payload = $this->service->revertirAjuste(85, 40, 15, 'credito');

        $this->assertSame(100.0, $payload['total']);
        $this->assertSame(40.0, $payload['monto_pagado']);
        $this->assertSame(60.0, $payload['saldo']);
    }
}

