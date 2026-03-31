@extends('layouts.app')

@section('content')
<style>
.solicitud-hero {
  border:1px solid #dbe5f0;
  background:linear-gradient(135deg, #f8fbff 0%, #eef5ff 100%);
  border-radius:16px;
  padding:18px 20px;
}

.solicitud-hero h2 {
  margin:0 0 6px;
  font-size:1.05rem;
}

.solicitud-hero p {
  margin:0;
  color:#58708f;
  line-height:1.5;
}

.solicitud-section {
  border:1px solid #e5edf5;
  border-radius:16px;
  padding:18px;
  background:#fff;
}

.solicitud-section h3 {
  margin:0 0 6px;
}

.solicitud-section p {
  margin:0 0 14px;
  color:#6b7f95;
  font-size:.92rem;
}

@media (max-width: 900px) {
  .solicitud-items-table table { min-width: 920px; }
}
</style>

<div class="stack-14">
  <div class="card">
    <div class="page-header">
      <div>
        <h1>Nueva solicitud de compra</h1>
        <div class="page-subtitle">Registra faltantes de abastecimiento sin perder tiempo en campos innecesarios.</div>
      </div>
      <a class="btn" href="{{ route('compras.solicitudes.index') }}">Volver</a>
    </div>

    <div class="solicitud-hero" style="margin-top:14px;">
      <h2>Flujo recomendado</h2>
      <p>Primero elige el almacen para cargar sugerencias de stock bajo. Luego ajusta solo las cantidades que realmente quieres solicitar y agrega observaciones si hacen falta.</p>
    </div>
  </div>

  <div class="card">
    <form method="GET" class="searchbar">
      <select name="almacen_id">
        <option value="">Todos los almacenes</option>
        @foreach($almacenes as $almacen)
          <option value="{{ $almacen->id }}" @selected((string) $almacenId === (string) $almacen->id)>{{ $almacen->nombre }}</option>
        @endforeach
      </select>
      <div class="filter-actions">
        <button class="btn">Recargar sugerencias</button>
      </div>
    </form>
    <div class="help" style="margin-top:8px;">Cambia el almacen si quieres revisar faltantes de una ubicacion especifica.</div>
  </div>

  <form method="POST" action="{{ route('compras.solicitudes.store') }}" class="stack-14">
    @csrf

    <div class="solicitud-section">
      <h3>Datos principales</h3>
      <p>Solo necesitas definir el alcance general de la solicitud.</p>

      <div class="grid grid-2">
        <div class="field">
          <label>Almacen</label>
          <select name="almacen_id">
            <option value="">Todos</option>
            @foreach($almacenes as $almacen)
              <option value="{{ $almacen->id }}" @selected((string) old('almacen_id', $almacenId) === (string) $almacen->id)>{{ $almacen->nombre }}</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label>Observacion</label>
          <input name="observacion" value="{{ old('observacion') }}" placeholder="Motivo general o comentario para compras">
        </div>
      </div>
    </div>

    <div class="solicitud-section">
      <div class="row-between" style="margin-bottom:8px;">
        <div>
          <h3 style="margin:0;">Productos solicitados</h3>
          <p style="margin:4px 0 0;">Empieza con las sugerencias por stock bajo y agrega filas manuales si hace falta.</p>
        </div>
        <button type="button" class="btn" onclick="agregarFilaSolicitud()">+ Agregar manual</button>
      </div>

      <div class="table-wrap solicitud-items-table">
        <table>
          <thead>
            <tr>
              <th>Producto</th>
              <th>Stock actual</th>
              <th>Stock minimo</th>
              <th>Cantidad sugerida</th>
              <th>Observacion</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="solicitud-items-body">
            @foreach($productosBajoStock as $i => $row)
              <tr>
                <td>
                  <select name="items[{{ $i }}][producto_id]" required>
                    @foreach($productos as $p)
                      <option value="{{ $p->id }}" @selected($p->id === $row['producto']->id)>{{ $p->codigo }} - {{ $p->nombre }}</option>
                    @endforeach
                  </select>
                </td>
                <td><input name="items[{{ $i }}][stock_actual]" type="number" step="0.0001" value="{{ number_format((float) $row['stock_actual'], 4, '.', '') }}"></td>
                <td><input name="items[{{ $i }}][stock_minimo]" type="number" step="0.0001" value="{{ number_format((float) $row['stock_minimo'], 4, '.', '') }}"></td>
                <td><input name="items[{{ $i }}][cantidad_sugerida]" type="number" step="0.0001" min="0.0001" value="{{ max(1, (float) $row['cantidad_sugerida']) }}" required></td>
                <td><input name="items[{{ $i }}][observacion]" placeholder="Stock bajo minimo"></td>
                <td><button type="button" class="btn btn-danger" onclick="this.closest('tr').remove()">Quitar</button></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      @error('items')<div class="error">{{ $message }}</div>@enderror
    </div>

    <div class="actions">
      <button type="submit" class="btn btn-primary">Guardar solicitud</button>
      <a href="{{ route('compras.solicitudes.index') }}" class="btn">Cancelar</a>
    </div>
  </form>
</div>

<template id="solicitud-row-template">
  <tr>
    <td>
      <select data-name="producto_id" required>
        <option value="">Seleccione</option>
        @foreach($productos as $p)
          <option value="{{ $p->id }}">{{ $p->codigo }} - {{ $p->nombre }}</option>
        @endforeach
      </select>
    </td>
    <td><input data-name="stock_actual" type="number" step="0.0001" value="0"></td>
    <td><input data-name="stock_minimo" type="number" step="0.0001" value="0"></td>
    <td><input data-name="cantidad_sugerida" type="number" step="0.0001" min="0.0001" value="1" required></td>
    <td><input data-name="observacion" placeholder="Observacion"></td>
    <td><button type="button" class="btn btn-danger" onclick="this.closest('tr').remove()">Quitar</button></td>
  </tr>
</template>
<script>
(() => {
  let idx = document.querySelectorAll('#solicitud-items-body tr').length;
  window.agregarFilaSolicitud = function () {
    const tbody = document.getElementById('solicitud-items-body');
    const clone = document.getElementById('solicitud-row-template').content.cloneNode(true);
    clone.querySelectorAll('[data-name]').forEach((el) => el.name = `items[${idx}][${el.dataset.name}]`);
    tbody.appendChild(clone);
    idx++;
  };
  if (idx === 0) agregarFilaSolicitud();
})();
</script>
@endsection
