<?php

namespace Tests\Feature;

use App\Models\Inventario\Almacen;
use App\Models\Inventario\Categoria;
use App\Models\Contabilidad\Asiento;
use App\Models\Inventario\Producto;
use App\Models\Inventario\ProductoPresentacion;
use App\Models\Inventario\StockAlmacen;
use App\Models\Inventario\UnidadMedida;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Venta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Tests\Concerns\BuildsOperationalTestData;

class VentaFlowTest extends TestCase
{
    use DatabaseTransactions;
    use BuildsOperationalTestData;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createAdminUser('Admin Venta', 'admin.venta@example.com');
        $this->seedBasicAccountingAccounts();

        $this->actingAs($this->user);
    }

    public function test_crea_venta_borrador_y_luego_confirma_descontando_stock(): void
    {
        [$cliente, $almacen, $producto, $presentacion] = $this->crearEscenarioVenta();

        $create = $this->post(route('ventas.ventas.store'), [
            'cliente_id' => (int) $cliente->id,
            'almacen_id' => (int) $almacen->id,
            'fecha' => now()->toDateString(),
            'tipo' => 'contado',
            'descuento' => 0,
            'items' => [[
                'producto_id' => (int) $producto->id,
                'presentacion_id' => (int) $presentacion->id,
                'cantidad' => 2,
                'precio_unitario' => 15,
                'descuento' => 0,
            ]],
        ]);

        $create->assertRedirect();

        $venta = Venta::query()->latest('id')->firstOrFail();
        $this->assertSame('borrador', (string) $venta->estado);
        $this->assertSame(30.00, round((float) $venta->subtotal, 2));
        $this->assertSame(3.90, round((float) $venta->impuesto, 2));
        $this->assertSame(33.90, round((float) $venta->total, 2));

        $confirm = $this->post(route('ventas.ventas.confirmar', $venta));
        $confirm->assertRedirect();

        $venta->refresh();
        $stock = StockAlmacen::query()
            ->where('producto_id', (int) $producto->id)
            ->where('almacen_id', (int) $almacen->id)
            ->firstOrFail();

        $this->assertSame('confirmada', (string) $venta->estado);
        $this->assertSame(8.00, round((float) $stock->stock_actual, 2));
        $this->assertSame(5.00, round((float) $venta->detalles()->value('costo_unitario_historico'), 2));
        $this->assertDatabaseHas('detalle_ventas', [
            'venta_id' => (int) $venta->id,
            'producto_id' => (int) $producto->id,
            'cantidad' => 2.0000,
            'subtotal' => 30.00,
        ]);
        $this->assertDatabaseHas('asientos', [
            'referencia_tipo' => 'venta',
            'referencia_id' => (int) $venta->id,
            'tipo' => 'venta',
        ]);
        $this->assertGreaterThan(
            0,
            Asiento::query()->where('referencia_tipo', 'venta')->where('referencia_id', (int) $venta->id)->count()
        );
    }

    private function crearEscenarioVenta(): array
    {
        $categoria = Categoria::query()->create([
            'nombre' => 'Categoria Venta Test',
            'slug' => 'categoria-venta-test-' . uniqid(),
            'activo' => true,
        ]);

        $unidad = UnidadMedida::query()->create([
            'nombre' => 'Unidad Venta',
            'abreviatura' => 'UV' . random_int(100, 999),
        ]);

        $almacen = Almacen::query()->create([
            'nombre' => 'Almacen Venta Test',
            'codigo' => 'AVT-' . random_int(1000, 9999),
            'activo' => true,
        ]);

        $cliente = Cliente::query()->create([
            'nombre' => 'CLIENTE VENTA',
            'first_name' => 'CLIENTE',
            'last_name' => 'VENTA',
            'tipo_cliente' => 'MINORISTA',
            'estado' => 'activo',
            'limite_credito' => 500,
            'deuda_manual' => 0,
        ]);

        $producto = Producto::query()->create([
            'codigo' => 'PVT-' . uniqid(),
            'nombre' => 'PRODUCTO VENTA',
            'categoria_id' => (int) $categoria->id,
            'unidad_medida_id' => (int) $unidad->id,
            'precio_compra' => 5,
            'precio_venta_minorista' => 15,
            'precio_venta_mayorista' => 15,
            'margen_porcentaje' => 0,
            'impuesto_porcentaje' => 0,
            'stock_minimo' => 0,
            'stock_maximo' => 9999,
            'control_lote' => false,
            'control_vencimiento' => false,
            'estado' => 'activo',
            'created_by' => (int) $this->user->id,
        ]);

        $presentacion = ProductoPresentacion::query()
            ->where('producto_id', (int) $producto->id)
            ->where('es_base', true)
            ->firstOrFail();

        StockAlmacen::query()->create([
            'producto_id' => (int) $producto->id,
            'almacen_id' => (int) $almacen->id,
            'stock_actual' => 10,
            'stock_reservado' => 0,
            'costo_promedio' => 5,
        ]);

        return [$cliente, $almacen, $producto, $presentacion];
    }
}
