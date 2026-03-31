@php
    $proveedorSeleccionado = old('proveedor_id', $compra->proveedor_id ?? '');
    $almacenSeleccionado = old('almacen_id', $compra->almacen_id ?? ($almacenes->first()->id ?? ''));
    $fechaSeleccionada = old('fecha', $compra->fecha?->format('Y-m-d') ?? now()->toDateString());
    $observacionSeleccionada = old('observacion', $compra->observacion ?? '');
@endphp

<style>
@media (max-width: 768px) {
  .compras-create-table table { min-width: 920px; }
  .compras-create-totals {
    max-width: none !important;
    margin-left: 0 !important;
  }
}

.purchase-shell { display: grid; gap: 16px; }
.purchase-hero {
  display: grid;
  gap: 14px;
  padding: 18px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background:
    radial-gradient(circle at top right, rgba(34,197,94,.16), transparent 34%),
    radial-gradient(circle at top left, rgba(59,130,246,.16), transparent 30%),
    linear-gradient(135deg, rgba(15,23,42,.96), rgba(10,18,32,.96));
}
.purchase-hero h1, .purchase-hero p, .purchase-hero strong { color: #f8fafc; }
.purchase-kicker {
  font-size: 11px;
  font-weight: 800;
  letter-spacing: .14em;
  text-transform: uppercase;
  color: #93c5fd;
}
.purchase-steps {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}
.purchase-step {
  padding: 12px 14px;
  border: 1px solid rgba(148,163,184,.18);
  border-radius: 16px;
  background: rgba(255,255,255,.05);
}
.purchase-step span {
  display: block;
  margin-bottom: 4px;
  font-size: 11px;
  font-weight: 800;
  letter-spacing: .08em;
  text-transform: uppercase;
  color: #86efac;
}
.purchase-layout {
  display: grid;
  grid-template-columns: minmax(0, 1.7fr) minmax(300px, .9fr);
  gap: 16px;
}
.purchase-panel {
  display: grid;
  gap: 14px;
  padding: 16px;
  border: 1px solid var(--line);
  border-radius: 18px;
  background: linear-gradient(180deg, rgba(255,255,255,.03), rgba(255,255,255,.015));
}
.purchase-side-card { display: grid; gap: 14px; align-content: start; }
.purchase-side-note {
  padding: 14px;
  border: 1px dashed var(--line);
  border-radius: 16px;
  background: rgba(255,255,255,.02);
}
.purchase-side-note strong { display: block; margin-bottom: 6px; }
.purchase-advanced {
  border: 1px solid var(--line);
  border-radius: 14px;
  background: rgba(255,255,255,.02);
}
.purchase-advanced summary { cursor: pointer; padding: 12px 14px; font-weight: 700; }
.purchase-advanced-body { padding: 0 14px 14px; }
.purchase-inline-result { min-height: 18px; }
.purchase-inline-form.is-loading { opacity: .75; pointer-events: none; }
.purchase-inline-form.is-success {
  border-radius: 14px;
  box-shadow: inset 0 0 0 1px rgba(34,197,94,.35);
}
.purchase-empty-hint {
  padding: 14px;
  border: 1px dashed var(--line);
  border-radius: 14px;
  text-align: center;
}
@media (max-width: 980px) {
  .purchase-layout, .purchase-steps { grid-template-columns: 1fr; }
}
</style>

<div class="purchase-shell">
  <section class="purchase-hero">
    <div>
      <div class="purchase-kicker">Recepcion guiada</div>
      <h1 style="margin:0;">{{ $pageTitle }}</h1>
      <p style="margin:8px 0 0; max-width:720px;">
        Registra la compra en tres pasos: define el proveedor, agrega productos y confirma.
        El costo se guarda por unidad base para dejar el inventario consistente.
      </p>
    </div>
    <div class="purchase-steps">
      <div class="purchase-step">
        <span>Paso 1</span>
        <strong>Encabezado rapido</strong>
        <div class="help">Proveedor, almacen y fecha en un solo bloque.</div>
      </div>
      <div class="purchase-step">
        <span>Paso 2</span>
        <strong>Agregar items</strong>
        <div class="help">Busca por codigo o nombre y deja la presentacion sugerida.</div>
      </div>
      <div class="purchase-step">
        <span>Paso 3</span>
        <strong>Confirmar</strong>
        <div class="help">Revisa subtotal, observaciones y confirma cuando este lista.</div>
      </div>
    </div>
  </section>

  <form method="POST" action="{{ $formAction }}">
    @csrf
    @isset($httpMethod)
      @method($httpMethod)
    @endisset

    <div class="purchase-layout">
      <div class="purchase-panel">
        <div class="grid grid-3">
          <div class="field">
            <label>Proveedor *</label>
            <select name="proveedor_id" required>
              <option value="">Seleccione</option>
              @foreach($proveedores as $p)
                <option value="{{ $p->id }}" @selected((string) $proveedorSeleccionado === (string) $p->id)>{{ $p->nombre }}</option>
              @endforeach
            </select>
            @error('proveedor_id')<div class="error">{{ $message }}</div>@enderror
            <div style="margin-top:6px;">
              <a class="btn" href="{{ route('comercial.proveedores.create') }}" target="_blank" rel="noopener">+ Nuevo proveedor</a>
            </div>
          </div>
          <div class="field">
            <label>Almacen *</label>
            <select name="almacen_id" required>
              <option value="">Seleccione</option>
              @foreach($almacenes as $a)
                <option value="{{ $a->id }}" @selected((string) $almacenSeleccionado === (string) $a->id)>{{ $a->nombre }}</option>
              @endforeach
            </select>
            @error('almacen_id')<div class="error">{{ $message }}</div>@enderror
            <div class="help">Se precarga el primer almacen disponible para reducir pasos.</div>
          </div>
          <div class="field">
            <label>Fecha *</label>
            <input type="date" name="fecha" value="{{ $fechaSeleccionada }}" required>
            @error('fecha')<div class="error">{{ $message }}</div>@enderror
          </div>
        </div>

        <div class="row-between" style="margin-top:4px;">
          <div>
            <strong>Items de compra</strong>
            <div class="help">Usa codigo, codigo de barras o nombre. La fila calcula unidades base y subtotal automaticamente.</div>
          </div>
          <div class="actions">
            <a class="btn" href="{{ route('inventario.productos.create') }}" target="_blank" rel="noopener">+ Crear producto</a>
            <button type="button" class="btn" onclick="addRow('compra-items-body','compra-row-template')">+ Agregar item</button>
          </div>
        </div>

        <div class="table-wrap compras-create-table">
          <table>
            <thead>
              <tr>
                <th>Buscar</th>
                <th>Producto</th>
                <th>Presentacion</th>
                <th>Cant. presentacion</th>
                <th>Factor</th>
                <th>Unid. base</th>
                <th>Costo unitario</th>
                <th>Vencimiento</th>
                <th>Subtotal</th>
                <th></th>
              </tr>
            </thead>
            <tbody id="compra-items-body"></tbody>
          </table>
        </div>
        <div id="compra-empty-hint" class="purchase-empty-hint" style="display:none;">
          Agrega al menos un item para continuar con la compra.
        </div>

        @error('items')<div class="error">{{ $message }}</div>@enderror
        @error('items.*.fecha_vencimiento')<div class="error">{{ $message }}</div>@enderror
      </div>

      <aside class="purchase-side-card">
        <div class="purchase-panel">
          <div>
            <strong>Resumen rapido</strong>
            <div class="help">Revisa el impacto de la recepcion antes de guardar.</div>
          </div>
          <div class="grid grid-2 compras-create-totals">
            <div class="field">
              <label>Subtotal</label>
              <input id="compra-subtotal" type="text" value="0.00" readonly>
            </div>
            <div class="field">
              <label>Total</label>
              <input id="compra-total" type="text" value="0.00" readonly>
            </div>
          </div>
          <div class="purchase-side-note">
            <strong>Consejo</strong>
            <div class="help">Si recibes el mismo proveedor varias veces, deja esta pantalla abierta y repite solo los items. El resumen te ayuda a validar rapido antes de confirmar.</div>
          </div>
        </div>

        <details class="purchase-advanced">
          <summary>Opciones avanzadas</summary>
          <div class="purchase-advanced-body">
            <div class="field">
              <label>Observacion</label>
              <input name="observacion" value="{{ $observacionSeleccionada }}">
              <div class="help">Usa este campo para notas de recepcion, lote o condiciones especiales.</div>
            </div>
          </div>
        </details>

        <details class="purchase-advanced">
          <summary>Nuevo proveedor rapido</summary>
          <div class="purchase-advanced-body">
            <form id="quick-proveedor-form" class="grid grid-2 purchase-inline-form">
              @csrf
              <input type="hidden" name="estado" value="activo">
              <div class="field">
                <label>Nombre *</label>
                <input name="nombre" required>
              </div>
              <div class="field">
                <label>NIT</label>
                <input name="nit">
              </div>
              <div class="field">
                <label>Telefono</label>
                <input name="telefono">
              </div>
              <div class="field">
                <label>Ciudad</label>
                <input name="ciudad">
              </div>
              <div class="field" style="grid-column:1 / -1;">
                <label>Contacto</label>
                <input name="contacto">
              </div>
              <div class="actions" style="grid-column:1 / -1;">
                <button class="btn" type="submit">Crear proveedor</button>
                <div id="quick-proveedor-result" class="help purchase-inline-result"></div>
              </div>
            </form>
          </div>
        </details>

        <details class="purchase-advanced">
          <summary>Nuevo producto rapido</summary>
          <div class="purchase-advanced-body">
            <form id="quick-producto-compra-form" class="grid grid-2 purchase-inline-form">
              @csrf
              <div class="field">
                <label>Nombre *</label>
                <input name="nombre" required>
              </div>
              <div class="field">
                <label>Codigo</label>
                <input name="codigo" placeholder="Auto">
              </div>
              <div class="field">
                <label>Categoria *</label>
                <select name="categoria_id" required>
                  <option value="">Seleccione</option>
                  @foreach($categorias as $categoria)
                    <option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field">
                <label>Unidad *</label>
                <select name="unidad_medida_id" required>
                  <option value="">Seleccione</option>
                  @foreach($unidades as $unidad)
                    <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                  @endforeach
                </select>
              </div>
              <div class="field">
                <label>Costo compra</label>
                <input type="number" step="0.0001" min="0" name="precio_compra" value="0">
              </div>
              <div class="field">
                <label>Precio venta</label>
                <input type="number" step="0.0001" min="0" name="precio_venta_minorista" value="0">
              </div>
              <div class="actions" style="grid-column:1 / -1;">
                <button class="btn" type="submit">Crear producto</button>
                <div id="quick-producto-compra-result" class="help purchase-inline-result"></div>
              </div>
            </form>
          </div>
        </details>

        <div class="actions">
          <button class="btn" type="submit" name="estado" value="borrador">{{ $draftLabel }}</button>
          <button class="btn btn-primary" type="submit" name="estado" value="confirmada">{{ $confirmLabel }}</button>
          <a class="btn" href="{{ $cancelRoute }}">Cancelar</a>
        </div>
      </aside>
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
        <option value="{{ $producto->id }}" data-codigo="{{ $producto->codigo }}" data-barcode="{{ $producto->codigo_barras }}" data-name="{{ $producto->nombre }}" data-presentaciones='@json($producto->presentaciones->map(fn($p) => ["id" => $p->id, "nombre" => $p->nombre, "factor" => (float) $p->factor_unidades])->values()->all())'>{{ $producto->codigo }} - {{ $producto->nombre }}</option>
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
  const proveedorSelect = document.querySelector('select[name="proveedor_id"]');

  function syncCompraEmptyState() {
    const tbody = document.getElementById('compra-items-body');
    const emptyHint = document.getElementById('compra-empty-hint');
    if (!tbody || !emptyHint) return;
    emptyHint.style.display = tbody.querySelector('tr') ? 'none' : 'block';
  }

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
      const line = Math.round((baseUnits * (isFinite(cost) ? cost : 0)) * 100) / 100;
      const lineInput = row.querySelector('[data-line-total]');
      if (lineInput) lineInput.value = line.toFixed(2);
      subtotal += line;
    });

    subtotal = Math.round(subtotal * 100) / 100;
    const subtotalInput = document.getElementById('compra-subtotal');
    const totalInput = document.getElementById('compra-total');
    if (subtotalInput) subtotalInput.value = subtotal.toFixed(2);
    if (totalInput) totalInput.value = subtotal.toFixed(2);
    syncCompraEmptyState();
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

    if (presentationSelect.options.length > 1 && !presentationSelect.value) {
      presentationSelect.selectedIndex = 1;
    }

    recalcCompraTotals();
  }

  function setInlineMessage(node, message, isError = false) {
    if (!node) return;
    node.textContent = message || '';
    node.className = isError ? 'error purchase-inline-result' : 'help purchase-inline-result';
  }

  function setQuickFormState(form, state) {
    if (!form) return;
    form.classList.toggle('is-loading', state === 'loading');
    form.classList.toggle('is-success', state === 'success');
  }

  function appendProveedorOption(item) {
    if (!proveedorSelect || !item) return;
    const existing = Array.from(proveedorSelect.options).find(opt => String(opt.value) === String(item.id));
    if (existing) {
      existing.textContent = item.nombre;
      proveedorSelect.value = String(item.id);
      return;
    }
    const option = document.createElement('option');
    option.value = String(item.id);
    option.textContent = item.nombre;
    proveedorSelect.appendChild(option);
    proveedorSelect.value = String(item.id);
  }

  function appendProductoOption(item) {
    if (!item) return;
    const productSelectors = document.querySelectorAll('[data-name="producto_id"]');
    productSelectors.forEach((select) => {
      const existing = Array.from(select.options).find(opt => String(opt.value) === String(item.id));
      if (existing) {
        existing.textContent = `${item.codigo} - ${item.nombre}`;
        existing.dataset.codigo = item.codigo || '';
        existing.dataset.name = item.nombre || '';
        existing.dataset.presentaciones = JSON.stringify(item.presentaciones || []);
        return;
      }
      const option = document.createElement('option');
      option.value = String(item.id);
      option.textContent = `${item.codigo} - ${item.nombre}`;
      option.dataset.codigo = item.codigo || '';
      option.dataset.barcode = '';
      option.dataset.name = item.nombre || '';
      option.dataset.presentaciones = JSON.stringify(item.presentaciones || []);
      select.appendChild(option);
    });

    const templateSelect = document.getElementById('compra-row-template')?.content?.querySelector('[data-name="producto_id"]');
    if (templateSelect && !Array.from(templateSelect.options).some(opt => String(opt.value) === String(item.id))) {
      const option = document.createElement('option');
      option.value = String(item.id);
      option.textContent = `${item.codigo} - ${item.nombre}`;
      option.dataset.codigo = item.codigo || '';
      option.dataset.barcode = '';
      option.dataset.name = item.nombre || '';
      option.dataset.presentaciones = JSON.stringify(item.presentaciones || []);
      templateSelect.appendChild(option);
    }
  }

  async function submitQuickForm(form, url, resultNode, onSuccess) {
    const formData = new FormData(form);
    try {
      setQuickFormState(form, 'loading');
      setInlineMessage(resultNode, 'Guardando...');
      const response = await fetch(url, {
        method: 'POST',
        headers: { 'Accept': 'application/json' },
        body: formData,
      });
        const payload = await response.json();
        if (!response.ok) {
          const firstError = Object.values(payload.errors || {}).flat()[0] || payload.message || 'No se pudo guardar.';
          setQuickFormState(form, 'idle');
          setInlineMessage(resultNode, String(firstError), true);
          return;
        }
        onSuccess(payload.item);
        form.reset();
        setQuickFormState(form, 'success');
        setInlineMessage(resultNode, payload.message || 'Guardado.');
        setTimeout(() => setQuickFormState(form, 'idle'), 1200);
      } catch (_error) {
        setQuickFormState(form, 'idle');
        setInlineMessage(resultNode, 'No se pudo completar la solicitud.', true);
      }
    }

  window.removeCompraRow = function(btn){
    const tbody = document.getElementById('compra-items-body');
    btn.closest('tr').remove();
    if (!tbody.querySelector('tr')) {
      syncCompraEmptyState();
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
      if (values && values[el.dataset.name] != null) {
        el.value = values[el.dataset.name];
      }
      if (el.dataset.name === 'cantidad' || el.dataset.name === 'costo_unitario') {
        el.addEventListener('input', recalcCompraTotals);
      }
    });
    const row = clone.querySelector('tr');
    const select = row.querySelector('[data-name="producto_id"]');
    const codeInput = row.querySelector('[data-code-search]');
    if (select && codeInput) {
      codeInput.addEventListener('input', function () {
        const term = (this.value || '').trim().toLowerCase();
        if (!term) return;
        const match = Array.from(select.options).find(opt => {
          const codigo = (opt.dataset.codigo || '').toLowerCase();
          const barcode = (opt.dataset.barcode || '').toLowerCase();
          const name = (opt.dataset.name || '').toLowerCase();
          return codigo === term || barcode === term || name.includes(term);
        });
        if (match) {
          select.value = match.value;
          cargarPresentaciones(row);
        }
      });
      select.addEventListener('change', function () {
        const selected = select.options[select.selectedIndex];
        if (selected && selected.value) {
          codeInput.value = selected.dataset.codigo || codeInput.value;
        }
        cargarPresentaciones(row);
      });
      const presentationSelect = row.querySelector('[data-name="presentacion_id"]');
      if (presentationSelect) {
        presentationSelect.addEventListener('change', recalcCompraTotals);
      }
      if (values && values.producto_id) {
        const selected = Array.from(select.options).find(opt => String(opt.value) === String(values.producto_id));
        if (selected) codeInput.value = selected.dataset.codigo || '';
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

  const quickProveedorForm = document.getElementById('quick-proveedor-form');
  const quickProveedorResult = document.getElementById('quick-proveedor-result');
  quickProveedorForm?.addEventListener('submit', function (event) {
    event.preventDefault();
    submitQuickForm(this, @json(route('comercial.proveedores.quick-store')), quickProveedorResult, appendProveedorOption);
  });

  const quickProductoForm = document.getElementById('quick-producto-compra-form');
  const quickProductoResult = document.getElementById('quick-producto-compra-result');
  quickProductoForm?.addEventListener('submit', function (event) {
    event.preventDefault();
    submitQuickForm(this, @json(route('inventario.productos.quick-store')), quickProductoResult, function (item) {
      appendProductoOption(item);
      const lastRow = document.querySelector('#compra-items-body tr:last-child');
      const productSelect = lastRow?.querySelector('[data-name="producto_id"]');
      if (productSelect) {
        productSelect.value = String(item.id);
        cargarPresentaciones(lastRow, item.presentaciones?.find(p => p.es_base)?.id ?? item.presentaciones?.[0]?.id ?? null);
      }
    });
  });
})();
</script>

