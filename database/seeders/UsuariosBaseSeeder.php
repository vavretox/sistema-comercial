<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UsuariosBaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->users() as $item) {
            $user = User::query()->updateOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'first_name' => $item['first_name'],
                    'last_name' => $item['last_name'],
                    'password' => Hash::make($item['password']),
                    'user_type' => $item['user_type'],
                    'custom_user_type' => null,
                    'menu_permissions' => $this->menuPermissionsForType($item['user_type']),
                    'status' => 'activo',
                    'force_password_change' => false,
                ]
            );

            if (method_exists($user, 'syncRoles')) {
                $roleName = $this->roleNameByType($item['user_type']);
                $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
                $user->syncRoles([$role->name]);
            }
        }
    }

    private function users(): array
    {
        return [
            [
                'email' => 'admin@sistema.com',
                'password' => 'Admin@12345',
                'name' => 'Administrador Sistema',
                'first_name' => 'Administrador',
                'last_name' => 'Sistema',
                'user_type' => 'ADMINISTRADOR',
            ],
            [
                'email' => 'operador@sistema.com',
                'password' => 'Operador@12345',
                'name' => 'Operador Sistema',
                'first_name' => 'Operador',
                'last_name' => 'Sistema',
                'user_type' => 'OPERADOR',
            ],
            [
                'email' => 'vendedor@sistema.com',
                'password' => 'Vendedor@12345',
                'name' => 'Vendedor Sistema',
                'first_name' => 'Vendedor',
                'last_name' => 'Sistema',
                'user_type' => 'VENDEDOR',
            ],
            [
                'email' => 'ruta@sistema.com',
                'password' => 'Ruta@12345',
                'name' => 'Vendedor Ruta',
                'first_name' => 'Vendedor',
                'last_name' => 'Ruta',
                'user_type' => 'DISTRIBUIDOR',
            ],
            [
                'email' => 'almacen@sistema.com',
                'password' => 'Almacenes@12345',
                'name' => 'Almacenes Sistema',
                'first_name' => 'Almacenes',
                'last_name' => 'Sistema',
                'user_type' => 'ALMACENES',
            ],
        ];
    }

    private function roleNameByType(string $type): string
    {
        return match ($type) {
            'ADMINISTRADOR' => 'Administrador',
            'DISTRIBUIDOR' => 'Distribuidor',
            'ALMACENES' => 'Almacenero',
            'VENDEDOR' => 'Vendedor',
            default => 'Operador',
        };
    }

    private function menuPermissionsForType(string $type): array
    {
        return match ($type) {
            'ADMINISTRADOR' => [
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
            'OPERADOR' => [
                'dashboard',
                'inventario_productos',
                'inventario_stock',
                'compras',
                'compras_solicitudes',
                'ventas',
                'cobranzas',
                'comercial_clientes',
            ],
            'VENDEDOR' => [
                'dashboard',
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
            ],
            'DISTRIBUIDOR' => [
                'dashboard',
                'ruta_clientes',
                'ventas_ruta',
                'ruta_cobranzas',
            ],
            'ALMACENES' => [
                'dashboard',
                'inventario_productos',
                'inventario_almacenes',
                'inventario_stock',
                'inventario_kardex',
                'inventario_transferencias',
                'compras',
                'compras_solicitudes',
                'comercial_proveedores',
            ],
            default => ['dashboard'],
        };
    }
}
