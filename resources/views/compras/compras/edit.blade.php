@extends('layouts.app')
@php
  $itemsInicialesCompra = old('items', $compra->detalles->map(function ($d) {
    return [
      'producto_id' => $d->producto_id,
      'presentacion_id' => $d->presentacion_id,
      'cantidad' => (float) ($d->cantidad_presentacion ?? $d->cantidad),
      'costo_unitario' => (float) ($d->costo_unitario_presentacion ?? $d->costo_unitario),
      'fecha_vencimiento' => $d->fecha_vencimiento?->format('Y-m-d'),
    ];
  })->values()->all());
@endphp
@section('content')
<div class="card">
  <h1>Editar compra {{ $compra->numero }}</h1>
  <form method="POST" action="{{ route('compras.compras.update', $compra) }}">
    @csrf
    @method('PUT')
    <div class="grid grid-3">
      <div class="field"><label>Proveedor *</label><select name="proveedor_id" required><option value="">Seleccione</option>@foreach($proveedores as $p)<option value="{{ $p->id }}" @selected(old('proveedor_id', $compra->proveedor_id)==$p->id)>{{ $p->nombre }}</option>@endforeach</select>@error('proveedor_id')<div class="error">{{ $message }}</div>@enderror<div style="margin-top:6px;"><a class="btn" href="{{ route('comercial.proveedores.create') }}" target="_blank">+ Nuevo proveedor</a></div></div>
      <div class="field"><label>Almacen *</label><select name="almacen_id" required><option value="">Seleccione</option>@foreach($almacenes as $a)<option value="{{ $a->id }}" @selected(old('almacen_id', $compra->almacen_id)==$a->id)>{{ $a->nombre }}</option>@endforeach</select>@error('almacen_id')<div class="error">{{ $message }}</div>@enderror</div>
      <div class="field"><label>Fecha *</label><input type="date" name="fecha" value="{{ old('fecha', $compra->fecha?->format('Y-m-d')) }}" required>@error('fecha')<div class="error">{{ $message }}</div>@enderror</div>
    </div>
    <div class="field"><label>Observacion</label><input name="observacion" value="{{ old('observacion', $compra->observacion) }}"></div>

    <div class="row-between" style="margin:14px 0 8px;">
      <div>
        <strong>Detalle de compra</strong>
        <div class="help">Cantidad y costo se registran por presentacion (bolsa/caja/unidad).</div>
      </div>
      <div class="actions">
        <a class="btn" href="{{ route('inventario.productos.create') }}" target="_blank" rel="noopener">+ Crear producto</a>
        <button type="button" class="btn" onclick="addRow('compra-items-body','compra-row-template')">+ Agregar item</button>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead><tr><th>Codigo</th><th>Producto</th><th>Presentacion</th><th>Cant. presentacion</th><th>Factor</th><th>Unid. base</th><th>Costo unitario (presentacion)</th><th>Vencimiento</th><th>Subtotal</th><th></th></tr></thead>
        <tbody id="compra-items-body"></tbody>
      </table>
    </div>
    @error('items')<div class="error">{{ $message }}</div>@enderror
    @error('items.*.fecha_vencimiento')<div class="error">{{ $message }}</div>@enderror

    <div class="grid grid-2" style="margin-top:12px; max-width:480px; margin-left:auto;">
      <div class="field"><label>Subtotal</label><input id="compra-subtotal" type="text" value="0.00" readonly></div>
      <div class="field"><label>Total</label><input id="compra-total" type="text" value="0.00" readonly></div>
    </div>

    <div class="actions" style="margin-top:14px;">
      <button class="btn" type="submit" name="estado" value="borrador">Guardar cambios</button>
      <button class="btn btn-primary" type="submit" name="estado" value="confirmada">Guardar y confirmar</button>
      <a class="btn" href="{{ route('compras.compras.show', $compra) }}">Cancelar</a>
    </div>
  </form>
</div>

<template id="compra-row-template">
<tr>
  <td><input type="text" data-code-search placeholder="Codigo o producto"></td>
  <td>
    <select data-name="producto_id" required>
      <option value="">Seleccione</option>
      @foreach($productos as $producto)
        <option value="{{ $producto->id }}" data-sku="{{ $producto->sku }}" data-barcode="{{ $producto->codigo_barras }}" data-name="{{ $producto->nombre }}" data-presentaciones='@json($producto->presentaciones->map(fn($p) => ["id" => $p->id, "nombre" => $p->nombre, "factor" => (float) $p->factor_unidades])->values()->all())'>{{ $producto->sku }} - {{ $producto->nombre }}</option>
      @endforeach
    </select>
  </td>
  <td>
    <select data-name="presentacion_id" required>
      <option value="">Seleccione</option>
    </select>
  </td>
  <td><input data-name="cantidad" type="number" step="0.0001" min="0.0001" value="1" required></td>
  <td><input type="text" data-factor value="1.0000" readonly></td>
  <td><input type="text" data-base-units value="1.0000" readonly></td>
  <td><input data-name="costo_unitario" type="number" step="0.0001" min="0" value="0" required></td>
  <td>
    <input data-name="fecha_vencimiento" type="date">
    <div class="help">Opcional</div>
  </td>
  <td><input type="text" data-line-total value="0.00" readonly></td>
  <td><button type="button" class="btn btn-danger" onclick="removeCompraRow(this)">Quitar</button></td>
