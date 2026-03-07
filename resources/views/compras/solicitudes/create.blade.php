@extends('layouts.app')
@section('content')
<div class="card">
  <div class="page-header">
    <div>
      <h1>Nueva solicitud de compra</h1>
      <div class="page-subtitle">Genera una solicitud interna desde necesidades de stock</div>
    </div>
    <a class="btn" href="{{ route('compras.solicitudes.index') }}">Volver</a>
  </div>

  <form method="GET" class="searchbar" style="margin:12px 0 14px;">
    <select name="almacen_id">
      <option value="">Todos los almacenes</option>
      @foreach($almacenes as $almacen)
        <option value="{{ $almacen->id }}" @selected((string) $almacenId === (string) $almacen->id)>{{ $almacen->nombre }}</option>
      @endforeach
    </select>
    <button class="btn">Recargar sugerencias</button>
  </form>

  <form method="POST" action="{{ route('compras.solicitudes.store') }}">
    @csrf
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
        <input name="observacion" value="{{ old('observacion') }}" placeholder="Motivo general de la solicitud">
      </div>
    </div>

    <div class="row-between" style="margin:12px 0 8px;">
      <strong>Productos solicitados</strong>
      <button type="button" class="btn" onclick="agregarFilaSolicitud()">+ Agregar manual</button>
    </div>

    <div class="table-wrap">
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
                    <option value="{{ $p->id }}" @selected($p->id === $row['producto']->id)>{{ $p->sku }} - {{ $p->nombre }}</option>
                  @endforeach
                </select>
              </td>
              <td><input name="items[{{ $i }}][stock_actual]" type="number" step="0.0001" value="{{ number_format((float)$row['stock_actual'], 4, '.', '') }}"></td>
              <td><input name="items[{{ $i }}][stock_minimo]" type="number" step="0.0001" value="{{ number_format((float)$row['stock_minimo'], 4, '.', '') }}"></td>
              <td><input name="items[{{ $i }}][cantidad_sugerida]" type="number" step="0.0001" min="0.0001" value="{{ max(1, (float)$row['cantidad_sugerida']) }}" required></td>
              <td><input name="items[{{ $i }}][observacion]" placeholder="Stock bajo minimo"></td>
              <td><button type="button" class="btn btn-danger" onclick="this.closest('tr').remove()">Quitar</button></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @error('items')<div class="error">{{ $message }}</div>@enderror

    <div class="actions" style="margin-top:14px;">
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
          <option value="{{ $p->id }}">{{ $p->sku }} - {{ $p->nombre }}</option>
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

