<div class="grid grid-2">
  <div class="field"><label>Nombre *</label><input name="nombre" value="{{ old('nombre', $cliente->nombre) }}" required>@error('nombre')<div class="error">{{ $message }}</div>@enderror</div>
  <div class="field"><label>NIT/CI</label><input name="nit_ci" value="{{ old('nit_ci', $cliente->nit_ci) }}"></div>
</div>
<div class="grid grid-3">
  <div class="field"><label>Teléfono</label><input name="telefono" value="{{ old('telefono', $cliente->telefono) }}"></div>
  <div class="field"><label>Email</label><input type="email" name="email" value="{{ old('email', $cliente->email) }}"></div>
  <div class="field"><label>Límite crédito</label><input type="number" min="0" step="0.01" name="limite_credito" value="{{ old('limite_credito', $cliente->limite_credito ?? 0) }}"></div>
</div>
<div class="grid grid-2">
  <div class="field"><label>Dirección</label><input name="direccion" value="{{ old('direccion', $cliente->direccion) }}"></div>
  <div class="field"><label>Estado</label><select name="estado"><option value="activo" @selected(old('estado',$cliente->estado ?? 'activo')==='activo')>Activo</option><option value="inactivo" @selected(old('estado',$cliente->estado)==='inactivo')>Inactivo</option></select></div>
</div>
<div class="actions"><button class="btn btn-primary" type="submit">Guardar</button><a class="btn" href="{{ route('ventas.clientes.index') }}">Cancelar</a></div>
