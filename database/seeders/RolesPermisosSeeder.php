<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesPermisosSeeder extends Seeder
{
    public function run(): void
    {
        $permisos = [
            'inventario.productos.ver', 'inventario.productos.crear', 'inventario.productos.editar', 'inventario.productos.eliminar',
            'inventario.almacenes.ver', 'inventario.almacenes.gestionar', 'inventario.kardex.ver', 'inventario.transferencias.crear',
            'inventario.ajustes.crear', 'inventario.stock-negativo',
            'compras.ver', 'compras.crear', 'compras.confirmar', 'compras.anular', 'compras.proveedores.gestionar', 'compras.devoluciones.crear',
            'ventas.ver', 'ventas.crear', 'ventas.confirmar', 'ventas.anular', 'ventas.descuentos.aplicar', 'ventas.clientes.gestionar', 'ventas.devoluciones.ver', 'ventas.devoluciones.crear', 'ventas.devoluciones.anular', 'ventas.pos.usar',
            'caja.abrir', 'caja.cerrar', 'caja.ver', 'caja.movimientos.manuales', 'caja.arqueo.ver',
            'pedidos.ver', 'pedidos.crear', 'pedidos.gestionar', 'pedidos.distribuir', 'pedidos.cobrar',
            'contabilidad.ver', 'contabilidad.asientos.ver', 'contabilidad.reportes.ver',
            'reportes.ventas', 'reportes.inventario', 'reportes.contabilidad', 'reportes.caja',
            'usuarios.gestionar', 'roles.gestionar', 'configuracion.gestionar',
        ];

        foreach ($permisos as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }

        $roles = [
            'Administrador' => $permisos,
            'Gerente' => ['inventario.productos.ver','inventario.almacenes.ver','inventario.kardex.ver','compras.ver','compras.crear','compras.confirmar','ventas.ver','ventas.devoluciones.ver','ventas.devoluciones.crear','ventas.devoluciones.anular','caja.ver','caja.arqueo.ver','reportes.ventas','reportes.inventario','reportes.contabilidad','reportes.caja','contabilidad.ver','contabilidad.asientos.ver'],
            'Vendedor' => ['inventario.productos.ver','ventas.ver','ventas.crear','ventas.confirmar','ventas.devoluciones.ver','ventas.devoluciones.crear','ventas.pos.usar','ventas.clientes.gestionar','caja.abrir','caja.cerrar','caja.movimientos.manuales'],
            'Almacenero' => ['inventario.productos.ver','inventario.almacenes.ver','inventario.kardex.ver','inventario.transferencias.crear','inventario.ajustes.crear','compras.ver','compras.crear'],
            'Distribuidor' => ['pedidos.ver','pedidos.distribuir','pedidos.cobrar','ventas.ver'],
        ];

        foreach ($roles as $nombre => $permisosRol) {
            $rol = Role::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']);
            $rol->syncPermissions($permisosRol);
        }
    }
}
