<?php

namespace Tests\Unit;

use App\Models\Inventario\Producto;
use Tests\TestCase;

class ProductoCodigoConsistencyTest extends TestCase
{
    public function test_asignar_codigo_normaliza_a_mayusculas_y_trim(): void
    {
        $producto = new Producto();

        $producto->codigo = ' ab-01 ';

        $this->assertSame('AB-01', $producto->codigo);
    }

    public function test_asignar_codigo_reemplaza_el_valor_previo(): void
    {
        $producto = new Producto();

        $producto->codigo = ' ab-01 ';
        $producto->codigo = ' cd-77 ';

        $this->assertSame('CD-77', $producto->codigo);
    }
}
