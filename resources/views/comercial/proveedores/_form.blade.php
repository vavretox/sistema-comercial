<div class="grid grid-2">
    <div class="field">
        <label>Nombre comercial *</label>
        <input name="nombre" value="{{ old('nombre', $proveedor->nombre) }}" required>
        @error('nombre')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Razon social</label>
        <input name="razon_social" value="{{ old('razon_social', $proveedor->razon_social) }}">
        @error('razon_social')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="grid grid-3">
    <div class="field">
        <label>NIT</label>
        <input name="nit" value="{{ old('nit', $proveedor->nit) }}">
        @error('nit')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Gerente general</label>
        <input name="gerente_general" value="{{ old('gerente_general', $proveedor->gerente_general) }}">
        @error('gerente_general')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Estado</label>
        <select name="estado">
            <option value="activo" @selected(old('estado', $proveedor->estado ?? 'activo') === 'activo')>Activo</option>
            <option value="inactivo" @selected(old('estado', $proveedor->estado) === 'inactivo')>Inactivo</option>
        </select>
        @error('estado')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="grid grid-3">
    <div class="field">
        <label>Telefono principal</label>
        <input name="telefono" value="{{ old('telefono', $proveedor->telefono) }}">
        @error('telefono')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Telefono secundario</label>
        <input name="telefono_secundario" value="{{ old('telefono_secundario', $proveedor->telefono_secundario) }}">
        @error('telefono_secundario')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Contacto</label>
        <input name="contacto" value="{{ old('contacto', $proveedor->contacto) }}">
        @error('contacto')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="grid grid-3">
    <div class="field">
        <label>Email</label>
        <input type="email" name="email" value="{{ old('email', $proveedor->email) }}">
        @error('email')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Ciudad</label>
        <input name="ciudad" value="{{ old('ciudad', $proveedor->ciudad) }}">
        @error('ciudad')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Pais</label>
        <input name="pais" value="{{ old('pais', $proveedor->pais) }}">
        @error('pais')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="grid grid-2">
    <div class="field">
        <label>Direccion</label>
        <input name="direccion" value="{{ old('direccion', $proveedor->direccion) }}">
        @error('direccion')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Sitio web</label>
        <input name="sitio_web" value="{{ old('sitio_web', $proveedor->sitio_web) }}">
        @error('sitio_web')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="field">
    <label>Observaciones</label>
    <textarea name="observaciones">{{ old('observaciones', $proveedor->observaciones) }}</textarea>
    @error('observaciones')<div class="error">{{ $message }}</div>@enderror
</div>

<div class="actions">
    <button class="btn btn-primary" type="submit">Guardar</button>
    <a class="btn" href="{{ route('comercial.proveedores.index') }}">Cancelar</a>
</div>

