<?php

namespace Tests\Feature;

use App\Models\Compras\Compra;
use App\Models\Compras\Proveedor;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Categoria;
use App\Models\Contabilidad\Asiento;
use App\Models\Inventario\Producto;
use App\Models\Inventario\ProductoPresentacion;
use App\Models\Inventario\StockAlmacen;
use App\Models\Inventario\UnidadMedida;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Tests\Concerns\BuildsOperationalTestData;

class CompraFlowTest extends TestCase
{
    use DatabaseTransactions;
    use BuildsOperationalTestData;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createAdminUser('Admin Compra', 'admin.compra@example.com');
        $this->seedBasicAccountingAccounts();

        $this->actingAs($this->user);
    }

    public function test_crea_compra_borrador_y_luego_confirma_ingresando_stock(): void
    {
        [$proveedor, $almacen, $producto, $presentacion] = $this->crearEscenarioCompra();

        $create = $this->post(route('compras.compras.store'), [
            'proveedor_id' => (int) $proveedor->id,
            'almacen_id' => (int) $almacen->id,
            'fecha' => now()->toDateString(),
            'estado' => 'borrador',
            'items' => [[
                'producto_id' => (int) $producto->id,
                'presentacion_id' => (int) $presentacion->id,
                'cantidad' => 3,
                'costo_unitario' => 4,
            ]],
        ]);

        $create->assertRedirect();

        $compra = Compra::query()->latest('id')->firstOrFail();
        $this->assertSame('borrador', (string) $compra->estado);
        $this->assertSame(12.00, round((float) $compra->total, 2));

        $confirm = $this->post(route('compras.compras.confirmar', $compra));
        $confirm->assertRedirect();

        $compra->refresh();
        $this->assertSame('confirmada', (string) $compra->estado);

        $stock = StockAlmacen::query()
            ->where('producto_id', (int) $producto->id)
            ->where('almacen_id', (int) $almacen->id)
            ->firstOrFail();

        $this->assertSame(3.00, round((float) $stock->stock_actual, 2));
        $this->assertSame(4.00, round((float) $stock->costo_promedio, 2));
        $this->assertDatabaseHas('detalle_compras', [
            'compra_id' => (int) $compra->id,
            'producto_id' => (int) $producto->id,
            'cantidad' => 3.0000,
            'subtotal' => 12.00,
        ]);
        $this->assertDatabaseHas('asientos', [
            'referencia_tipo' => 'compra',
            'referencia_id' => (int) $compra->id,
            'tipo' => 'compra',
        ]);
        $this->assertGreaterThan(
            0,
            Asiento::query()->where('referencia_tipo', 'compra')->where('referencia_id', (int) $compra->id)->count()
        );
    }

    private function crearEscenarioCompra(): array
    {
        $proveedor = Proveedor::query()->create([
            'nombre' => 'PROVEEDOR COMPRA',
            'estado' => 'activo',
        ]);

        $categoria = Categoria::query()->create([
            'nombre' => 'Categoria Compra Test',
            'slug' => 'categoria-compra-test-' . uniqid(),
            'activo' => true,
        ]);

        $unidad = UnidadMedida::query()->create([
            'nombre' => 'Unidad Compra',
            'abreviatura' => 'UC' . random_int(100, 999),
        ]);

        $almacen = Almacen::query()->create([
            'nombre' => 'Almacen Compra Test',
            'codigo' => 'ACT-' . random_int(1000, 9999),
            'activo' => true,
        ]);

        $producto = Producto::query()->create([
            'codigo' => 'PCT-' . uniqid(),
            'nombre' => 'PRODUCTO COMPRA',
            'categoria_id' => (int) $categoria->id,
            'unidad_medida_id' => (int) $unidad->id,
            'precio_compra' => 0,
            'precio_venta_minorista' => 0,
            'precio_venta_mayorista' => 0,
            'margen_porcentaje' => 0,
            'impuesto_porcentaje' => 0,
            'stock_minimo' => 0,
            'stock_maximo' => 9999,
            'control_lote' => false,
            'control_vencimiento' => false,
            'estado' => 'activo',
            'created_by' => (int) $this->user->id,
        ]);

        $presentacion = ProductoPresentacion::query()->create([
            'producto_id' => (int) $producto->id,
            'codigo' => 'UND',
            'nombre' => 'UND',
            'factor_unidades' => 1,
            'precio_venta_referencia' => 0,
            'es_base' => true,
            'activo' => true,
        ]);

        return [$proveedor, $almacen, $producto, $presentacion];
    }
}
