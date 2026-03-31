@php
    $presentacionesPorProducto = collect($productos ?? [])->mapWithKeys(function ($producto) {
        $items = collect($producto->presentaciones ?? [])->map(function ($p) {
            return [
                'id' => $p->id,
                'nombre' => $p->nombre,
                'factor' => (float) $p->factor_unidades,
                'precio' => (float) ($p->precio_venta_referencia ?? 0),
            ];
        })->values()->all();

        return [(int) $producto->id => json_encode($items, JSON_UNESCAPED_UNICODE)];
    })->all();

    $ventaItems = collect(old('items', isset($venta) ? $venta->detalles->map(fn ($detalle) => [
        'producto_id' => $detalle->producto_id,
        'presentacion_id' => $detalle->presentacion_id,
        'cantidad' => $detalle->cantidad_presentacion ?? $detalle->cantidad,
        'precio_unitario' => $detalle->precio_unitario_presentacion ?? $detalle->precio_unitario,
        'descuento' => $detalle->descuento,
        'es_bonificacion' => (bool) ($detalle->es_bonificacion ?? false),
    ])->toArray() : []));
    if ($ventaItems->isEmpty()) {
        $ventaItems = collect([[
            'producto_id' => '',
            'cantidad' => 1,
            'precio_unitario' => 0,
            'descuento' => 0,
            'es_bonificacion' => false,
        ]]);
    }
@endphp

<style>
.sale-shell { display: grid; gap: 16px; }
.sale-hero {
    display: grid;
    gap: 14px;
    padding: 18px;
    border: 1px solid var(--line);
    border-radius: 18px;
    background:
        radial-gradient(circle at top right, rgba(34,197,94,.14), transparent 30%),
        radial-gradient(circle at top left, rgba(59,130,246,.16), transparent 30%),
        linear-gradient(135deg, rgba(15,23,42,.96), rgba(9,14,28,.96));
}
.sale-hero h2, .sale-hero p, .sale-hero strong { color: #f8fafc; }
.sale-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .14em;
    text-transform: uppercase;
    color: #93c5fd;
}
.sale-flow {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
}
.sale-flow-card {
    padding: 12px 14px;
    border: 1px solid rgba(148,163,184,.18);
    border-radius: 16px;
    background: rgba(255,255,255,.05);
}
.sale-flow-card span {
    display: block;
    margin-bottom: 4px;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .08em;
    text-transform: uppercase;
    color: #86efac;
}
.sale-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.7fr) minmax(310px, .85fr);
    gap: 16px;
}
.sale-panel {
    display: grid;
    gap: 14px;
    padding: 16px;
    border: 1px solid var(--line);
    border-radius: 18px;
    background: linear-gradient(180deg, rgba(255,255,255,.03), rgba(255,255,255,.015));
}
.sale-side { display: grid; gap: 14px; align-content: start; }
.sale-summary-grid { display: grid; gap: 10px; }
.sale-summary-grid > div {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    border: 1px solid var(--line);
    border-radius: 14px;
    background: rgba(255,255,255,.02);
}
.sale-summary-grid span { color: var(--muted); font-size: 12px; }
.sale-advanced {
    border: 1px solid var(--line);
    border-radius: 14px;
    background: rgba(255,255,255,.02);
}
.sale-advanced summary { cursor: pointer; padding: 12px 14px; font-weight: 700; }
.sale-advanced-body { padding: 0 14px 14px; }
.sale-inline-result { min-height: 18px; }
.sale-inline-form.is-loading { opacity: .75; pointer-events: none; }
.sale-inline-form.is-success {
    border-radius: 14px;
    box-shadow: inset 0 0 0 1px rgba(34,197,94,.35);
}
@media (max-width: 980px) {
    .sale-layout, .sale-flow { grid-template-columns: 1fr; }
}
</style>

