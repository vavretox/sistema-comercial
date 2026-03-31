<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureMenuAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($this->isAdminUser($user)) {
            return $next($request);
        }

        if (is_null($user->menu_permissions)) {
            return $next($request);
        }

        $routeName = (string) $request->route()?->getName();
        if ($routeName === '') {
            return $next($request);
        }

        $requiredPermission = $this->resolvePermissionKey($routeName);
        if (! $requiredPermission) {
            return $next($request);
        }

        $allowedPermissions = collect((array) $user->menu_permissions);
        if (strtoupper((string) ($user->user_type ?? '')) === 'DISTRIBUIDOR') {
            $allowedPermissions = $allowedPermissions->reject(fn ($permission) => $permission === 'rutas')->values();
        }
        if ($allowedPermissions->contains('control_total')) {
            return $next($request);
        }

        $allowed = $allowedPermissions->contains($requiredPermission);
        if ($allowed) {
            return $next($request);
        }

        if ($routeName !== 'dashboard' && $allowedPermissions->contains('dashboard')) {
            return redirect()->route('dashboard')->with('warning', 'No tienes permiso para acceder a esta seccion.');
        }

        abort(403, 'No tienes permiso para acceder a esta seccion.');
    }

    protected function resolvePermissionKey(string $routeName): ?string
    {
        return match (true) {
            $routeName === 'dashboard' => 'dashboard',

            str_starts_with($routeName, 'inventario.productos.') => 'inventario_productos',
            str_starts_with($routeName, 'inventario.almacenes.') => 'inventario_almacenes',
            str_starts_with($routeName, 'inventario.stock.') => 'inventario_stock',
            str_starts_with($routeName, 'inventario.kardex.') => 'inventario_kardex',
            str_starts_with($routeName, 'inventario.transferencias.') => 'inventario_transferencias',

            str_starts_with($routeName, 'compras.compras.') => 'compras',
            str_starts_with($routeName, 'compras.solicitudes.') => 'compras_solicitudes',
            str_starts_with($routeName, 'compras.devoluciones.') => 'compras',

            str_starts_with($routeName, 'ventas.ruta-clientes.') => 'ruta_clientes',
            str_starts_with($routeName, 'ventas.rutas.') => 'rutas',
            str_starts_with($routeName, 'ventas.ruta-planificacion.') => 'ruta_planificacion',
            str_starts_with($routeName, 'ventas.ruta-cobranzas.') => 'ruta_cobranzas',
            str_starts_with($routeName, 'ventas.ruta.') => 'ventas_ruta',
            str_starts_with($routeName, 'ventas.devoluciones.') => 'ventas',
            str_starts_with($routeName, 'ventas.cobranzas.') => 'cobranzas',
            $routeName === 'reportes.ventas' || str_starts_with($routeName, 'reportes.ventas.') => 'tablero_ventas',
            str_starts_with($routeName, 'ventas.') => 'ventas',

            str_starts_with($routeName, 'comercial.distribucion.') => 'comercial_distribucion',
            str_starts_with($routeName, 'comercial.clientes.') => 'comercial_clientes',
            str_starts_with($routeName, 'comercial.proveedores.') => 'comercial_proveedores',

            str_starts_with($routeName, 'pos.') => 'pos',
            str_starts_with($routeName, 'caja.') => 'caja',
            str_starts_with($routeName, 'pedidos.') => 'pedidos',
            str_starts_with($routeName, 'contabilidad.') => 'contabilidad',
            str_starts_with($routeName, 'reportes.') => 'reportes',
            str_starts_with($routeName, 'usuarios.') || str_starts_with($routeName, 'roles.') => 'usuarios',
            str_starts_with($routeName, 'configuracion.') => 'configuracion',

            default => null,
        };
    }

    protected function isAdminUser($user): bool
    {
        return strtoupper((string) ($user->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user->hasRole('Administrador') ?? false)
            || ($user->hasRole('ADMINISTRADOR') ?? false);
    }
}
