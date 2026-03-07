<div class="grid grid-3">
    <div class="field">
        <label>Tipo de usuario *</label>
        <select name="user_type" required>
            @foreach($userTypes as $key => $label)
                <option value="{{ $key }}" @selected(old('user_type', $usuario->user_type ?? 'OPERADOR') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('user_type')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Estado *</label>
        <select name="status" required>
            <option value="activo" @selected(old('status', $usuario->status ?? 'activo') === 'activo')>Activo</option>
            <option value="inactivo" @selected(old('status', $usuario->status ?? 'activo') === 'inactivo')>Inactivo</option>
        </select>
        @error('status')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>CI</label>
        <input name="ci" value="{{ old('ci', $usuario->ci) }}">
        @error('ci')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="grid grid-2">
    <div class="field">
        <label>Nombres *</label>
        <input name="first_name" value="{{ old('first_name', $usuario->first_name) }}" required>
        @error('first_name')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Apellidos *</label>
        <input name="last_name" value="{{ old('last_name', $usuario->last_name) }}" required>
        @error('last_name')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="grid grid-3">
    <div class="field">
        <label>Email *</label>
        <input type="email" name="email" value="{{ old('email', $usuario->email) }}" required>
        @error('email')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Telefono</label>
        <input name="phone" value="{{ old('phone', $usuario->phone) }}">
        @error('phone')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Ciudad</label>
        <input name="city" value="{{ old('city', $usuario->city) }}">
        @error('city')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="field">
    <label>Direccion</label>
    <input name="address" value="{{ old('address', $usuario->address) }}">
    @error('address')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="grid grid-2">
    <div class="field">
        <label>Foto de perfil</label>
        <input type="file" name="photo_file" accept=".jpg,.jpeg,.png,.webp">
        @if(!empty($usuario->photo))
            <div class="help" style="margin-top:4px;">
                Actual: <a href="{{ asset('storage/' . ltrim($usuario->photo, '/')) }}" target="_blank">Ver foto</a>
            </div>
        @endif
        @error('photo_file')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Contrato (PDF)</label>
        <input type="file" name="contract_file" accept=".pdf">
        @if(!empty($usuario->contract_pdf))
            <div class="help" style="margin-top:4px;">
                Actual: <a href="{{ asset('storage/' . ltrim($usuario->contract_pdf, '/')) }}" target="_blank">Ver contrato</a>
            </div>
        @endif
        @error('contract_file')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="grid grid-2">
    <div class="field">
        <label>Contrasena {{ $usuario->exists ? '' : '*' }}</label>
        <input type="password" name="password" {{ $usuario->exists ? '' : 'required' }}>
        @error('password')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Confirmar contrasena {{ $usuario->exists ? '' : '*' }}</label>
        <input type="password" name="password_confirmation" {{ $usuario->exists ? '' : 'required' }}>
    </div>
</div>

<div class="field" id="menu-permissions-block">
    <label>Checklist de acceso al menu</label>
    <div class="help" style="margin-bottom:8px;">Marca los modulos activos para este usuario. Los modulos proximos se muestran solo como referencia de crecimiento.</div>
    @php $selectedMenu = old('menu_permissions', $usuario->menu_permissions ?? []); @endphp
    <div class="stack-14">
        @foreach($menuSections as $section)
            <div class="menu-section-card">
                <div class="menu-section-head">
                    <div>
                        <strong>{{ $section['title'] }}</strong>
                        <div class="help">{{ $section['description'] ?? '' }}</div>
                    </div>
                </div>
                <div class="grid grid-3">
                    @foreach(($section['items'] ?? []) as $item)
                        @php
                            $key = $item['key'] ?? null;
                            $enabled = (bool) ($item['enabled'] ?? false);
                            $future = (bool) ($item['future'] ?? false);
                        @endphp
                        <label class="check-card {{ $enabled ? '' : 'check-card-future' }}">
                            @if($enabled && $key)
                                <input
                                    type="checkbox"
                                    name="menu_permissions[]"
                                    value="{{ $key }}"
                                    data-menu-permission="{{ $key }}"
                                    @checked(in_array($key, $selectedMenu, true))
                                >
                            @else
                                <input type="checkbox" disabled>
                            @endif
                            <span>{{ $item['label'] }}</span>
                            @if($future)
                                <small class="badge badge-off">Proximo</small>
                            @endif
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    @error('menu_permissions')<div class="error">{{ $message }}</div>@enderror
    @error('menu_permissions.*')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="actions">
    <button class="btn btn-primary" type="submit">Guardar</button>
    <a class="btn" href="{{ route('usuarios.index') }}">Cancelar</a>
</div>

<style>
    .menu-section-card {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 12px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 12px;
    }
    .menu-section-head strong {
        font-size: 14px;
    }
    .check-card-future {
        opacity: .72;
    }
    .check-card-future input {
        cursor: not-allowed;
    }
</style>

<script>
    (function () {
        var block = document.getElementById('menu-permissions-block');
        if (!block) return;

        var allChecks = Array.prototype.slice.call(
            block.querySelectorAll('input[type="checkbox"][data-menu-permission]')
        );
        var fullControl = block.querySelector('input[data-menu-permission="control_total"]');
        if (!fullControl) return;

        function syncFromFullControl() {
            if (!fullControl.checked) return;
            allChecks.forEach(function (check) {
                check.checked = true;
            });
        }

        fullControl.addEventListener('change', syncFromFullControl);
        syncFromFullControl();
    })();
</script>
