<?php

namespace App\Http\Controllers\Usuarios;

use App\Http\Controllers\Controller;
use App\Http\Requests\Usuarios\StoreUsuarioRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            'resolveUserTypeLabel' => fn (User $user) => $this->resolveUserTypeLabel($user),
        ]);
    }

    public function create(): View
    {
        return view('usuarios.usuarios.create', [
            'usuario' => new User(),
            'sourceUser' => null,
            'userTypes' => $this->userTypes(),
            'menuSections' => $this->menuSections(),
            'profileAccessMap' => $this->profileAccessMap(),
            'menuItems' => $this->menuItems(),
        ]);
    }

    public function store(StoreUsuarioRequest $request): RedirectResponse
    {
        $data = $this->prepareData($request, null);
        $generatedPassword = $data['_generated_password'] ?? null;
        unset($data['_generated_password']);

        $usuario = User::create($data);
        $this->syncUserRole($usuario, (string) $data['user_type']);

        $message = 'Usuario creado correctamente.';
        if ($generatedPassword) {
            $message .= ' Contrasena temporal: ' . $generatedPassword;
        } else {
            $message .= ' En su primer ingreso debera cambiar la contrasena.';
        }

        return redirect()->route('usuarios.show', $usuario)->with('success', $message);
    }

    public function show(User $usuario): View
    {
        return view('usuarios.usuarios.show', [
            'usuario' => $usuario,
            'userTypes' => $this->userTypes(),
            'menuSections' => $this->menuSections(),
            'profileModules' => $this->groupedModulesForUser($usuario),
            'typeLabel' => $this->resolveUserTypeLabel($usuario),
        ]);
    }

    public function edit(User $usuario): View
    {
        return view('usuarios.usuarios.edit', [
            'usuario' => $usuario,
            'sourceUser' => null,
            'userTypes' => $this->userTypes(),
            'menuSections' => $this->menuSections(),
            'profileAccessMap' => $this->profileAccessMap(),
            'menuItems' => $this->menuItems(),
        ]);
    }

    public function update(StoreUsuarioRequest $request, User $usuario): RedirectResponse
    {
        $data = $this->prepareData($request, $usuario);
        $usuario->update($data);
        $this->syncUserRole($usuario, (string) ($data['user_type'] ?? $usuario->user_type));

        return redirect()->route('usuarios.show', $usuario)->with('success', 'Usuario actualizado correctamente.');
    }

    public function duplicate(User $usuario): View
    {
        $draft = $usuario->replicate(['email', 'ci', 'photo', 'contract_pdf', 'password', 'remember_token', 'password_changed_at']);
        $draft->email = '';
        $draft->ci = null;
        $draft->status = 'activo';

        return view('usuarios.usuarios.create', [
            'usuario' => $draft,
            'sourceUser' => $usuario,
            'userTypes' => $this->userTypes(),
            'menuSections' => $this->menuSections(),
            'profileAccessMap' => $this->profileAccessMap(),
            'menuItems' => $this->menuItems(),
        ]);
    }

    public function resetPassword(User $usuario): RedirectResponse
    {
        $temporaryPassword = $this->generateTemporaryPassword();

        $usuario->update([
            'password' => Hash::make($temporaryPassword),
            'force_password_change' => true,
            'password_changed_at' => null,
        ]);

        return redirect()
            ->route('usuarios.show', $usuario)
            ->with('success', 'Contrasena restablecida correctamente. Contrasena temporal: ' . $temporaryPassword);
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

        $data['menu_permissions'] = $this->resolveMenuPermissions($data);
        $data['custom_user_type'] = $this->resolveCustomUserType($data);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make((string) $data['password']);
            $data['force_password_change'] = true;
            $data['password_changed_at'] = null;
        } elseif (! $usuario) {
            $temporaryPassword = $this->generateTemporaryPassword();
            $data['password'] = Hash::make($temporaryPassword);
            $data['force_password_change'] = true;
            $data['password_changed_at'] = null;
            $data['_generated_password'] = $temporaryPassword;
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

        unset($data['photo_file'], $data['contract_file'], $data['password_confirmation'], $data['custom_menu_permissions'], $data['password_mode']);

        return $data;
    }

    private function userTypes(): array
    {
        return [
            'ADMINISTRADOR' => 'Administrador',
            'OPERADOR' => 'Operador',
            'VENDEDOR' => 'Vendedor',
            'DISTRIBUIDOR' => 'Vendedor ruta',
            'ALMACENES' => 'Almacenes',
            'PERSONALIZADO' => 'Personalizado',
        ];
    }

    private function roleNameByType(string $type): string
    {
        return match ($type) {
            'ADMINISTRADOR' => 'Administrador',
            'DISTRIBUIDOR' => 'Distribuidor',
            'ALMACENES' => 'Almacenero',
            'VENDEDOR' => 'Vendedor',
            'PERSONALIZADO' => 'Operador',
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

    private function menuPermissionsForType(string $type): array
    {
        $allMenuKeys = array_keys($this->menuItems());

        return match ($type) {
            'ADMINISTRADOR' => $allMenuKeys,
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
            'PERSONALIZADO' => ['dashboard'],
            default => ['dashboard'],
        };
    }

    private function groupedModulesForType(string $type, ?array $customPermissions = null): array
    {
        $allowed = collect($customPermissions ?? $this->menuPermissionsForType($type));

        return collect($this->menuSections())
            ->map(function (array $section) use ($allowed) {
                $items = collect($section['items'] ?? [])
                    ->filter(fn (array $item) => ! empty($item['key']) && ($item['enabled'] ?? false) && $allowed->contains((string) $item['key']))
                    ->map(fn (array $item) => (string) $item['label'])
                    ->values()
                    ->all();

                return [
                    'title' => $section['title'],
                    'items' => $items,
                ];
            })
            ->filter(fn (array $section) => count($section['items']) > 0)
            ->values()
            ->all();
    }

    private function profileAccessMap(): array
    {
        $map = [];
        foreach (array_keys($this->userTypes()) as $type) {
            $map[$type] = $this->groupedModulesForType($type);
        }

        return $map;
    }

    private function groupedModulesForUser(User $user): array
    {
        $customPermissions = strtoupper((string) $user->user_type) === 'PERSONALIZADO'
            ? (array) ($user->menu_permissions ?? [])
            : null;

        return $this->groupedModulesForType((string) $user->user_type, $customPermissions);
    }

    private function resolveMenuPermissions(array $data): array
    {
        $type = (string) ($data['user_type'] ?? 'OPERADOR');
        if ($type !== 'PERSONALIZADO') {
            return $this->menuPermissionsForType($type);
        }

        $allowedMenuKeys = array_keys($this->menuItems());
        $permissions = collect((array) ($data['custom_menu_permissions'] ?? []))
            ->map(fn ($value) => (string) $value)
            ->filter(fn ($value) => in_array($value, $allowedMenuKeys, true))
            ->values()
            ->all();

        if (! in_array('dashboard', $permissions, true)) {
            array_unshift($permissions, 'dashboard');
        }

        if (in_array('control_total', $permissions, true)) {
            return $allowedMenuKeys;
        }

        return array_values(array_unique($permissions));
    }

    private function resolveCustomUserType(array $data): ?string
    {
        if ((string) ($data['user_type'] ?? '') !== 'PERSONALIZADO') {
            return null;
        }

        $label = trim((string) ($data['custom_user_type'] ?? ''));
        return $label !== '' ? mb_strtoupper($label) : null;
    }

    private function resolveUserTypeLabel(User $user): string
    {
        $type = (string) ($user->user_type ?? '');
        if ($type === 'PERSONALIZADO' && ! empty($user->custom_user_type)) {
            return (string) $user->custom_user_type;
        }

        return $this->userTypes()[$type] ?? ($type !== '' ? $type : '-');
    }

    private function generateTemporaryPassword(): string
    {
        return 'Tmp' . Str::upper(Str::random(3)) . '!' . random_int(1000, 9999);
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
