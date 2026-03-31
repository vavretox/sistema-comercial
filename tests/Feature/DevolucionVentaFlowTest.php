<?php

namespace Tests\Feature;

use App\Models\Caja\Caja;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Categoria;
use App\Models\Inventario\Producto;
use App\Models\Inventario\StockAlmacen;
use App\Models\Inventario\UnidadMedida;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Cobranza;
use App\Models\Ventas\DevolucionVenta;
use App\Models\Ventas\DetalleVenta;
use App\Models\Ventas\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class DevolucionVentaFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::query()->create([
            'name' => 'Admin Test',
            'email' => 'admin.test@example.com',
            'password' => Hash::make('secret'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        foreach ([
            'ventas.devoluciones.ver',
            'ventas.devoluciones.crear',
            'ventas.devoluciones.anular',
        ] as $permiso) {
            Permission::findOrCreate($permiso, 'web');
        }
        $this->user->givePermissionTo([
            'ventas.devoluciones.ver',
            'ventas.devoluciones.crear',
            'ventas.devoluciones.anular',
        ]);

        $this->actingAs($this->user);
    }

    public function test_credito_con_cobranza_no_permite_devolucion_que_deje_total_menor_a_lo_cobrado(): void
    {
        [$venta, $producto] = $this->crearVentaBase(
            tipo: 'credito',
            total: 100.00,
            montoPagado: 80.00,
            saldo: 20.00,
            precioUnitario: 10.00,
            cantidadVendida: 10.0
        );

        Cobranza::query()->create([
            'venta_id' => (int) $venta->id,
            'fecha' => now()->toDateString(),
            'monto' => 80.00,
            'metodo' => 'EFECTIVO',
            'observacion' => 'Cobro parcial previo',
        ]);

        $response = $this->post(route('ventas.devoluciones.store'), [
            'venta_id' => (int) $venta->id,
            'tipo' => 'devolucion',
            'fecha' => now()->toDateString(),
            'motivo' => 'Prueba bloqueo credito con cobro',
            'devueltos' => [
                ['producto_id' => (int) $producto->id, 'cantidad' => 3], // ajuste 30
            ],
            'cambios' => [],
        ]);

        $response->assertSessionHas('warning');
        $this->assertStringContainsString(
            'por debajo de lo ya cobrado',
            (string) session('warning')
        );

        $this->assertDatabaseMissing('devoluciones_venta', [
            'venta_id' => (int) $venta->id,
            'motivo' => 'Prueba bloqueo credito con cobro',
        ]);
    }

    public function test_usuario_con_menu_ventas_puede_abrir_indice_de_devoluciones_sin_permiso_especifico(): void
    {
        $usuario = User::query()->create([
            'name' => 'Ventas Menu',
            'email' => 'ventas.menu@example.com',
            'password' => Hash::make('secret'),
            'user_type' => 'VENDEDOR',
            'status' => 'activo',
            'menu_permissions' => ['ventas'],
            'force_password_change' => false,
        ]);

        $this->actingAs($usuario);

        $response = $this->get(route('ventas.devoluciones.index'));

        $response->assertOk();
    }

    public function test_contado_sin_caja_abierta_no_permite_devolucion_con_dinero_a_favor_cliente(): void
    {
        [$venta, $producto] = $this->crearVentaBase(
            tipo: 'contado',
            total: 100.00,
            montoPagado: 100.00,
            saldo: 0.00,
            precioUnitario: 10.00,
            cantidadVendida: 10.0
        );

        $response = $this->post(route('ventas.devoluciones.store'), [
            'venta_id' => (int) $venta->id,
            'tipo' => 'devolucion',
            'fecha' => now()->toDateString(),
            'motivo' => 'Prueba sin caja',
            'devueltos' => [
                ['producto_id' => (int) $producto->id, 'cantidad' => 2], // ajuste 20
            ],
            'cambios' => [],
        ]);

        $response->assertSessionHas('warning');
        $this->assertStringContainsString(
            'No hay caja abierta',
            (string) session('warning')
        );

        $this->assertDatabaseMissing('devoluciones_venta', [
            'venta_id' => (int) $venta->id,
            'motivo' => 'Prueba sin caja',
        ]);
    }

    public function test_anular_devolucion_revierte_venta_caja_y_contabilidad(): void
    {
        [$venta, $producto] = $this->crearVentaBase(
            tipo: 'contado',
            total: 100.00,
            montoPagado: 100.00,
            saldo: 0.00,
            precioUnitario: 10.00,
            cantidadVendida: 10.0
        );

        $caja = Caja::query()->create([
            'nombre' => 'Caja Test',
            'usuario_id' => (int) $this->user->id,
            'estado' => 'abierta',
            'abierta_at' => now(),
            'saldo_actual' => 500.00,
        ]);

        $create = $this->post(route('ventas.devoluciones.store'), [
            'venta_id' => (int) $venta->id,
            'tipo' => 'devolucion',
            'fecha' => now()->toDateString(),
            'motivo' => 'Devolucion para anular',
            'devueltos' => [
                ['producto_id' => (int) $producto->id, 'cantidad' => 2], // ajuste 20
            ],
            'cambios' => [],
        ]);
        $create->assertSessionHas('success');

        /** @var DevolucionVenta $devolucion */
        $devolucion = DevolucionVenta::query()->latest('id')->firstOrFail();
        $this->assertSame('activa', (string) $devolucion->estado);

        $venta->refresh();
        $caja->refresh();
        $this->assertSame(80.00, round((float) $venta->total, 2));
        $this->assertSame(80.00, round((float) $venta->monto_pagado, 2));
        $this->assertSame(0.00, round((float) $venta->saldo, 2));
        $this->assertSame(480.00, round((float) $caja->saldo_actual, 2));

        $destroy = $this->delete(route('ventas.devoluciones.destroy', $devolucion));
        $destroy->assertSessionHas('success');

        $devolucion->refresh();
        $venta->refresh();
        $caja->refresh();
        $this->assertSame('anulada', (string) $devolucion->estado);
        $this->assertSame(100.00, round((float) $venta->total, 2));
        $this->assertSame(100.00, round((float) $venta->monto_pagado, 2));
        $this->assertSame(0.00, round((float) $venta->saldo, 2));
        $this->assertSame(500.00, round((float) $caja->saldo_actual, 2));

        $this->assertDatabaseHas('asientos', [
            'referencia_tipo' => 'devolucion_venta',
            'referencia_id' => (int) $devolucion->id,
            'tipo' => 'reversa_devolucion_venta',
            'estado' => 'confirmado',
        ]);
    }

    private function crearVentaBase(
        string $tipo,
        float $total,
        float $montoPagado,
        float $saldo,
        float $precioUnitario,
        float $cantidadVendida
    ): array {
        $categoria = Categoria::query()->create([
            'nombre' => 'Categoria Test ' . uniqid(),
            'slug' => 'cat-' . uniqid(),
            'activo' => true,
        ]);

        $unidad = UnidadMedida::query()->create([
            'nombre' => 'Unidad',
            'abreviatura' => 'UND' . rand(100, 999),
        ]);

        $almacen = Almacen::query()->create([
            'nombre' => 'Almacen Test ' . uniqid(),
            'codigo' => 'ALM-' . rand(1000, 9999),
            'activo' => true,
        ]);

        $cliente = Cliente::query()->create([
            'nombre' => 'Cliente Test',
            'limite_credito' => 1000,
            'deuda_manual' => 0,
            'estado' => 'activo',
        ]);

        $producto = Producto::query()->create([
            'codigo' => 'COD-' . uniqid(),
            'nombre' => 'Producto Test',
            'categoria_id' => (int) $categoria->id,
            'marca_id' => null,
            'unidad_medida_id' => (int) $unidad->id,
            'precio_compra' => 5,
            'precio_venta_minorista' => $precioUnitario,
            'precio_venta_mayorista' => $precioUnitario,
            'stock_minimo' => 0,
            'stock_maximo' => 9999,
            'estado' => 'activo',
            'created_by' => (int) $this->user->id,
        ]);

        StockAlmacen::query()->create([
            'producto_id' => (int) $producto->id,
            'almacen_id' => (int) $almacen->id,
            'stock_actual' => 20,
            'stock_reservado' => 0,
            'costo_promedio' => 5,
        ]);

        $venta = Venta::query()->create([
            'numero' => 'V-TST-' . uniqid(),
            'cliente_id' => (int) $cliente->id,
            'almacen_id' => (int) $almacen->id,
            'caja_id' => null,
            'vendedor_id' => (int) $this->user->id,
            'fecha' => now()->toDateString(),
            'tipo' => $tipo,
            'estado' => 'confirmada',
            'subtotal' => $total,
            'descuento' => 0,
            'impuesto' => 0,
            'total' => $total,
            'monto_pagado' => $montoPagado,
            'saldo' => $saldo,
            'created_by' => (int) $this->user->id,
        ]);

        DetalleVenta::query()->create([
            'venta_id' => (int) $venta->id,
            'producto_id' => (int) $producto->id,
            'cantidad' => $cantidadVendida,
            'precio_unitario' => $precioUnitario,
            'descuento' => 0,
            'subtotal' => round($cantidadVendida * $precioUnitario, 2),
            'es_bonificacion' => false,
            'presentacion_id' => null,
            'presentacion_codigo' => null,
            'presentacion_nombre' => null,
            'factor_presentacion' => null,
            'cantidad_presentacion' => null,
            'precio_unitario_presentacion' => null,
        ]);

        return [$venta, $producto];
    }
}


