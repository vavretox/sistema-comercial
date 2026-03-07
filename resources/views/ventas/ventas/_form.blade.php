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
    </div>
    <div class="field">
        <label>Almacen *</label>
        <select name="almacen_id" required>
            <option value="">Seleccione</option>
            @foreach($almacenes as $almacen)
                <option value="{{ $almacen->id }}" @selected((int) old('almacen_id', $venta->almacen_id ?? 0) === (int) $almacen->id)>{{ $almacen->nombre }}</option>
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

<div class="grid grid-2">
    <div class="field">
        <label>Tipo *</label>
        <select name="tipo">
            <option value="contado" @selected(old('tipo', $venta->tipo ?? 'contado') === 'contado')>Contado</option>
            <option value="credito" @selected(old('tipo', $venta->tipo ?? 'contado') === 'credito')>Credito</option>
        </select>
        @error('tipo')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div></div>
</div>

<div class="grid grid-2">
    <div class="field">
        <label>Descuento documento</label>
        <input type="number" min="0" step="0.01" name="descuento" value="{{ old('descuento', $venta->descuento ?? 0) }}">
        @error('descuento')<div class="error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label>Observacion</label>
        <input name="observacion" value="{{ old('observacion', $venta->observacion ?? '') }}">
        @error('observacion')<div class="error">{{ $message }}</div>@enderror
    </div>
</div>

<div class="row-between" style="margin:14px 0 8px;">
    <strong>Detalle de venta</strong>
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

<div class="actions" style="margin-top:14px;">
    <button class="btn btn-primary" type="submit">{{ $submitLabel ?? 'Guardar borrador' }}</button>
    <a class="btn" href="{{ $cancelRoute ?? route('ventas.ventas.index') }}">Cancelar</a>
</div>

<template id="venta-row-template">
    <tr>
        <td>
            <select data-name="producto_id" data-role="producto" required>
                <option value="">Seleccione</option>
                @foreach($productos as $producto)
                    <option value="{{ $producto->id }}" data-price="{{ number_format((float) $producto->precio_venta_minorista, 4, '.', '') }}" data-presentaciones='{{ $presentacionesPorProducto[(int) $producto->id] ?? "[]" }}'>{{ $producto->sku }} - {{ $producto->nombre }} ({{ number_format((float) $producto->precio_venta_minorista, 2) }})</option>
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
        const initialItems = @json($ventaItems->values()->all());
        let index = 0;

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
                });
            }
            presentacion?.addEventListener('change', function () {
                const selectedPresentacion = presentacion.options[presentacion.selectedIndex];
                const optionPrice = selectedPresentacion ? selectedPresentacion.getAttribute('data-price') : '';
                if (precio && optionPrice && (!bonificacion || !bonificacion.checked)) {
                    precio.value = optionPrice;
                }
            });

            bonificacion?.addEventListener('change', syncBonificacionState);

            if (remove) {
                remove.addEventListener('click', function () {
                    row.remove();
                });
            }

            syncBonificacionState();
            cargarPresentaciones(selectedPresentacionId);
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
        if (addButton) {
            addButton.addEventListener('click', function () {
                addRow({ producto_id: '', cantidad: 1, precio_unitario: 0, descuento: 0, es_bonificacion: false });
            });
        }
    })();
</script>
