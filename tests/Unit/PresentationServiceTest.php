<?php

namespace Tests\Unit;

use App\Models\Inventario\Producto;
use App\Models\Inventario\ProductoPresentacion;
use App\Services\PresentationService;
use PHPUnit\Framework\TestCase;

class PresentationServiceTest extends TestCase
{
    public function test_normalize_purchase_line_uses_a_single_base_unit_cost(): void
    {
        $producto = new Producto();
        $presentacion = new ProductoPresentacion();
        $presentacion->forceFill([
            'id' => 9,
            'codigo' => 'caja',
            'nombre' => 'Caja',
            'factor_unidades' => 12,
            'es_base' => false,
            'activo' => true,
        ]);

        $producto->setRelation('presentaciones', collect([
            $presentacion,
        ]));

        $linea = (new PresentationService())->normalizePurchaseLine($producto, 9, 2, 2);

        $this->assertSame(9, $linea['presentacion_id']);
        $this->assertSame(12.0, $linea['factor_presentacion']);
        $this->assertSame(24.0, $linea['cantidad']);
        $this->assertSame(2.0, $linea['cantidad_presentacion']);
        $this->assertSame(2.0, $linea['costo_unitario']);
        $this->assertSame(48.0, $linea['subtotal']);
    }
}