</tr>
</template>
<script>
(function(){
  let idx = 0;
  const initialItems = @json($itemsInicialesCompra);
  function factorFila(row) {
    const sel = row.querySelector('[data-name="presentacion_id"]');
    if (!sel) return 1;
    const opt = sel.options[sel.selectedIndex];
    const factor = parseFloat(opt?.dataset?.factor || '1');
    return Number.isFinite(factor) && factor > 0 ? factor : 1;
  }

  function recalcCompraTotals() {
    let subtotal = 0;
    document.querySelectorAll('#compra-items-body tr').forEach((row) => {
      const qty = parseFloat(row.querySelector('[data-name="cantidad"]')?.value || 0);
      const cost = parseFloat(row.querySelector('[data-name="costo_unitario"]')?.value || 0);
      const factor = factorFila(row);
      const baseUnits = Math.max(0, (isFinite(qty) ? qty : 0) * factor);
      const factorInput = row.querySelector('[data-factor]');
      const baseInput = row.querySelector('[data-base-units]');
      if (factorInput) factorInput.value = factor.toFixed(4);
      if (baseInput) baseInput.value = baseUnits.toFixed(4);
      const line = Math.round(((isFinite(qty) ? qty : 0) * (isFinite(cost) ? cost : 0)) * 100) / 100;
      const lineInput = row.querySelector('[data-line-total]');
      if (lineInput) lineInput.value = line.toFixed(2);
      subtotal += line;
    });
    subtotal = Math.round(subtotal * 100) / 100;
    document.getElementById('compra-subtotal').value = subtotal.toFixed(2);
    document.getElementById('compra-total').value = subtotal.toFixed(2);
  }

  function cargarPresentaciones(row, selectedPresentationId = null) {
    const productoSelect = row.querySelector('[data-name="producto_id"]');
    const presentationSelect = row.querySelector('[data-name="presentacion_id"]');
    if (!productoSelect || !presentationSelect) return;

    const selectedProducto = productoSelect.options[productoSelect.selectedIndex];
    let presentaciones = [];
    try {
      presentaciones = JSON.parse(selectedProducto?.getAttribute('data-presentaciones') || '[]');
    } catch (_e) {
      presentaciones = [];
    }

    presentationSelect.innerHTML = '<option value="">Seleccione</option>';
    presentaciones.forEach((p) => {
      const opt = document.createElement('option');
      opt.value = String(p.id);
      opt.textContent = `${p.nombre} (${Number(p.factor || 1).toFixed(4)} und)`;
      opt.dataset.factor = String(Number(p.factor || 1).toFixed(4));
      if (selectedPresentationId != null && String(selectedPresentationId) === String(p.id)) {
        opt.selected = true;
      }
      presentationSelect.appendChild(opt);
    });
    recalcCompraTotals();
  }

  window.removeCompraRow = function(btn){
    const tbody = document.getElementById('compra-items-body');
    btn.closest('tr').remove();
    if (!tbody.querySelector('tr')) {
      addRow('compra-items-body','compra-row-template');
      return;
    }
    recalcCompraTotals();
  };

  window.addRow = function(tbodyId, templateId, values){
    const tbody = document.getElementById(tbodyId);
    const tpl = document.getElementById(templateId);
    const clone = tpl.content.cloneNode(true);
    clone.querySelectorAll('[data-name]').forEach(el => {
      el.name = `items[${idx}][${el.dataset.name}]`;
      if (values && values[el.dataset.name] != null) el.value = values[el.dataset.name];
      if (el.dataset.name === 'cantidad' || el.dataset.name === 'costo_unitario') el.addEventListener('input', recalcCompraTotals);
    });
    const row = clone.querySelector('tr');
    const select = row.querySelector('[data-name="producto_id"]');
    const codeInput = row.querySelector('[data-code-search]');
    if (select && codeInput) {
      codeInput.addEventListener('input', function () {
        const term = (this.value || '').trim().toLowerCase();
        if (!term) return;
        const match = Array.from(select.options).find(opt => {
          const sku = (opt.dataset.sku || '').toLowerCase();
          const barcode = (opt.dataset.barcode || '').toLowerCase();
          const name = (opt.dataset.name || '').toLowerCase();
          return sku === term || barcode === term || name.includes(term);
        });
        if (match) {
          select.value = match.value;
          cargarPresentaciones(row);
        }
      });
      select.addEventListener('change', function () {
        const selected = select.options[select.selectedIndex];
        if (selected && selected.value) {
          codeInput.value = selected.dataset.sku || codeInput.value;
        }
        cargarPresentaciones(row);
      });
      const presentationSelect = row.querySelector('[data-name="presentacion_id"]');
      if (presentationSelect) {
        presentationSelect.addEventListener('change', recalcCompraTotals);
      }
      if (values && values.producto_id) {
        const selected = Array.from(select.options).find(opt => String(opt.value) === String(values.producto_id));
        if (selected) codeInput.value = selected.dataset.sku || '';
      }
    }
    cargarPresentaciones(row, values ? values.presentacion_id : null);
    tbody.appendChild(clone);
    idx++;
    recalcCompraTotals();
  };

  if (initialItems.length) {
    initialItems.forEach(item => addRow('compra-items-body','compra-row-template', item));
  } else {
    addRow('compra-items-body','compra-row-template');
  }
})();
</script>
@endsection
