<?php

namespace Tests\Unit;

use App\Services\AccountingService;
use App\Services\CajaService;
use App\Services\StockService;
use App\Services\VentaService;
use PHPUnit\Framework\TestCase;

class VentaServiceTest extends TestCase
{
    private VentaService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new VentaService(
            $this->createMock(StockService::class),
            $this->createMock(AccountingService::class),
            $this->createMock(CajaService::class),
        );
    }

    public function test_normalizar_items_filtra_vacios_y_convierte_bonificacion(): void
    {
        $items = $this->service->normalizarItems([
            [
                'producto_id' => 10,
                'cantidad' => 2,
                'precio_unitario' => 15,
                'es_bonificacion' => '1',
            ],
            [
                'producto_id' => '',
                'cantidad' => 1,
                'precio_unitario' => 20,
            ],
        ]);

        $this->assertCount(1, $items);
        $this->assertSame(10, $items[0]['producto_id']);
        $this->assertTrue($items[0]['es_bonificacion']);
        $this->assertSame(0, $items[0]['descuento']);
    }

    public function test_preparar_documento_omite_precio_y_descuento_en_bonificaciones(): void
    {
        $documento = $this->service->prepararDocumento([
            [
                'producto_id' => 1,
                'cantidad' => 2,
                'precio_unitario' => 10,
                'descuento' => 1,
                'es_bonificacion' => false,
            ],
            [
                'producto_id' => 2,
                'cantidad' => 3,
                'precio_unitario' => 99,
                'descuento' => 50,
                'es_bonificacion' => true,
            ],
        ], 2, 13, 'credito');

        $this->assertCount(2, $documento['lineas']);
        $this->assertSame(19.0, $documento['lineas'][0]['subtotal']);
        $this->assertSame(0.0, $documento['lineas'][1]['precio_unitario']);
        $this->assertSame(0.0, $documento['lineas'][1]['descuento']);
        $this->assertEquals(0.0, $documento['lineas'][1]['subtotal']);
        $this->assertSame(19.0, $documento['subtotal']);
        $this->assertSame(2.21, $documento['impuesto']);
        $this->assertSame(19.21, $documento['total']);
        $this->assertSame(0.0, $documento['monto_pagado']);
        $this->assertSame(19.21, $documento['saldo']);
    }

    public function test_assert_credito_disponible_permite_cliente_sin_limite(): void
    {
        $this->service->assertCreditoDisponible([
            'deuda_actual' => 500,
            'limite' => 0,
            'sin_limite' => true,
            'deuda_proyectada' => 5000,
        ], 'No deberia fallar.');

        $this->assertTrue(true);
    }
}
