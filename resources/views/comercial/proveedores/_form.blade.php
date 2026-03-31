@php($isEditing = filled($proveedor->id))

<style>
    .form-intro {
        display: grid;
        gap: 14px;
        margin-bottom: 16px;
    }

    .form-intro-card {
        border: 1px solid #dbe5f0;
        background: linear-gradient(135deg, #fffaf2 0%, #fff4df 100%);
        border-radius: 16px;
        padding: 18px 20px;
    }

    .form-intro-card h2 {
        margin: 0 0 6px;
        font-size: 1.05rem;
    }

    .form-intro-card p {
        margin: 0;
        color: #6f6a52;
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
</style>

<div class="form-intro">
    <div class="form-intro-card">
        <h2>Registro rapido de proveedor</h2>
        <p>Empieza con lo minimo para poder comprar. Los datos de contacto extendido, ubicacion y observaciones quedan como apoyo, no como barrera.</p>
    </div>
</div>

<div class="form-section-card">
    <div class="form-section-head">
        <h3>Datos principales</h3>
        <p>Estos campos cubren el uso diario del modulo de compras.</p>
    </div>

    <div class="grid grid-3">
        <div class="field">
            <label>Nombre comercial *</label>
            <input name="nombre" value="{{ old('nombre', $proveedor->nombre) }}" required>
            @error('nombre')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label>Contacto</label>
            <input name="contacto" value="{{ old('contacto', $proveedor->contacto) }}" placeholder="Persona o area de contacto">
            @error('contacto')<div class="error">{{ $message }}</div>@enderror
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
            <input name="telefono" value="{{ old('telefono', $proveedor->telefono) }}" placeholder="Numero principal">
            @error('telefono')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', $proveedor->email) }}" placeholder="compras@proveedor.com">
            @error('email')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label>Ciudad</label>
            <input name="ciudad" value="{{ old('ciudad', $proveedor->ciudad) }}">
            @error('ciudad')<div class="error">{{ $message }}</div>@enderror
        </div>
    </div>
</div>

<div class="form-optional">
    <details @if($errors->any()) open @endif>
        <summary>
            <div>
                Datos opcionales y administrativos
                <span>Razon social, NIT, gerencia, direccion ampliada y observaciones.</span>
            </div>
            <strong>Expandir</strong>
        </summary>
        <div class="form-optional-body">
            <div class="form-section-card" style="margin-top:16px;">
                <div class="form-section-head">
                    <h3>Datos fiscales</h3>
                    <p>Util para documentos, acuerdos formales o control tributario.</p>
                </div>

                <div class="grid grid-3">
                    <div class="field">
                        <label>Razon social</label>
                        <input name="razon_social" value="{{ old('razon_social', $proveedor->razon_social) }}">
                        @error('razon_social')<div class="error">{{ $message }}</div>@enderror
                    </div>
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
                </div>
            </div>

            <div class="form-section-card">
                <div class="form-section-head">
                    <h3>Contacto extendido</h3>
                    <p>Llena esta parte solo si realmente la usas para seguimiento de compras.</p>
                </div>

                <div class="grid grid-3">
                    <div class="field">
                        <label>Telefono secundario</label>
                        <input name="telefono_secundario" value="{{ old('telefono_secundario', $proveedor->telefono_secundario) }}">
                        @error('telefono_secundario')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label>Pais</label>
                        <input name="pais" value="{{ old('pais', $proveedor->pais) }}">
                        @error('pais')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label>Sitio web</label>
                        <input name="sitio_web" value="{{ old('sitio_web', $proveedor->sitio_web) }}" placeholder="https://...">
                        @error('sitio_web')<div class="error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="grid grid-2">
                    <div class="field">
                        <label>Direccion</label>
                        <input name="direccion" value="{{ old('direccion', $proveedor->direccion) }}">
                        @error('direccion')<div class="error">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label>Observaciones</label>
                        <textarea name="observaciones">{{ old('observaciones', $proveedor->observaciones) }}</textarea>
                        @error('observaciones')<div class="error">{{ $message }}</div>@enderror
                    </div>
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
    <a class="btn" href="{{ route('comercial.proveedores.index') }}">Cancelar</a>
</div>