<div class="sale-shell">
    <section class="sale-hero">
        <div>
            <div class="sale-kicker">Venta guiada</div>
            <h2 style="margin:0;">Cliente, productos y confirmacion</h2>
            <p style="margin:8px 0 0; max-width:720px;">
                La venta se organiza en pasos cortos. Primero define el cliente, luego arma el detalle y usa las opciones avanzadas solo si realmente las necesitas.
            </p>
        </div>
        <div class="sale-flow">
            <div class="sale-flow-card">
                <span>Paso 1</span>
                <strong>Cliente y fecha</strong>
                <div class="help">El almacen se precarga para evitar decisiones repetidas.</div>
            </div>
            <div class="sale-flow-card">
                <span>Paso 2</span>
                <strong>Items de venta</strong>
                <div class="help">Selecciona producto, presentacion y cantidad. El precio sugerido se llena solo.</div>
            </div>
            <div class="sale-flow-card">
                <span>Paso 3</span>
                <strong>Resumen</strong>
                <div class="help">Revisa subtotal, descuento y total antes de guardar.</div>
            </div>
        </div>
    </section>

    <div class="sale-layout">
        <div class="sale-panel">
            <div class="grid" style="grid-template-columns:repeat(4,minmax(0,1fr));">
                <div class="field">
                    <label>Vendedor</label>
                    <input value="{{ $vendedorActual?->display_name ?? $vendedorActual?->name ?? 'Sin asignar' }}" readonly>
                </div>
                <div class="field">
                    <label>Cliente *</label>
                    <select name="cliente_id" required>
                        <option value="">Seleccione</option>
                        @foreach($clientes as $cliente)
                            <option value="{{ $cliente->id }}" @selected((int) old('cliente_id', $venta->cliente_id ?? 0) === (int) $cliente->id)>{{ $cliente->nombre }}</option>
                        @endforeach
                    </select>
                    @error('cliente_id')<div class="error">{{ $message }}</div>@enderror
                    <div style="margin-top:6px;">
                        <a class="btn" href="{{ route('comercial.clientes.create') }}" target="_blank" rel="noopener">+ Nuevo cliente</a>
                    </div>
                </div>
                <div class="field">
                    <label>Almacen *</label>
                    <select name="almacen_id" required>
                        <option value="">Seleccione</option>
                        @foreach($almacenes as $almacen)
                            <option value="{{ $almacen->id }}" @selected((int) old('almacen_id', $venta->almacen_id ?? ($almacenes->first()->id ?? 0)) === (int) $almacen->id)>{{ $almacen->nombre }}</option>
                        @endforeach
                    </select>
                    @error('almacen_id')<div class="error">{{ $message }}</div>@enderror
                </div>
                <div class="field">
                    <label>Fecha *</label>
                    <input type="date" name="fecha" value="{{ old('fecha', optional($venta->fecha ?? null)->format('Y-m-d') ?: now()->toDateString()) }}" required>
                    @error('fecha')<div class="error">{{ $message }}</div>@enderror
                </div>
            </div>

            <div class="row-between" style="margin-top:4px;">
                <div>
                    <strong>Detalle de venta</strong>
                    <div class="help">Agrega lineas con el minimo de datos. La bonificacion anula precio y descuento automaticamente.</div>
                </div>
                <button type="button" class="btn" id="btn-add-sale-item">+ Agregar item</button>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Presentacion</th>
                            <th>Cantidad</th>
                            <th>Precio unitario</th>
                            <th>Desc.</th>
                            <th>Bonif.</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="venta-items-body"></tbody>
                </table>
            </div>
        </div>

        <aside class="sale-side">
            <div class="sale-panel">
                <div>
                    <strong>Resumen de documento</strong>
                    <div class="help">Se actualiza en tiempo real con cada item.</div>
                </div>
                <div class="sale-summary-grid">
                    <div><span>Subtotal</span><strong id="sale-subtotal">Bs 0.00</strong></div>
                    <div><span>Descuento items</span><strong id="sale-items-discount">Bs 0.00</strong></div>
                    <div><span>Descuento documento</span><strong id="sale-document-discount">Bs 0.00</strong></div>
                    <div><span>Total estimado</span><strong id="sale-total">Bs 0.00</strong></div>
                </div>
            </div>

            <details class="sale-advanced">
                <summary>Opciones avanzadas</summary>
                <div class="sale-advanced-body">
                    <div class="grid grid-2">
                        <div class="field">
                            <label>Tipo *</label>
                            <select name="tipo">
                                <option value="contado" @selected(old('tipo', $venta->tipo ?? 'contado') === 'contado')>Contado</option>
                                <option value="credito" @selected(old('tipo', $venta->tipo ?? 'contado') === 'credito')>Credito</option>
                            </select>
                            @error('tipo')<div class="error">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label>Descuento documento</label>
                            <input id="sale-document-discount-input" type="number" min="0" step="0.01" name="descuento" value="{{ old('descuento', $venta->descuento ?? 0) }}">
                            @error('descuento')<div class="error">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="field">
                        <label>Observacion</label>
                        <input name="observacion" value="{{ old('observacion', $venta->observacion ?? '') }}">
                        @error('observacion')<div class="error">{{ $message }}</div>@enderror
                    </div>
                </div>
            </details>

            <details class="sale-advanced">
                <summary>Nuevo cliente rapido</summary>
                <div class="sale-advanced-body">
                    <form id="quick-cliente-form" class="grid grid-2 sale-inline-form">
                        @csrf
                        <input type="hidden" name="estado" value="activo">
                        <input type="hidden" name="tipo_cliente" value="MINORISTA">
                        <div class="field">
                            <label>Nombres *</label>
                            <input name="first_name" required>
                        </div>
                        <div class="field">
                            <label>Apellidos *</label>
                            <input name="last_name" required>
                        </div>
                        <div class="field">
                            <label>Telefono</label>
                            <input name="telefono">
                        </div>
                        <div class="field">
                            <label>Empresa</label>
                            <input name="company_name">
                        </div>
                        <div class="field" style="grid-column:1 / -1;">
                            <label>Ruta</label>
                            <select name="ruta_venta_id">
                                <option value="">Sin ruta</option>
                                @foreach($rutasVenta as $rutaVenta)
                                    <option value="{{ $rutaVenta->id }}">{{ $rutaVenta->codigo }} - {{ $rutaVenta->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="actions" style="grid-column:1 / -1;">
                            <button class="btn" type="submit">Crear cliente</button>
                            <div id="quick-cliente-result" class="help sale-inline-result"></div>
                        </div>
                    </form>
                </div>
            </details>

            <details class="sale-advanced">
                <summary>Nuevo producto rapido</summary>
                <div class="sale-advanced-body">
                    <form id="quick-producto-venta-form" class="grid grid-2 sale-inline-form">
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
                            <div id="quick-producto-venta-result" class="help sale-inline-result"></div>
                        </div>
                    </form>
                </div>
            </details>

            <div class="actions">
                <button class="btn btn-primary" type="submit">{{ $submitLabel ?? 'Guardar borrador' }}</button>
                <a class="btn" href="{{ $cancelRoute ?? route('ventas.ventas.index') }}">Cancelar</a>
            </div>
        </aside>
    </div>
</div>

<template id="venta-row-template">
    <tr>
        <td>
            <select data-name="producto_id" data-role="producto" required>
                <option value="">Seleccione</option>
                @foreach($productos as $producto)
                    <option value="{{ $producto->id }}" data-price="{{ number_format((float) $producto->precio_venta_minorista, 4, '.', '') }}" data-presentaciones='{{ $presentacionesPorProducto[(int) $producto->id] ?? "[]" }}'>{{ $producto->codigo }} - {{ $producto->nombre }} ({{ number_format((float) $producto->precio_venta_minorista, 2) }})</option>
                @endforeach
            </select>
        </td>
        <td>
            <select data-name="presentacion_id" data-role="presentacion" required>
                <option value="">Seleccione</option>
            </select>
        </td>
        <td><input data-name="cantidad" type="number" step="0.0001" min="0.0001" value="1" required></td>
        <td><input data-name="precio_unitario" type="number" step="0.0001" min="0" value="0" required></td>
        <td><input data-name="descuento" type="number" step="0.01" min="0" value="0"></td>
        <td><input data-name="es_bonificacion" data-role="bonificacion" type="checkbox" value="1"></td>
        <td><button type="button" class="btn btn-danger" data-role="remove-item">Quitar</button></td>
    </tr>
</template>

<script>
    (function () {
        const tbody = document.getElementById('venta-items-body');
        const template = document.getElementById('venta-row-template');
        const addButton = document.getElementById('btn-add-sale-item');
        const subtotalNode = document.getElementById('sale-subtotal');
        const itemDiscountNode = document.getElementById('sale-items-discount');
        const documentDiscountNode = document.getElementById('sale-document-discount');
        const totalNode = document.getElementById('sale-total');
        const documentDiscountInput = document.getElementById('sale-document-discount-input');
        const clienteSelect = document.querySelector('select[name="cliente_id"]');
        const initialItems = @json($ventaItems->values()->all());
        let index = 0;

        function toNumber(value) {
            const parsed = parseFloat(value || 0);
            return Number.isFinite(parsed) ? parsed : 0;
        }

        function updateSummary() {
            let subtotal = 0;
            let itemsDiscount = 0;

            tbody.querySelectorAll('tr').forEach(function (row) {
                const qty = toNumber(row.querySelector('[data-name="cantidad"]')?.value);
                const price = toNumber(row.querySelector('[data-name="precio_unitario"]')?.value);
                const discount = toNumber(row.querySelector('[data-name="descuento"]')?.value);
                const isBonificacion = !!row.querySelector('[data-role="bonificacion"]')?.checked;
                const lineSubtotal = qty * (isBonificacion ? 0 : price);
                subtotal += lineSubtotal;
                itemsDiscount += discount;
            });

            const documentDiscount = toNumber(documentDiscountInput?.value);
            const total = Math.max(0, subtotal - itemsDiscount - documentDiscount);

            if (subtotalNode) subtotalNode.textContent = 'Bs ' + subtotal.toFixed(2);
            if (itemDiscountNode) itemDiscountNode.textContent = 'Bs ' + itemsDiscount.toFixed(2);
            if (documentDiscountNode) documentDiscountNode.textContent = 'Bs ' + documentDiscount.toFixed(2);
            if (totalNode) totalNode.textContent = 'Bs ' + total.toFixed(2);
        }

        function setInlineMessage(node, message, isError = false) {
            if (!node) return;
            node.textContent = message || '';
            node.className = isError ? 'error sale-inline-result' : 'help sale-inline-result';
        }

        function setQuickFormState(form, state) {
            if (!form) return;
            form.classList.toggle('is-loading', state === 'loading');
            form.classList.toggle('is-success', state === 'success');
        }

        function appendClienteOption(item) {
            if (!clienteSelect || !item) return;
            const existing = Array.from(clienteSelect.options).find(opt => String(opt.value) === String(item.id));
            if (existing) {
                existing.textContent = item.nombre;
                clienteSelect.value = String(item.id);
                return;
            }
            const option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = item.nombre;
            clienteSelect.appendChild(option);
            clienteSelect.value = String(item.id);
        }

        function appendProductoOption(item) {
            if (!item) return;
            const productSelectors = document.querySelectorAll('[data-name="producto_id"]');
            productSelectors.forEach((select) => {
                const existing = Array.from(select.options).find(opt => String(opt.value) === String(item.id));
                const label = `${item.codigo} - ${item.nombre} (${Number(item.precio_venta_minorista || 0).toFixed(2)})`;
                if (existing) {
                    existing.textContent = label;
                    existing.dataset.price = Number(item.precio_venta_minorista || 0).toFixed(4);
                    existing.dataset.presentaciones = JSON.stringify(item.presentaciones || []);
                    return;
                }
                const option = document.createElement('option');
                option.value = String(item.id);
                option.textContent = label;
                option.dataset.price = Number(item.precio_venta_minorista || 0).toFixed(4);
                option.dataset.presentaciones = JSON.stringify(item.presentaciones || []);
                select.appendChild(option);
            });

            const templateSelect = document.getElementById('venta-row-template')?.content?.querySelector('[data-name="producto_id"]');
            if (templateSelect && !Array.from(templateSelect.options).some(opt => String(opt.value) === String(item.id))) {
                const option = document.createElement('option');
                option.value = String(item.id);
                option.textContent = `${item.codigo} - ${item.nombre} (${Number(item.precio_venta_minorista || 0).toFixed(2)})`;
                option.dataset.price = Number(item.precio_venta_minorista || 0).toFixed(4);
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

        function wireRow(row) {
            const producto = row.querySelector('[data-role="producto"]');
            const precio = row.querySelector('[data-name="precio_unitario"]');
            const descuento = row.querySelector('[data-name="descuento"]');
            const bonificacion = row.querySelector('[data-role="bonificacion"]');
            const presentacion = row.querySelector('[data-role="presentacion"]');
            const remove = row.querySelector('[data-role="remove-item"]');
            const selectedPresentacionId = row.dataset.presentacionId || null;

            function cargarPresentaciones(selectedId = null) {
                if (!producto || !presentacion) {
                    return;
                }

                const selected = producto.options[producto.selectedIndex];
                let presentaciones = [];
                try {
                    presentaciones = JSON.parse(selected?.getAttribute('data-presentaciones') || '[]');
                } catch (_e) {
                    presentaciones = [];
                }

                presentacion.innerHTML = '<option value="">Seleccione</option>';
                presentaciones.forEach(function (p) {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.textContent = p.nombre + ' (' + Number(p.factor || 1).toFixed(4) + ' und)';
                    opt.dataset.price = Number(p.precio || 0).toFixed(4);
                    if (selectedId != null && String(selectedId) === String(p.id)) {
                        opt.selected = true;
                    }
                    presentacion.appendChild(opt);
                });

                if (!selectedId && presentacion.options.length > 1) {
                    presentacion.selectedIndex = 1;
                }
            }

            function syncBonificacionState() {
                if (!bonificacion) {
                    return;
                }

                const isBonificacion = bonificacion.checked;
                if (precio) {
                    if (isBonificacion) {
                        precio.dataset.previousValue = precio.value;
                        precio.value = '0';
                    } else if (precio.dataset.previousValue && Number(precio.value || 0) === 0) {
                        precio.value = precio.dataset.previousValue;
                    }
                    precio.readOnly = isBonificacion;
                }
                if (descuento) {
                    if (isBonificacion) {
                        descuento.dataset.previousValue = descuento.value;
                        descuento.value = '0';
                    } else if (descuento.dataset.previousValue && Number(descuento.value || 0) === 0) {
                        descuento.value = descuento.dataset.previousValue;
                    }
                    descuento.readOnly = isBonificacion;
                }
            }

            if (producto) {
                producto.addEventListener('change', function () {
                    cargarPresentaciones();
                    const selected = producto.options[producto.selectedIndex];
                    const selectedPresentacion = presentacion?.options[presentacion.selectedIndex];
                    const optionPrice = selectedPresentacion?.getAttribute('data-price') || selected?.getAttribute('data-price');
                    if (precio && optionPrice && (!bonificacion || !bonificacion.checked)) {
                        precio.value = optionPrice;
                    }
                    updateSummary();
                });
            }
            presentacion?.addEventListener('change', function () {
                const selectedPresentacion = presentacion.options[presentacion.selectedIndex];
                const optionPrice = selectedPresentacion ? selectedPresentacion.getAttribute('data-price') : '';
                if (precio && optionPrice && (!bonificacion || !bonificacion.checked)) {
                    precio.value = optionPrice;
                }
                updateSummary();
            });

            bonificacion?.addEventListener('change', syncBonificacionState);
            bonificacion?.addEventListener('change', updateSummary);
            row.querySelector('[data-name="cantidad"]')?.addEventListener('input', updateSummary);
            row.querySelector('[data-name="precio_unitario"]')?.addEventListener('input', updateSummary);
            row.querySelector('[data-name="descuento"]')?.addEventListener('input', updateSummary);

            if (remove) {
                remove.addEventListener('click', function () {
                    row.remove();
                    updateSummary();
                });
            }

            syncBonificacionState();
            cargarPresentaciones(selectedPresentacionId);
            updateSummary();
        }

        function addRow(values) {
            const fragment = template.content.cloneNode(true);
            const row = fragment.querySelector('tr');

            row.querySelectorAll('[data-name]').forEach(function (element) {
                const field = element.getAttribute('data-name');
                element.name = 'items[' + index + '][' + field + ']';
                if (element.type === 'checkbox') {
                    const rawValue = values && Object.prototype.hasOwnProperty.call(values, field) ? values[field] : false;
                    element.checked = rawValue === true || rawValue === 1 || rawValue === '1' || rawValue === 'on';
                } else if (values && Object.prototype.hasOwnProperty.call(values, field)) {
                    element.value = values[field];
                }
            });
            if (values && Object.prototype.hasOwnProperty.call(values, 'presentacion_id')) {
                row.dataset.presentacionId = values.presentacion_id;
            }

            tbody.appendChild(fragment);
            wireRow(tbody.lastElementChild);
            index += 1;
        }

        initialItems.forEach(addRow);
        documentDiscountInput?.addEventListener('input', updateSummary);
        if (addButton) {
            addButton.addEventListener('click', function () {
                addRow({ producto_id: '', cantidad: 1, precio_unitario: 0, descuento: 0, es_bonificacion: false });
            });
        }

        const quickClienteForm = document.getElementById('quick-cliente-form');
        const quickClienteResult = document.getElementById('quick-cliente-result');
        quickClienteForm?.addEventListener('submit', function (event) {
            event.preventDefault();
            submitQuickForm(this, @json(route('comercial.clientes.quick-store')), quickClienteResult, appendClienteOption);
        });

        const quickProductoForm = document.getElementById('quick-producto-venta-form');
        const quickProductoResult = document.getElementById('quick-producto-venta-result');
        quickProductoForm?.addEventListener('submit', function (event) {
            event.preventDefault();
            submitQuickForm(this, @json(route('inventario.productos.quick-store')), quickProductoResult, function (item) {
                appendProductoOption(item);
                const lastRow = document.querySelector('#venta-items-body tr:last-child');
                const productSelect = lastRow?.querySelector('[data-role="producto"]');
                const presentationSelect = lastRow?.querySelector('[data-role="presentacion"]');
                if (productSelect) {
                    productSelect.value = String(item.id);
                    productSelect.dispatchEvent(new Event('change'));
                    const basePresentacion = item.presentaciones?.find(p => p.es_base) || item.presentaciones?.[0];
                    if (presentationSelect && basePresentacion) {
                        presentationSelect.value = String(basePresentacion.id);
                        presentationSelect.dispatchEvent(new Event('change'));
                    }
                }
            });
        });
        updateSummary();
    })();
</script>

