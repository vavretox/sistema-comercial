<div class="route-form-grid">
    <section class="route-mobile-panel">
        <div class="route-mobile-panel-title">Identidad comercial</div>
        <div class="grid grid-3">
            <div class="field">
                <label>Nombres *</label>
                <input name="first_name" value="{{ old('first_name', $cliente->first_name) }}" required>
                @error('first_name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label>Apellidos *</label>
                <input name="last_name" value="{{ old('last_name', $cliente->last_name) }}" required>
                @error('last_name')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label>Tipo de cliente *</label>
                <select name="tipo_cliente" required>
                    <option value="MINORISTA" @selected(old('tipo_cliente', $cliente->tipo_cliente ?? 'MINORISTA') === 'MINORISTA')>MINORISTA</option>
                    <option value="MAYORISTA" @selected(old('tipo_cliente', $cliente->tipo_cliente) === 'MAYORISTA')>MAYORISTA</option>
                </select>
                @error('tipo_cliente')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="grid grid-3">
            <div class="field">
                <label>CI</label>
                <input name="ci" value="{{ old('ci', $cliente->ci) }}">
                @error('ci')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label>NIT</label>
                <input name="nit" value="{{ old('nit', $cliente->nit) }}">
                @error('nit')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label>Nombre de empresa</label>
                <input name="company_name" value="{{ old('company_name', $cliente->company_name) }}">
                @error('company_name')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
    </section>

    <section class="route-mobile-panel">
        <div class="route-mobile-panel-title">Ruta y credito</div>
        <div class="grid grid-3">
            <div class="field">
                <label>Codigo de ruta</label>
                @if($isAdmin)
                    <select name="ruta_codigo" id="ruta_codigo_select">
                        <option value="">Sin codigo de ruta</option>
                        @foreach(($rutasVenta ?? collect()) as $ruta)
                            <option
                                value="{{ $ruta->codigo }}"
                                data-ruta-nombre="{{ $ruta->nombre }}"
                                @selected((string) old('ruta_codigo', $cliente->ruta_codigo) === (string) $ruta->codigo)
                            >
                                {{ $ruta->codigo }}
                            </option>
                        @endforeach
                    </select>
                @else
                    <input value="{{ $rutaVendedor?->codigo ?? '-' }}" readonly>
                    <input type="hidden" name="ruta_codigo" value="{{ $rutaVendedor?->codigo ?? '' }}">
                @endif
                @error('ruta_codigo')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label>Ruta de venta</label>
                <input id="ruta_nombre_readonly" value="{{ $isAdmin ? ($cliente->rutaVenta?->nombre ?? '-') : ($rutaVendedor?->nombre ?? '-') }}" readonly>
            </div>
            <div class="field">
                <label>Estado</label>
                <select name="estado">
                    <option value="activo" @selected(old('estado', $cliente->estado ?? 'activo') === 'activo')>Activo</option>
                    <option value="inactivo" @selected(old('estado', $cliente->estado) === 'inactivo')>Inactivo</option>
                </select>
                @error('estado')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="grid grid-3">
            <div class="field">
                <label>Telefono</label>
                <input name="telefono" value="{{ old('telefono', $cliente->telefono) }}">
                @error('telefono')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email', $cliente->email) }}">
                @error('email')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label>Limite de credito</label>
                <input type="number" min="0" step="0.01" name="limite_credito" value="{{ old('limite_credito', $cliente->limite_credito ?? 0) }}">
                <label class="filter-check" style="margin-top:8px;">
                    <input type="checkbox" name="credito_sin_limite" value="1" @checked(old('credito_sin_limite', $cliente->credito_sin_limite ?? false))>
                    <span>Cliente sin limite de credito</span>
                </label>
                <div class="help">Si esta activo, el sistema no bloqueara ventas a credito por tope.</div>
                @error('limite_credito')<div class="error">{{ $message }}</div>@enderror
                @error('credito_sin_limite')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
        @if(isset($mostrarIndicadores) && $mostrarIndicadores)
            <div class="route-client-kpis">
                <div><span>Deuda ventas</span><strong>Bs {{ number_format((float) ($cliente->deuda_ventas_total ?? 0), 2) }}</strong></div>
                <div><span>Deuda manual</span><strong>Bs {{ number_format((float) ($cliente->deuda_manual ?? 0), 2) }}</strong></div>
                <div><span>Deuda total</span><strong>Bs {{ number_format((float) ($cliente->deuda_total ?? 0), 2) }}</strong></div>
            </div>
        @endif
    </section>

    <section class="route-mobile-panel">
        <div class="route-mobile-panel-title">Ubicacion</div>
        <div class="field">
            <label>Direccion</label>
            <input name="direccion" value="{{ old('direccion', $cliente->direccion) }}">
            @error('direccion')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="grid grid-3">
            <div class="field">
                <label>GPS Latitud</label>
                <input id="gps_lat" name="gps_lat" value="{{ old('gps_lat', $cliente->gps_lat) }}" placeholder="-16.5000000">
                @error('gps_lat')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label>GPS Longitud</label>
                <input id="gps_lng" name="gps_lng" value="{{ old('gps_lng', $cliente->gps_lng) }}" placeholder="-68.1500000">
                @error('gps_lng')<div class="error">{{ $message }}</div>@enderror
            </div>
            <div class="field">
                <label>Referencia GPS</label>
                <input id="gps_referencia" name="gps_referencia" value="{{ old('gps_referencia', $cliente->gps_referencia) }}" placeholder="Ej: Tienda principal, frente a plaza">
                @error('gps_referencia')<div class="error">{{ $message }}</div>@enderror
            </div>
        </div>
    </section>

    <div class="actions route-mobile-actions">
        <button type="button" class="btn route-soft-btn" id="btn-ubicar-gps">Usar mi ubicacion</button>
        @if(!empty($showSaveAndSell))
            <button class="btn route-soft-btn" type="submit">{{ $submitLabel ?? 'Guardar cliente' }}</button>
            <button class="btn btn-primary" type="submit" name="after_save" value="venta">Guardar y vender</button>
        @else
            <button class="btn btn-primary" type="submit">{{ $submitLabel ?? 'Guardar cliente' }}</button>
        @endif
        <a class="btn route-soft-btn" href="{{ $cancelRoute ?? route('ventas.ruta.index') }}">Cancelar</a>
    </div>
</div>

<script>
(() => {
    const btn = document.getElementById('btn-ubicar-gps');
    const latInput = document.getElementById('gps_lat');
    const lngInput = document.getElementById('gps_lng');
    if (btn && latInput && lngInput) {
        btn.addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Tu navegador no soporta geolocalizacion.');
                return;
            }
            btn.disabled = true;
            btn.textContent = 'Obteniendo ubicacion...';
            navigator.geolocation.getCurrentPosition((position) => {
                latInput.value = Number(position.coords.latitude).toFixed(7);
                lngInput.value = Number(position.coords.longitude).toFixed(7);
                btn.disabled = false;
                btn.textContent = 'Usar mi ubicacion';
            }, () => {
                btn.disabled = false;
                btn.textContent = 'Usar mi ubicacion';
                alert('No se pudo obtener la ubicacion GPS.');
            }, {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 0
            });
        });
    }

    const codigoSelect = document.getElementById('ruta_codigo_select');
    const rutaNombre = document.getElementById('ruta_nombre_readonly');
    if (codigoSelect && rutaNombre) {
        const syncRuta = () => {
            const option = codigoSelect.options[codigoSelect.selectedIndex];
            rutaNombre.value = (!option || !option.value) ? '-' : (option.getAttribute('data-ruta-nombre') || '-');
        };
        codigoSelect.addEventListener('change', syncRuta);
        syncRuta();
    }
})();
</script>
