<?php

namespace Tests\Feature;

use App\Models\Caja\Caja;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClienteImportAndCajaAdminTest extends TestCase
{
    use DatabaseTransactions;

    public function test_importa_cliente_con_solo_columna_nombre(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Clientes',
            'email' => 'admin.clientes@example.com',
            'password' => Hash::make('secret'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $this->actingAs($admin);

        $csv = implode("\n", [
            'nombre,tipo_cliente,ci,telefono,estado',
            'Cliente Importado,MINORISTA,123456,70000001,activo',
        ]);

        $file = UploadedFile::fake()->createWithContent('clientes.csv', $csv);

        $response = $this->post(route('comercial.clientes.importar'), [
            'archivo_importacion' => $file,
        ]);

        $response->assertSessionHas('import_success');

        $this->assertDatabaseHas('clientes', [
            'nombre' => 'CLIENTE IMPORTADO',
            'ci' => '123456',
            'telefono' => '70000001',
            'estado' => 'activo',
        ]);
    }

    public function test_admin_puede_ver_cajas_abiertas_de_otros_usuarios(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Caja',
            'email' => 'admin.caja@example.com',
            'password' => Hash::make('secret'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $cajero = User::query()->create([
            'name' => 'Cajero Uno',
            'email' => 'cajero.uno@example.com',
            'password' => Hash::make('secret'),
            'user_type' => 'OPERADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $caja = Caja::query()->create([
            'nombre' => 'CAJA PRINCIPAL CAJERO',
            'usuario_id' => (int) $cajero->id,
            'estado' => 'abierta',
            'abierta_at' => now(),
            'saldo_actual' => 125.50,
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('caja.index'));

        $response->assertOk();
        $response->assertSee('CAJA PRINCIPAL CAJERO');
        $response->assertSee('Cajero Uno');
    }
}
