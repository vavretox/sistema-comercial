<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->updateOrCreate(
            ['email' => 'admin@sistema.com'],
            [
                'name' => 'Administrador Sistema',
                'first_name' => 'Administrador',
                'last_name' => 'Sistema',
                'password' => Hash::make('Admin@12345'),
                'user_type' => 'ADMINISTRADOR',
                'menu_permissions' => [
                    'control_total',
                    'dashboard',
                    'inventario_productos',
                    'inventario_almacenes',
                    'inventario_stock',
                    'inventario_kardex',
                    'inventario_transferencias',
                    'compras',
                    'compras_solicitudes',
                    'comercial_proveedores',
                    'tablero_ventas',
                    'ventas',
                    'cobranzas',
                    'comercial_clientes',
                    'comercial_distribucion',
                    'ruta_clientes',
                    'rutas',
                    'ruta_planificacion',
                    'ventas_ruta',
                    'ruta_cobranzas',
                    'caja',
                    'reportes',
                    'usuarios',
                    'configuracion',
                ],
                'status' => 'activo',
                'force_password_change' => false,
            ]
        );

        if (method_exists($user, 'assignRole')) {
            $user->syncRoles(['Administrador']);
        }
    }
}
