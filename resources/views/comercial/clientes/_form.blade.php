@php($isEditing = filled($cliente->id))

<style>
    .form-intro {
        display: grid;
        gap: 14px;
        margin-bottom: 16px;
    }

    .form-intro-card {
        border: 1px solid #dbe5f0;
        background: linear-gradient(135deg, #f8fbff 0%, #eef5ff 100%);
        border-radius: 16px;
        padding: 18px 20px;
    }

    .form-intro-card h2 {
        margin: 0 0 6px;
        font-size: 1.05rem;
    }

    .form-intro-card p {
        margin: 0;
        color: #58708f;
        line-height: 1.5;
    }

    .form-section-card {
        border: 1px solid #e5edf5;
        border-radius: 16px;
        padding: 18px;
        background: #fff;
    }

    .form-section-card + .form-section-card {
        margin-top: 14px;
    }

    .form-section-head {
        margin-bottom: 14px;
    }

    .form-section-head h3 {
        margin: 0 0 4px;
        font-size: 1rem;
    }

    .form-section-head p {
        margin: 0;
        color: #6b7f95;
        font-size: .92rem;
    }

    .form-optional details {
        border: 1px solid #dfe8f2;
        border-radius: 16px;
        background: #fbfdff;
        padding: 0;
        overflow: hidden;
    }

    .form-optional summary {
        list-style: none;
        cursor: pointer;
        padding: 16px 18px;
        font-weight: 700;
        color: #23415f;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .form-optional summary::-webkit-details-marker {
        display: none;
    }

    .form-optional summary span {
        display: block;
        font-size: .86rem;
        font-weight: 500;
        color: #6a8199;
        margin-top: 2px;
    }

    .form-optional-body {
        padding: 0 18px 18px;
        border-top: 1px solid #e6eef7;
    }

    .form-inline-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }

    @media (max-width: 900px) {
        .form-intro,
        .form-inline-actions {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="form-intro">
    <div class="form-intro-card">
        <h2>Alta rapida de cliente</h2>
        <p>Empieza con los datos minimos para vender o cobrar. La parte de credito, ubicacion y datos fiscales queda mas abajo si la necesitas.</p>
    </div>
</div>

<div class="form-section-card">
    <div class="form-section-head">
        <h3>Datos principales</h3>
        <p>Con esto ya puedes registrar al cliente y usarlo en ventas.</p>
    </div>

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
                <option value="MINORISTA" @selected(old('tipo_cliente', $cliente->tipo_cliente ?? 'MINORISTA') === 'MINORISTA')>Minorista</option>
                <option value="MAYORISTA" @selected(old('tipo_cliente', $cliente->tipo_cliente ?? 'MINORISTA') === 'MAYORISTA')>Mayorista</option>
            </select>
            @error('tipo_cliente')<div class="error">{{ $message }}</div>@enderror
        </div>
    </div>

    <div class="grid grid-3">
        <div class="field">
            <label>Telefono</label>
            <input name="telefono" value="{{ old('telefono', $cliente->telefono) }}" placeholder="Numero principal">
            @error('telefono')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', $cliente->email) }}" placeholder="cliente@correo.com">
            @error('email')<div class="error">{{ $message }}</div>@enderror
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

    <div class="field">
        <label>Direccion</label>
        <input name="direccion" value="{{ old('direccion', $cliente->direccion) }}" placeholder="Barrio, calle, referencia corta">
        @error('direccion')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="form-optional">
    <details @if($errors->any()) open @endif>
        <summary>
            <div>
                Datos opcionales y control comercial
                <span>Ruta, credito, ubicacion GPS, datos fiscales y empresa.</span>
            </div>
            <strong>Expandir</strong>
        </summary>
        <div class="form-optional-body">
            <div class="form-section-card" style="margin-top:16px;">
                <div class="form-section-head">
                    <h3>Ruta y credito</h3>
                    <p>Solo llena esta parte si trabajas con vendedores en ruta o credito del cliente.</p>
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
                        <div class="help">Selecciona un codigo ya creado en Rutas.</div>
                        @error('ruta_codigo')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label>Ruta de venta</label>
                        <input id="ruta_nombre_readonly" value="{{ $cliente->rutaVenta?->nombre ?? '-' }}" readonly>
                        <div class="help">Se completa automaticamente segun el codigo elegido.</div>
                    </div>
                    <div class="field">
                        <label>Limite de credito</label>
                        <input type="number" min="0" step="0.01" name="limite_credito" value="{{ old('limite_credito', $cliente->limite_credito ?? 0) }}">
                        <label class="filter-check" style="margin-top:8px;">
                            <input type="checkbox" name="credito_sin_limite" value="1" @checked(old('credito_sin_limite', $cliente->credito_sin_limite ?? false))>
                            <span>Este cliente trabaja sin limite de credito</span>
                        </label>
                        <div class="help">Si activas esta opcion, el monto del limite se ignora al vender a credito.</div>
                        @error('limite_credito')<div class="error">{{ $message }}</div>@enderror
                        @error('credito_sin_limite')<div class="error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="grid grid-3">
                    <div class="field">
                        <label>Deuda manual</label>
                        <input type="number" min="0" step="0.01" name="deuda_manual" value="{{ old('deuda_manual', $cliente->deuda_manual ?? 0) }}">
                        <div class="help">Se suma a la deuda generada por ventas.</div>
                        @error('deuda_manual')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label>Deuda actual total</label>
                        <input value="Bs {{ number_format((float) ($cliente->deuda_total ?? 0), 2) }}" readonly>
                        <div class="help">Incluye deuda manual y saldos pendientes.</div>
                    </div>
                </div>
            </div>

            <div class="form-section-card">
                <div class="form-section-head">
                    <h3>Empresa y datos fiscales</h3>
                    <p>Util para facturacion, clientes institucionales o control documental.</p>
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
            </div>

            <div class="form-section-card">
                <div class="form-section-head">
                    <h3>Ubicacion GPS</h3>
                    <p>Llena esta parte solo si quieres ubicar al cliente en mapa o usarlo en ruta movil.</p>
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
                        <input id="gps_referencia" name="gps_referencia" value="{{ old('gps_referencia', $cliente->gps_referencia) }}" placeholder="Frente a plaza, tienda principal...">
                        @error('gps_referencia')<div class="error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-inline-actions">
                    <button type="button" class="btn" id="btn-ubicar-gps">Usar mi ubicacion</button>
                    <span class="help">Completa latitud y longitud con la ubicacion actual del navegador.</span>
                </div>
            </div>
        </div>
    </details>
</div>

<div class="actions">
    @unless($isEditing)
        <button class="btn" type="submit" name="create_another" value="1">Guardar y crear otro</button>
    @endunless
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
