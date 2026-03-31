@php
    $selectedType = old('user_type', $usuario->user_type ?? 'OPERADOR');
    $selectedCustomMenu = old('custom_menu_permissions', $usuario->user_type === 'PERSONALIZADO' ? ($usuario->menu_permissions ?? []) : []);
    $passwordMode = old('password_mode', 'auto');
@endphp

<div class="field">
    <label>Perfil de acceso *</label>
    <div class="help" style="margin-bottom:10px;">Elige un perfil base o usa <strong>Personalizado</strong> para un caso excepcional.</div>
    <div class="profile-grid" id="user-type-cards">
        @foreach($userTypes as $key => $label)
            <label class="profile-card {{ $selectedType === $key ? 'is-selected' : '' }}">
                <input
                    type="radio"
                    name="user_type"
                    value="{{ $key }}"
                    @checked($selectedType === $key)
                >
                <span class="profile-card-title">{{ $label }}</span>
                <span class="profile-card-copy">
                    @if($key === 'ADMINISTRADOR')
                        Acceso total al sistema.
                    @elseif($key === 'OPERADOR')
                        Operacion diaria con acceso general.
                    @elseif($key === 'VENDEDOR')
                        Ventas, cobranzas y clientes.
                    @elseif($key === 'DISTRIBUIDOR')
                        Ruta, ventas y cobranzas en ruta.
                    @elseif($key === 'ALMACENES')
                        Inventario, stock y compras.
                    @else
                        Define nombre y modulos manualmente.
                    @endif
                </span>
            </label>
        @endforeach
    </div>
    @error('user_type')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="field" id="custom-user-type-field" style="display:none;">
    <label>Nombre del perfil personalizado *</label>
    <input name="custom_user_type" id="custom-user-type-input" value="{{ old('custom_user_type', $usuario->custom_user_type) }}" placeholder="Ej. Supervisor de compras">
    @error('custom_user_type')<div class="error">{{ $message }}</div>@enderror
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

<div class="grid grid-2">
    <div class="field">
        <label>Email *</label>
        <input type="email" name="email" value="{{ old('email', $usuario->email) }}" required>
        @error('email')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Estado *</label>
        <select name="status" required>
            <option value="activo" @selected(old('status', $usuario->status ?? 'activo') === 'activo')>Activo</option>
            <option value="inactivo" @selected(old('status', $usuario->status ?? 'activo') === 'inactivo')>Inactivo</option>
        </select>
        @error('status')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="field">
    <label>Contrasena</label>
    <div class="password-mode-grid" id="password-mode-cards">
        <label class="password-mode-card {{ $passwordMode === 'auto' ? 'is-selected' : '' }}">
            <input type="radio" name="password_mode" value="auto" @checked($passwordMode === 'auto')>
            <span class="profile-card-title">Automatica</span>
            <span class="profile-card-copy">El sistema genera una contrasena temporal y fuerza cambio al primer ingreso.</span>
        </label>
        <label class="password-mode-card {{ $passwordMode === 'manual' ? 'is-selected' : '' }}">
            <input type="radio" name="password_mode" value="manual" @checked($passwordMode === 'manual')>
            <span class="profile-card-title">Manual</span>
            <span class="profile-card-copy">Escribe una contrasena ahora si ya quieres entregarla definida.</span>
        </label>
    </div>
</div>

<div class="grid grid-2" id="manual-password-fields" style="display:none;">
    <div class="field">
        <label>Contrasena manual</label>
        <input type="password" name="password">
        @error('password')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Confirmar contrasena</label>
        <input type="password" name="password_confirmation">
    </div>
</div>

<div class="field" id="access-profile-block">
    <label>Resumen del acceso</label>
    <div class="help" style="margin-bottom:8px;">Asi quedara el usuario antes de guardar.</div>
    <div class="stack-14" id="access-profile-preview"></div>
</div>

