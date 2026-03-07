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
            <option value="MAYORISTA" @selected(old('tipo_cliente', $cliente->tipo_cliente ?? 'MINORISTA') === 'MAYORISTA')>MAYORISTA</option>
        </select>
        @error('tipo_cliente')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="grid grid-3">
    <div class="field">
        <label>Codigo de ruta</label>
        <select name="ruta_codigo" id="ruta_codigo_select">
            <option value="">Sin codigo de ruta</option>
            @foreach(($rutasVenta ?? collect()) as $ruta)
                <option
                    value="{{ $ruta->codigo }}"
                    data-ruta-id="{{ $ruta->id }}"
                    data-ruta-nombre="{{ $ruta->nombre }}"
                    @selected((string) old('ruta_codigo', $cliente->ruta_codigo) === (string) $ruta->codigo)
                >
                    {{ $ruta->codigo }}
                </option>
            @endforeach
        </select>
        <div class="help">Selecciona uno de los codigos de ruta creados en la pestana Rutas.</div>
        @error('ruta_codigo')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Ruta de venta (nombre)</label>
        <input id="ruta_nombre_readonly" value="{{ $cliente->rutaVenta?->nombre ?? '-' }}" readonly>
        <div class="help">Este campo se completa automaticamente segun el codigo de ruta.</div>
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
        @error('limite_credito')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Deuda manual</label>
        <input type="number" min="0" step="0.01" name="deuda_manual" value="{{ old('deuda_manual', $cliente->deuda_manual ?? 0) }}">
        <div class="help">Esta deuda se puede ajustar manualmente y se suma a la deuda por ventas.</div>
        @error('deuda_manual')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>
<div class="grid grid-3">
    <div class="field">
        <label>Deuda actual total</label>
        <input value="Bs {{ number_format((float) ($cliente->deuda_total ?? 0), 2) }}" readonly>
        <div class="help">Incluye deuda manual y deuda generada por ventas confirmadas con saldo pendiente.</div>
    </div>
</div>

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
        <label>Estado</label>
        <select name="estado">
            <option value="activo" @selected(old('estado',$cliente->estado ?? 'activo') === 'activo')>Activo</option>
            <option value="inactivo" @selected(old('estado',$cliente->estado) === 'inactivo')>Inactivo</option>
        </select>
        @error('estado')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="field">
    <label>Referencia GPS (tienda/local)</label>
    <input id="gps_referencia" name="gps_referencia" value="{{ old('gps_referencia', $cliente->gps_referencia) }}" placeholder="Ej: Tienda principal, frente a plaza">
    @error('gps_referencia')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="actions">
    <button type="button" class="btn" id="btn-ubicar-gps">Usar mi ubicacion</button>
    <button class="btn btn-primary" type="submit">Guardar</button>
    <a class="btn" href="{{ route('comercial.clientes.index') }}">Cancelar</a>
</div>

<script>
    (function () {
        var btn = document.getElementById('btn-ubicar-gps');
        if (!btn) return;
        var latInput = document.getElementById('gps_lat');
        var lngInput = document.getElementById('gps_lng');

        btn.addEventListener('click', function () {
            if (!navigator.geolocation) {
                alert('Tu navegador no soporta geolocalizacion.');
                return;
            }
            btn.disabled = true;
            btn.textContent = 'Obteniendo ubicacion...';

            navigator.geolocation.getCurrentPosition(function (position) {
                latInput.value = Number(position.coords.latitude).toFixed(7);
                lngInput.value = Number(position.coords.longitude).toFixed(7);
                btn.disabled = false;
                btn.textContent = 'Usar mi ubicacion';
            }, function () {
                btn.disabled = false;
                btn.textContent = 'Usar mi ubicacion';
                alert('No se pudo obtener la ubicacion GPS.');
            }, {
                enableHighAccuracy: true,
                timeout: 12000,
                maximumAge: 0
            });
        });
    })();
</script>
<script>
    (function () {
        var codigoSelect = document.getElementById('ruta_codigo_select');
        var rutaNombre = document.getElementById('ruta_nombre_readonly');
        if (!codigoSelect || !rutaNombre) return;

        function syncRutaDesdeCodigo() {
            var option = codigoSelect.options[codigoSelect.selectedIndex];
            if (!option || !option.value) {
                rutaNombre.value = '-';
                return;
            }
            rutaNombre.value = option.getAttribute('data-ruta-nombre') || '-';
        }

        codigoSelect.addEventListener('change', syncRutaDesdeCodigo);
        syncRutaDesdeCodigo();
    })();
</script>
