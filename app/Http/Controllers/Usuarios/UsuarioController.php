<?php

namespace App\Http\Controllers\Usuarios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuarios\StoreUsuarioRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $type = trim((string) $request->query('type', ''));
        $status = trim((string) $request->query('status', ''));

        $usuarios = User::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%")
                        ->orWhere('ci', 'like', "%{$q}%");
                });
            })
            ->when($type !== '', fn ($query) => $query->where('user_type', $type))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('usuarios.usuarios.index', [
            'usuarios' => $usuarios,
            'q' => $q,
            'type' => $type,
            'status' => $status,
            'userTypes' => $this->userTypes(),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.usuarios.create', [
            'usuario' => new User(),
            'userTypes' => $this->userTypes(),
            'menuItems' => $this->menuItems(),
            'menuSections' => $this->menuSections(),
        ]);
    }

    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        $data = $this->prepareData($request, null);
        $usuario = User::create($data);
        $this->syncUserRole($usuario, (string) $data['user_type']);

        return redirect()->route('usuarios.show', $usuario)->with('success', 'Usuario creado correctamente. En su primer ingreso debera cambiar la contrasena.');
    }

    public function show(User $usuario): View
    {
        return view('usuarios.usuarios.show', [
            'usuario' => $usuario,
            'menuItems' => $this->menuItems(),
            'menuSections' => $this->menuSections(),
        ]);
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.usuarios.edit', [
            'usuario' => $usuario,
            'userTypes' => $this->userTypes(),
            'menuItems' => $this->menuItems(),
            'menuSections' => $this->menuSections(),
        ]);
    }

    public function update(StoreUsuarioRequest $request, User $usuario): RedirectResponse
    {
        $data = $this->prepareData($request, $usuario);
        $usuario->update($data);
        $this->syncUserRole($usuario, (string) ($data['user_type'] ?? $usuario->user_type));

        return redirect()->route('usuarios.show', $usuario)->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(User $usuario): RedirectResponse
    {
        if ($this->actorId() === (int) $usuario->id) {
            return back()->with('warning', 'No puedes eliminar tu propio usuario.');
        }

        if (! empty($usuario->photo)) {
            Storage::disk('public')->delete($usuario->photo);
        }
        if (! empty($usuario->contract_pdf)) {
            Storage::disk('public')->delete($usuario->contract_pdf);
        }

        $usuario->delete();
        return redirect()->route('usuarios.index')->with('success', 'Usuario eliminado correctamente.');
    }

    private function prepareData(StoreUsuarioRequest $request, ?User $usuario): array
    {
        $data = $request->validated();

        $firstName = trim((string) ($data['first_name'] ?? ''));
        $lastName = trim((string) ($data['last_name'] ?? ''));
        $data['name'] = trim($firstName . ' ' . $lastName);

        $allowedMenuKeys = array_keys($this->menuItems());
        $menuPermissions = collect((array) ($data['menu_permissions'] ?? []))
            ->filter(fn ($v) => in_array((string) $v, $allowedMenuKeys, true))
            ->values()
            ->all();

        if (in_array('control_total', $menuPermissions, true)) {
            $menuPermissions = $allowedMenuKeys;
        }

        $data['menu_permissions'] = $menuPermissions;

        if (! empty($data['password'])) {
            $data['password'] = Hash::make((string) $data['password']);
            $data['force_password_change'] = true;
            $data['password_changed_at'] = null;
        } else {
            unset($data['password']);
        }

        if ($request->hasFile('photo_file')) {
            if ($usuario && ! empty($usuario->photo)) {
                Storage::disk('public')->delete($usuario->photo);
            }
            $data['photo'] = $request->file('photo_file')->store('usuarios/fotos', 'public');
        }
        if ($request->hasFile('contract_file')) {
            if ($usuario && ! empty($usuario->contract_pdf)) {
                Storage::disk('public')->delete($usuario->contract_pdf);
            }
            $data['contract_pdf'] = $request->file('contract_file')->store('usuarios/contratos', 'public');
        }

        unset($data['photo_file'], $data['contract_file'], $data['password_confirmation']);

        return $data;
    }

    private function userTypes(): array
    {
        return [
            'ADMINISTRADOR' => 'ADMINISTRADOR',
            'VENDEDOR' => 'VENDEDOR',
            'REPARTIDOS' => 'REPARTIDOS',
            'ALMACENERO' => 'ALMACENERO',
            'AUDITOR' => 'AUDITOR',
            'GERENCIA' => 'GERENCIA',
            'OPERADOR' => 'OPERADOR',
        ];
    }

    private function roleNameByType(string $type): string
    {
        return match ($type) {
            'ADMINISTRADOR' => 'Administrador',
            'VENDEDOR' => 'Vendedor',
            'REPARTIDOS' => 'Distribuidor',
            'ALMACENERO' => 'Almacenero',
            'GERENCIA' => 'Gerente',
            default => 'Operador',
        };
    }

    private function syncUserRole(User $user, string $type): void
    {
        $roleName = $this->roleNameByType($type);
        $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        $user->syncRoles([$role->name]);
    }

    private function menuItems(): array
    {
        return collect($this->menuSections())
            ->flatMap(fn ($section) => collect($section['items'] ?? [])
                ->filter(fn ($item) => ! empty($item['key']) && ($item['enabled'] ?? false))
                ->mapWithKeys(fn ($item) => [$item['key'] => $item['label']]))
            ->all();
    }

    private function menuSections(): array
    {
        return [
            [
                'title' => 'Principal',
                'description' => 'Acceso a la portada principal del sistema.',
                'items' => [
                    ['key' => 'control_total', 'label' => 'Control total del menu', 'enabled' => true],
                    ['key' => 'dashboard', 'label' => 'Dashboard', 'enabled' => true],
                ],
            ],
            [
                'title' => 'Inventario',
                'description' => 'Catalogos, stock y trazabilidad de inventario.',
                'items' => [
                    ['key' => 'inventario_productos', 'label' => 'Productos', 'enabled' => true],
                    ['key' => 'inventario_almacenes', 'label' => 'Almacenes', 'enabled' => true],
                    ['key' => 'inventario_stock', 'label' => 'Stock', 'enabled' => true],
                    ['key' => 'inventario_kardex', 'label' => 'Kardex', 'enabled' => true],
                    ['key' => 'inventario_transferencias', 'label' => 'Transferencias', 'enabled' => true],
                ],
            ],
            [
                'title' => 'Comercial Compras',
                'description' => 'Compras, proveedores y solicitudes internas.',
                'items' => [
                    ['key' => 'compras', 'label' => 'Compras', 'enabled' => true],
                    ['key' => 'compras_solicitudes', 'label' => 'Solicitudes de compra', 'enabled' => true],
                    ['key' => 'comercial_proveedores', 'label' => 'Proveedores', 'enabled' => true],
                ],
            ],
            [
                'title' => 'Comercial Ventas',
                'description' => 'Ventas, cobranzas y operacion comercial.',
                'items' => [
                    ['key' => 'tablero_ventas', 'label' => 'Tablero Ventas', 'enabled' => true],
                    ['key' => 'ventas', 'label' => 'Ventas', 'enabled' => true],
                    ['key' => 'cobranzas', 'label' => 'Cobranzas', 'enabled' => true],
                    ['key' => 'comercial_clientes', 'label' => 'Clientes', 'enabled' => true],
                    ['key' => 'comercial_distribucion', 'label' => 'Distribucion', 'enabled' => true],
                ],
            ],
            [
                'title' => 'Comercial Ruta',
                'description' => 'Clientes, rutas, planificacion y operacion movil.',
                'items' => [
                    ['key' => 'ruta_clientes', 'label' => 'Clientes en Ruta', 'enabled' => true],
                    ['key' => 'rutas', 'label' => 'Rutas', 'enabled' => true],
                    ['key' => 'ruta_planificacion', 'label' => 'Planificacion', 'enabled' => true],
                    ['key' => 'ventas_ruta', 'label' => 'Ventas en Ruta', 'enabled' => true],
                    ['key' => 'ruta_cobranzas', 'label' => 'Cobranzas en Ruta', 'enabled' => true],
                ],
            ],
            [
                'title' => 'Operaciones',
                'description' => 'Caja diaria y arqueo.',
                'items' => [
                    ['key' => 'caja', 'label' => 'Caja y Arqueo', 'enabled' => true],
                ],
            ],
            [
                'title' => 'Finanzas',
                'description' => 'Tableros e informes gerenciales.',
                'items' => [
                    ['key' => 'reportes', 'label' => 'Reportes', 'enabled' => true],
                ],
            ],
            [
                'title' => 'Admin',
                'description' => 'Administracion del sistema y parametros.',
                'items' => [
                    ['key' => 'usuarios', 'label' => 'Usuarios', 'enabled' => true],
                    ['key' => 'configuracion', 'label' => 'Configuracion', 'enabled' => true],
                ],
            ],
            [
                'title' => 'Proximos',
                'description' => 'Modulos visibles como referencia futura.',
                'items' => [
                    ['key' => null, 'label' => 'Pedidos', 'enabled' => false, 'future' => true],
                    ['key' => null, 'label' => 'Punto de venta', 'enabled' => false, 'future' => true],
                    ['key' => null, 'label' => 'Conteos ciclicos', 'enabled' => false, 'future' => true],
                    ['key' => null, 'label' => 'Contabilidad', 'enabled' => false, 'future' => true],
                    ['key' => null, 'label' => 'Bancos y conciliacion', 'enabled' => false, 'future' => true],
                    ['key' => null, 'label' => 'Tesoreria y flujo de caja', 'enabled' => false, 'future' => true],
                ],
            ],
        ];
    }
}