<div class="field" id="custom-access-block" style="display:none;">
    <div class="custom-access-shell">
        <div class="custom-access-hero">
            <div>
                <div class="custom-access-kicker">Caso excepcional</div>
                <h3>Perfil personalizado</h3>
                <p>Usa esta opcion solo cuando ninguno de los perfiles base encaje. Aqui puedes definir un nombre propio y marcar los modulos exactos que vera el usuario.</p>
            </div>
            <div class="custom-access-pill">Acceso manual</div>
        </div>
        <label>Modulos del tipo personalizado</label>
        <div class="help" style="margin-bottom:8px;">Recomendado: marca solo lo indispensable. El dashboard se agrega automaticamente para evitar bloqueos de acceso.</div>
    </div>
    <div class="stack-14">
        @foreach($menuSections as $section)
            <div class="menu-section-card custom-access-card">
                <div>
                    <strong>{{ $section['title'] }}</strong>
                    <div class="help">{{ $section['description'] ?? '' }}</div>
                </div>
                <div class="grid grid-3">
                    @foreach(($section['items'] ?? []) as $item)
                        @continue(empty($item['key']) || !($item['enabled'] ?? false))
                        <label class="check-card">
                            <input
                                type="checkbox"
                                name="custom_menu_permissions[]"
                                value="{{ $item['key'] }}"
                                @checked(in_array($item['key'], $selectedCustomMenu, true))
                            >
                            <span>{{ $item['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    @error('custom_menu_permissions')<div class="error">{{ $message }}</div>@enderror
    @error('custom_menu_permissions.*')<div class="error">{{ $message }}</div>@enderror
</div>

<details class="optional-box">
    <summary>Datos opcionales</summary>
    <div class="optional-box-body">
        <div class="grid grid-3">
            <div class="field">
                <label>CI</label>
                <input name="ci" value="{{ old('ci', $usuario->ci) }}">
                @error('ci')<div class="error">{{ $message }}</div>@enderror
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
    </div>
</details>

<div class="actions">
    <button class="btn btn-primary" type="submit">Guardar</button>
    <a class="btn" href="{{ route('usuarios.index') }}">Cancelar</a>
</div>

<style>
    .profile-grid,
    .password-mode-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px;
    }
    .profile-card,
    .password-mode-card {
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 14px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 6px;
        cursor: pointer;
        transition: border-color .18s ease, background .18s ease, transform .18s ease;
    }
    .profile-card:hover,
    .password-mode-card:hover {
        border-color: rgba(59,130,246,.45);
        transform: translateY(-1px);
    }
    .profile-card input,
    .password-mode-card input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }
    .profile-card.is-selected,
    .password-mode-card.is-selected {
        border-color: rgba(34,197,94,.45);
        background: linear-gradient(180deg, rgba(34,197,94,.10), rgba(59,130,246,.08));
        box-shadow: 0 12px 28px rgba(15,23,42,.10);
    }
    .profile-card-title {
        font-weight: 700;
    }
    .profile-card-copy {
        color: var(--muted);
        font-size: 13px;
        line-height: 1.45;
    }
    .menu-section-card {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 12px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 12px;
    }
    .module-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .optional-box {
        border: 1px solid var(--line);
        border-radius: 16px;
        background: rgba(255,255,255,.02);
        overflow: hidden;
    }
    .optional-box summary {
        list-style: none;
        cursor: pointer;
        padding: 14px 16px;
        font-weight: 700;
    }
    .optional-box summary::-webkit-details-marker {
        display: none;
    }
    .optional-box-body {
        padding: 0 16px 16px;
        display: grid;
        gap: 14px;
    }
    .custom-access-shell {
        display: grid;
        gap: 10px;
        margin-bottom: 12px;
    }
    .custom-access-hero {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        padding: 14px;
        border: 1px solid rgba(245, 158, 11, .28);
        border-radius: 16px;
        background: linear-gradient(135deg, rgba(245, 158, 11, .12), rgba(249, 115, 22, .08));
    }
    .custom-access-hero h3 {
        margin: 4px 0 6px;
        font-size: 18px;
    }
    .custom-access-hero p {
        margin: 0;
        color: var(--muted);
        max-width: 760px;
    }
    .custom-access-kicker {
        font-size: 11px;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: #f59e0b;
        font-weight: 700;
    }
    .custom-access-pill {
        white-space: nowrap;
        padding: 7px 10px;
        border-radius: 999px;
        border: 1px solid rgba(245, 158, 11, .34);
        background: rgba(255, 255, 255, .45);
        font-size: 12px;
        font-weight: 700;
        color: #b45309;
    }
    .custom-access-card {
        border-color: rgba(245, 158, 11, .18);
        background: linear-gradient(180deg, rgba(255,255,255,.03), rgba(245, 158, 11, .03));
    }
</style>

<script>
    (function () {
        var typeCards = Array.prototype.slice.call(document.querySelectorAll('#user-type-cards .profile-card'));
        var typeInputs = Array.prototype.slice.call(document.querySelectorAll('#user-type-cards input[name="user_type"]'));
        var passwordCards = Array.prototype.slice.call(document.querySelectorAll('#password-mode-cards .password-mode-card'));
        var passwordInputs = Array.prototype.slice.call(document.querySelectorAll('#password-mode-cards input[name="password_mode"]'));
        var preview = document.getElementById('access-profile-preview');
        var autoBlock = document.getElementById('access-profile-block');
        var customBlock = document.getElementById('custom-access-block');
        var customField = document.getElementById('custom-user-type-field');
        var manualPasswordFields = document.getElementById('manual-password-fields');
        var profileAccessMap = @json($profileAccessMap ?? []);

        function selectedType() {
            var checked = typeInputs.find(function (input) { return input.checked; });
            return checked ? checked.value : 'OPERADOR';
        }

        function selectedPasswordMode() {
            var checked = passwordInputs.find(function (input) { return input.checked; });
            return checked ? checked.value : 'auto';
        }

        function paintCards(cards, inputs) {
            cards.forEach(function (card, index) {
                card.classList.toggle('is-selected', !!inputs[index] && inputs[index].checked);
            });
        }

        function renderProfile(type) {
            var sections = profileAccessMap[type] || [];
            if (!preview) return;
            if (sections.length === 0) {
                preview.innerHTML = '<div class="help">Sin modulos asignados.</div>';
                return;
            }

            preview.innerHTML = sections.map(function (section) {
                var badges = (section.items || []).map(function (item) {
                    return '<span class="badge badge-ok-soft">' + item + '</span>';
                }).join(' ');

                return ''
                    + '<div class="menu-section-card">'
                    +   '<div><strong>' + section.title + '</strong></div>'
                    +   '<div class="module-badges">' + badges + '</div>'
                    + '</div>';
            }).join('');
        }

        function syncTypeUI() {
            var type = selectedType();
            var isCustom = type === 'PERSONALIZADO';
            paintCards(typeCards, typeInputs);
            autoBlock.style.display = isCustom ? 'none' : '';
            customBlock.style.display = isCustom ? '' : 'none';
            customField.style.display = isCustom ? '' : 'none';
            renderProfile(type);
        }

        function syncPasswordUI() {
            var mode = selectedPasswordMode();
            paintCards(passwordCards, passwordInputs);
            manualPasswordFields.style.display = mode === 'manual' ? '' : 'none';
        }

        typeInputs.forEach(function (input) {
            input.addEventListener('change', syncTypeUI);
        });

        passwordInputs.forEach(function (input) {
            input.addEventListener('change', syncPasswordUI);
        });

        syncTypeUI();
        syncPasswordUI();
    })();
</script>
