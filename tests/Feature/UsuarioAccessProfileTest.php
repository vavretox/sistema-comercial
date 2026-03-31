<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UsuarioAccessProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_asigna_modulos_automaticos_segun_tipo(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Test',
            'first_name' => 'Admin',
            'last_name' => 'Test',
            'email' => 'admin.usuarios@example.com',
            'password' => Hash::make('secret123'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $this->actingAs($admin);

        $response = $this->post(route('usuarios.store'), [
            'first_name' => 'Juan',
            'last_name' => 'Almacen',
            'email' => 'juan.almacen@example.com',
            'user_type' => 'ALMACENES',
            'status' => 'activo',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
        ]);

        $response->assertRedirect();

        $user = User::query()->where('email', 'juan.almacen@example.com')->firstOrFail();

        $this->assertSame('ALMACENES', $user->user_type);
        $this->assertContains('inventario_productos', $user->menu_permissions ?? []);
        $this->assertContains('inventario_almacenes', $user->menu_permissions ?? []);
        $this->assertContains('inventario_stock', $user->menu_permissions ?? []);
        $this->assertNotContains('usuarios', $user->menu_permissions ?? []);
        $this->assertNotContains('configuracion', $user->menu_permissions ?? []);
    }

    public function test_store_sin_contrasena_manual_genera_contrasena_temporal(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Test',
            'first_name' => 'Admin',
            'last_name' => 'Test',
            'email' => 'admin.auto@example.com',
            'password' => Hash::make('secret123'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $this->actingAs($admin);

        $response = $this->post(route('usuarios.store'), [
            'first_name' => 'Pedro',
            'last_name' => 'Auto',
            'email' => 'pedro.auto@example.com',
            'user_type' => 'OPERADOR',
            'status' => 'activo',
            'password_mode' => 'auto',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $user = User::query()->where('email', 'pedro.auto@example.com')->firstOrFail();
        $this->assertTrue((bool) $user->force_password_change);
        $this->assertNotEmpty($user->password);
    }

    public function test_store_vendedor_hereda_modulos_de_distribucion(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Test',
            'first_name' => 'Admin',
            'last_name' => 'Test',
            'email' => 'admin.vendedor@example.com',
            'password' => Hash::make('secret123'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $this->actingAs($admin);

        $response = $this->post(route('usuarios.store'), [
            'first_name' => 'Victor',
            'last_name' => 'Vendedor',
            'email' => 'victor.vendedor@example.com',
            'user_type' => 'VENDEDOR',
            'status' => 'activo',
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
        ]);

        $response->assertRedirect();

        $user = User::query()->where('email', 'victor.vendedor@example.com')->firstOrFail();

        $this->assertContains('ventas', $user->menu_permissions ?? []);
        $this->assertContains('cobranzas', $user->menu_permissions ?? []);
        $this->assertContains('ruta_clientes', $user->menu_permissions ?? []);
        $this->assertContains('rutas', $user->menu_permissions ?? []);
        $this->assertContains('ruta_planificacion', $user->menu_permissions ?? []);
        $this->assertContains('ventas_ruta', $user->menu_permissions ?? []);
        $this->assertContains('ruta_cobranzas', $user->menu_permissions ?? []);
    }

    public function test_store_personalizado_permite_modulos_excepcionales(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Test',
            'first_name' => 'Admin',
            'last_name' => 'Test',
            'email' => 'admin.custom@example.com',
            'password' => Hash::make('secret123'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $this->actingAs($admin);

        $response = $this->post(route('usuarios.store'), [
            'first_name' => 'Ana',
            'last_name' => 'Especial',
            'email' => 'ana.especial@example.com',
            'user_type' => 'PERSONALIZADO',
            'custom_user_type' => 'Supervisor Especial',
            'status' => 'activo',
            'custom_menu_permissions' => ['ventas', 'cobranzas', 'reportes'],
            'password' => 'Secret1234',
            'password_confirmation' => 'Secret1234',
        ]);

        $response->assertRedirect();

        $user = User::query()->where('email', 'ana.especial@example.com')->firstOrFail();

        $this->assertSame('PERSONALIZADO', $user->user_type);
        $this->assertSame('SUPERVISOR ESPECIAL', $user->custom_user_type);
        $this->assertContains('dashboard', $user->menu_permissions ?? []);
        $this->assertContains('ventas', $user->menu_permissions ?? []);
        $this->assertContains('cobranzas', $user->menu_permissions ?? []);
        $this->assertContains('reportes', $user->menu_permissions ?? []);
        $this->assertNotContains('usuarios', $user->menu_permissions ?? []);
    }

    public function test_duplicate_muestra_formulario_precargado(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Test',
            'first_name' => 'Admin',
            'last_name' => 'Test',
            'email' => 'admin.duplicate@example.com',
            'password' => Hash::make('secret123'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $target = User::query()->create([
            'name' => 'Laura Base',
            'first_name' => 'Laura',
            'last_name' => 'Base',
            'email' => 'laura.base@example.com',
            'password' => Hash::make('secret123'),
            'user_type' => 'VENDEDOR',
            'status' => 'activo',
            'menu_permissions' => ['dashboard', 'ventas'],
            'force_password_change' => false,
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('usuarios.duplicate', $target));

        $response->assertOk();
        $response->assertSee('Duplicar usuario');
        $response->assertSee('Laura');
    }

    public function test_reset_password_genera_clave_temporal_y_fuerza_cambio(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin Test',
            'first_name' => 'Admin',
            'last_name' => 'Test',
            'email' => 'admin.reset@example.com',
            'password' => Hash::make('secret123'),
            'user_type' => 'ADMINISTRADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $target = User::query()->create([
            'name' => 'Mario Reset',
            'first_name' => 'Mario',
            'last_name' => 'Reset',
            'email' => 'mario.reset@example.com',
            'password' => Hash::make('Original123'),
            'user_type' => 'OPERADOR',
            'status' => 'activo',
            'force_password_change' => false,
        ]);

        $this->actingAs($admin);

        $response = $this->post(route('usuarios.reset-password', $target));

        $response->assertRedirect(route('usuarios.show', $target));
        $response->assertSessionHas('success');

        $target->refresh();
        $this->assertTrue((bool) $target->force_password_change);
        $this->assertFalse(Hash::check('Original123', (string) $target->password));
    }
}
