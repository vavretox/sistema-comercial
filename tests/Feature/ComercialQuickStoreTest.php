<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Ventas\RutaVenta;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ComercialQuickStoreTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::query()->create([
            'name' => 'Admin Comercial',
            'email' => 'admin.comercial@example.com',
            'password' => Hash::make('secret'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $this->actingAs($user);
    }

    public function test_quick_store_cliente_normaliza_y_resuelve_ruta(): void
    {
        $ruta = RutaVenta::query()->create([
            'codigo' => 'RUTA-A',
            'nombre' => 'Ruta A',
            'activo' => true,
        ]);

        $response = $this->postJson(route('comercial.clientes.quick-store'), [
            'first_name' => ' juan ',
            'last_name' => ' perez lopez ',
            'tipo_cliente' => 'minorista',
            'ruta_codigo' => ' ruta-a ',
            'ci' => ' 123456 ',
            'email' => ' CLIENTE@CORREO.COM ',
            'telefono' => ' 700001 ',
            'estado' => 'activo',
        ]);

        $response->assertCreated()
            ->assertJsonPath('item.nombre', 'JUAN PEREZ LOPEZ')
            ->assertJsonPath('item.ruta_codigo', 'RUTA-A');

        $this->assertDatabaseHas('clientes', [
            'nombre' => 'JUAN PEREZ LOPEZ',
            'first_name' => 'JUAN',
            'last_name' => 'PEREZ LOPEZ',
            'ci' => '123456',
            'nit_ci' => '123456',
            'email' => 'cliente@correo.com',
            'ruta_venta_id' => (int) $ruta->id,
            'ruta_codigo' => 'RUTA-A',
        ]);
    }

    public function test_quick_store_proveedor_normaliza_campos_base(): void
    {
        $response = $this->postJson(route('comercial.proveedores.quick-store'), [
            'nombre' => ' proveedor demo ',
            'nit' => ' 789 ',
            'email' => ' COMPRAS@PROVEEDOR.COM ',
            'ciudad' => ' santa cruz ',
            'contacto' => ' maria ',
            'estado' => 'activo',
        ]);

        $response->assertCreated()
            ->assertJsonPath('item.nombre', 'PROVEEDOR DEMO');

        $this->assertDatabaseHas('proveedores', [
            'nombre' => 'PROVEEDOR DEMO',
            'nit' => '789',
            'email' => 'compras@proveedor.com',
            'ciudad' => 'SANTA CRUZ',
            'contacto' => 'MARIA',
        ]);
    }
}
