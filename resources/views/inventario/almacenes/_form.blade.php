<style>
@media (max-width: 720px) {
  .almacen-form-actions {
    display: grid;
    gap: 10px;
  }

  .almacen-form-actions .btn {
    width: 100%;
    justify-content: center;
  }
}
</style>

<div class="grid grid-2">
  <div class="field"><label>Nombre *</label><input name="nombre" value="{{ old('nombre', $almacen->nombre) }}" required>@error('nombre')<div class="error">{{ $message }}</div>@enderror</div>
  <div class="field"><label>Código *</label><input name="codigo" value="{{ old('codigo', $almacen->codigo) }}" required>@error('codigo')<div class="error">{{ $message }}</div>@enderror</div>
</div>
<div class="field"><label>Dirección</label><input name="direccion" value="{{ old('direccion', $almacen->direccion) }}">@error('direccion')<div class="error">{{ $message }}</div>@enderror</div>
<label class="check-card"><input type="checkbox" name="activo" value="1" @checked(old('activo', $almacen->activo ?? true))> <span>Activo</span></label>
<div class="actions almacen-form-actions"><button class="btn btn-primary" type="submit">Guardar</button><a class="btn" href="{{ route('inventario.almacenes.index') }}">Cancelar</a></div>
