<style>
@media (max-width: 720px) {
  .proveedor-form-actions {
    display: grid;
    gap: 10px;
  }

  .proveedor-form-actions .btn {
    width: 100%;
    justify-content: center;
  }
}
</style>

<div class="grid grid-2">
  <div class="field"><label>Nombre *</label><input name="nombre" value="{{ old('nombre', $proveedor->nombre) }}" required>@error('nombre')<div class="error">{{ $message }}</div>@enderror</div>
  <div class="field"><label>NIT</label><input name="nit" value="{{ old('nit', $proveedor->nit) }}">@error('nit')<div class="error">{{ $message }}</div>@enderror</div>
</div>
<div class="grid grid-3">
  <div class="field"><label>Teléfono</label><input name="telefono" value="{{ old('telefono', $proveedor->telefono) }}"></div>
  <div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email', $proveedor->email) }}"></div>
  <div class="field"><label>Estado</label><select name="estado"><option value="activo" @selected(old('estado',$proveedor->estado ?? 'activo')==='activo')>Activo</option><option value="inactivo" @selected(old('estado',$proveedor->estado)==='inactivo')>Inactivo</option></select></div>
</div>
<div class="field"><label>Dirección</label><input name="direccion" value="{{ old('direccion', $proveedor->direccion) }}"></div>
<div class="actions proveedor-form-actions"><button class="btn btn-primary" type="submit">Guardar</button><a class="btn" href="{{ route('compras.proveedores.index') }}">Cancelar</a></div>
