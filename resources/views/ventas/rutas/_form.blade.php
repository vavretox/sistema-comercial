<div class="grid grid-3">
    <div class="field">
        <label>Codigo *</label>
        <input name="codigo" value="{{ old('codigo', $ruta->codigo) }}" required>
        @error('codigo')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Nombre *</label>
        <input name="nombre" value="{{ old('nombre', $ruta->nombre) }}" required>
        @error('nombre')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Vendedor asignado</label>
        <select name="vendedor_id">
            <option value="">Sin vendedor</option>
            @foreach($vendedores as $v)
                <option value="{{ $v->id }}" @selected((string) old('vendedor_id', $ruta->vendedor_id) === (string) $v->id)>
                    {{ $v->display_name ?? $v->name }} ({{ $v->email }})
                </option>
            @endforeach
        </select>
        @error('vendedor_id')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="grid grid-2">
    <div class="field">
        <label>Descripcion</label>
        <textarea name="descripcion">{{ old('descripcion', $ruta->descripcion) }}</textarea>
        @error('descripcion')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Estado</label>
        <select name="activo">
            <option value="1" @selected((string) old('activo', $ruta->activo ? '1' : '0') === '1')>Activa</option>
            <option value="0" @selected((string) old('activo', $ruta->activo ? '1' : '0') === '0')>Inactiva</option>
        </select>
        @error('activo')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="field">
    <label>Clientes de esta ruta</label>
    <select name="cliente_ids[]" multiple size="14">
        @foreach($clientes as $cliente)
            <option value="{{ $cliente->id }}" @selected(in_array($cliente->id, old('cliente_ids', $clientesAsignados ?? []), true))>
                {{ $cliente->nombre }} | CI {{ $cliente->ci ?: '-' }} | NIT {{ $cliente->nit ?: '-' }}
            </option>
        @endforeach
    </select>
    <div class="help">Mantener presionada tecla CTRL para seleccionar multiples clientes.</div>
    @error('cliente_ids')<div class="error">{{ $message }}</div>@enderror
    @error('cliente_ids.*')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="actions">
    <button class="btn btn-primary" type="submit">Guardar</button>
    <a class="btn" href="{{ route('ventas.rutas.index') }}">Cancelar</a>
</div>

