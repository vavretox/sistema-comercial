<?php

namespace Tests\Feature;

use App\Models\Inventario\Almacen;
use App\Models\Inventario\Categoria;
use App\Models\Inventario\Producto;
use App\Models\Inventario\ProductoPresentacion;
use App\Models\Inventario\StockAlmacen;
use App\Models\Inventario\UnidadMedida;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\CuentaCobro;
use App\Models\Ventas\Venta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\Concerns\BuildsOperationalTestData;
use Tests\TestCase;

class RutaMovilVentaFlowTest extends TestCase
{
    use DatabaseTransactions;
    use BuildsOperationalTestData;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createAdminUser('Admin Ruta', 'admin.ruta@example.com');
        $this->seedBasicAccountingAccounts();
        $this->actingAs($this->admin);
    }

    public function test_venta_ruta_contado_guarda_metodo_pago_y_cuenta(): void
    {
        [$cliente, $almacen, $producto, $presentacion] = $this->crearEscenarioRuta();

        $cuenta = CuentaCobro::query()->create([
            'nombre' => 'QR PRINCIPAL',
            'detalle' => 'Cuenta QR de pruebas',
            'activo' => true,
        ]);

        $response = $this
            ->withSession([
                'ruta_movil.checkin' => [
                    'cliente_id' => (int) $cliente->id,
                    'lat' => '-16.5000',
                    'lng' => '-68.1500',
                    'fecha' => now()->toDateTimeString(),
                ],
            ])
            ->post(route('ventas.ruta.store', $cliente), [
                'almacen_id' => (int) $almacen->id,
                'fecha' => now()->toDateString(),
                'tipo' => 'contado',
                'metodo_pago' => 'QR',
                'cuenta_cobro_id' => (int) $cuenta->id,
                'submit_mode' => 'confirm',
                'descuento' => 0,
                'impuesto_porcentaje' => 13,
                'items' => [[
                    'producto_id' => (int) $producto->id,
                    'presentacion_id' => (int) $presentacion->id,
                    'cantidad' => 1,
                    'precio_unitario' => 15,
                    'descuento' => 0,
                ]],
            ]);

        $response->assertRedirect();

        $venta = Venta::query()
            ->where('cliente_id', (int) $cliente->id)
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('confirmada', (string) $venta->estado);
        $this->assertSame('QR', (string) $venta->metodo_pago);
        $this->assertSame((int) $cuenta->id, (int) $venta->cuenta_cobro_id);
        $this->assertNotNull($venta->caja_id);
        $this->assertDatabaseHas('movimientos_caja', [
            'caja_id' => (int) $venta->caja_id,
            'tipo' => 'ingreso',
        ]);
    }

    private function crearEscenarioRuta(): array
    {
        $categoria = Categoria::query()->create([
            'nombre' => 'Categoria Ruta Test',
            'slug' => 'categoria-ruta-test-' . uniqid(),
            'activo' => true,
        ]);

        $unidad = UnidadMedida::query()->create([
            'nombre' => 'Unidad Ruta',
            'abreviatura' => 'UR' . random_int(100, 999),
        ]);

        $almacen = Almacen::query()->create([
            'nombre' => 'Almacen Ruta Test',
            'codigo' => 'ART-' . random_int(1000, 9999),
            'activo' => true,
        ]);

        $cliente = Cliente::query()->create([
            'nombre' => 'CLIENTE RUTA',
            'first_name' => 'CLIENTE',
            'last_name' => 'RUTA',
            'tipo_cliente' => 'MINORISTA',
            'estado' => 'activo',
            'limite_credito' => 500,
            'deuda_manual' => 0,
        ]);

        $producto = Producto::query()->create([
            'codigo' => 'PRT-' . uniqid(),
            'nombre' => 'PRODUCTO RUTA',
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
            'created_by' => (int) $this->admin->id,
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
