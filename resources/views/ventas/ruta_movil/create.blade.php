@extends('layouts.app')

@section('content')
@php
    $baseVentaRuta = max(0, (float) (($ventaEdit->subtotal ?? 0) - ($ventaEdit->descuento ?? 0)));
    $impuestoPorcentajeInicial = old(
        'impuesto_porcentaje',
        $baseVentaRuta > 0
            ? number_format((((float) ($ventaEdit->impuesto ?? 0)) / $baseVentaRuta) * 100, 2, '.', '')
            : '13'
    );
    $productosRutaJson = $productos->map(function ($p) {
        return [
            'id' => $p->id,
            'codigo' => (string) $p->codigo,
            'nombre' => (string) $p->nombre,
            'precio' => number_format((float) $p->precio_venta_minorista, 4, '.', ''),
            'presentaciones' => collect($p->presentaciones ?? [])->map(function ($pr) {
                return [
                    'id' => (int) $pr->id,
                    'nombre' => (string) $pr->nombre,
                    'factor' => (float) $pr->factor_unidades,
                    'precio' => number_format((float) ($pr->precio_venta_referencia ?? 0), 4, '.', ''),
                ];
            })->values()->all(),
        ];
    })->values();
    $itemsInicialesRuta = collect(old('items', isset($ventaEdit) ? $ventaEdit->detalles->map(function ($detalle) {
        return [
            'producto_id' => $detalle->producto_id,
            'presentacion_id' => $detalle->presentacion_id,
            'presentacion_nombre' => $detalle->presentacion_nombre ?? $detalle->presentacion?->nombre,
            'cantidad' => number_format((float) ($detalle->cantidad_presentacion ?? $detalle->cantidad), 4, '.', ''),
            'precio_unitario' => number_format((float) ($detalle->precio_unitario_presentacion ?? $detalle->precio_unitario), 4, '.', ''),
            'descuento' => number_format((float) $detalle->descuento, 2, '.', ''),
            'es_bonificacion' => (bool) ($detalle->es_bonificacion ?? false),
        ];
    })->values()->all() : []))->values();
@endphp
<div class="mobile-sale-shell">
    <div class="mobile-sale-topbar">
        <a class="btn" href="{{ route('ventas.ruta.index') }}">Volver</a>
        @if(!empty($checkin['lat']) && !empty($checkin['lng']))
            <a class="btn" target="_blank" href="https://www.google.com/maps?q={{ $checkin['lat'] }},{{ $checkin['lng'] }}">Ver GPS</a>
        @endif
    </div>

    <section class="mobile-hero">
        <div>
            <div class="mobile-kicker">Venta especial para ruta</div>
            <h1>{{ $pageTitle ?? 'Nueva venta en ruta' }}</h1>
            <div class="mobile-subtitle">
                {{ $cliente->nombre }} | {{ $cliente->company_name ?: 'Sin empresa' }} | {{ $cliente->tipo_cliente ?? 'MINORISTA' }}
            </div>
        </div>
        <div class="mobile-pills">
            <span class="badge badge-ok-soft">Deuda Bs {{ number_format((float) $deudaActual, 2) }}</span>
            <span class="badge badge-warn">{{ ($cliente->credito_sin_limite ?? false) ? 'Sin limite de credito' : ('Limite Bs ' . number_format((float) ($cliente->limite_credito ?? 0), 2)) }}</span>
        </div>
    </section>

    <form method="POST" action="{{ $formAction ?? route('ventas.ruta.store', $cliente) }}" class="mobile-sale-form" id="mobile-sale-form">
        @csrf
        @if(($formMethod ?? 'POST') !== 'POST')
            @method($formMethod)
        @endif

        <section class="mobile-card">
            <div class="mobile-card-title">Datos de venta</div>
            <div class="mobile-grid">
                <label class="field">
                    <span>Almacen *</span>
                    <select name="almacen_id" required>
                        <option value="">Seleccione</option>
                        @foreach($almacenes as $a)
                            <option value="{{ $a->id }}" @selected(old('almacen_id', $ventaEdit->almacen_id ?? null) == $a->id)>{{ $a->nombre }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="field">
                    <span>Fecha *</span>
                    <input type="date" name="fecha" value="{{ old('fecha', optional($ventaEdit->fecha ?? now())->toDateString()) }}" required>
                </label>
                <label class="field">
                    <span>Tipo *</span>
                    <select name="tipo" id="sale-type" required>
                        <option value="contado" @selected(old('tipo', $ventaEdit->tipo ?? 'contado') === 'contado')>Contado</option>
                        <option value="credito" @selected(old('tipo', $ventaEdit->tipo ?? 'contado') === 'credito')>Credito</option>
                    </select>
                </label>
            </div>
            <div class="mobile-inline-card" id="sale-payment-wrap">
                <div class="mobile-inline-card-title">Pago contado</div>
                <div class="mobile-grid">
                    <label class="field">
                        <span>Metodo de pago</span>
                        <select name="metodo_pago" id="sale-payment-method">
                            @php($metodoPagoActual = strtoupper((string) old('metodo_pago', $ventaEdit->metodo_pago ?? 'EFECTIVO')))
                            <option value="EFECTIVO" @selected($metodoPagoActual === 'EFECTIVO')>Efectivo</option>
                            <option value="QR" @selected($metodoPagoActual === 'QR')>QR</option>
                            <option value="TRANSFERENCIA" @selected($metodoPagoActual === 'TRANSFERENCIA')>Transferencia</option>
                            <option value="DEPOSITO" @selected($metodoPagoActual === 'DEPOSITO')>Deposito</option>
                            <option value="TARJETA" @selected($metodoPagoActual === 'TARJETA')>Tarjeta</option>
                        </select>
                    </label>
                    <label class="field mobile-grid-wide" id="sale-payment-account-wrap">
                        <span>Cuenta de cobro</span>
                        <select name="cuenta_cobro_id" id="sale-payment-account">
                            <option value="">Seleccione una cuenta</option>
                            @foreach($cuentasCobro as $cuenta)
                                <option value="{{ $cuenta->id }}" @selected((int) old('cuenta_cobro_id', $ventaEdit->cuenta_cobro_id ?? 0) === (int) $cuenta->id)>{{ $cuenta->nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="help">Usa cuenta de cobro cuando el pago sea por QR, transferencia o deposito.</div>
            </div>
            <label class="field">
                <span>Observacion</span>
                <input name="observacion" value="{{ old('observacion', isset($ventaEdit) ? trim((string) preg_replace('/^VENTA_RUTA[^|]*\|?/', '', (string) ($ventaEdit->observacion ?? ''))) : '') }}" placeholder="Nota corta de la visita">
            </label>
        </section>

        <section class="mobile-card">
            <div class="mobile-card-title">Agregar producto</div>
            <div class="mobile-grid mobile-grid-products">
                <label class="field mobile-grid-wide">
                    <span>Producto</span>
                    <input id="picker-search" type="text" placeholder="Buscar por codigo o nombre">
                    <input id="picker-producto" type="hidden">
                    <div class="mobile-search-results" id="picker-results"></div>
                </label>
                <label class="field">
                    <span>Cantidad</span>
                    <input id="picker-cantidad" type="number" min="0.0001" step="0.0001" value="1">
                </label>
                <label class="field">
                    <span>Presentacion</span>
                    <select id="picker-presentacion">
                        <option value="">Seleccione</option>
                    </select>
                </label>
                <label class="field">
                    <span>Bonificacion</span>
                    <input id="picker-bonificacion" type="checkbox" value="1">
                </label>
                <div class="mobile-grid-actions">
                    <button type="button" class="btn mobile-clear-btn" id="btn-clear-search">Borrar</button>
                    <button type="button" class="btn btn-primary mobile-add-btn" id="btn-add-item">Agregar</button>
                </div>
            </div>
        </section>

        <section class="mobile-card">
            <div class="row-between">
                <div class="mobile-card-title" style="margin:0;">Detalle</div>
                <div class="help" id="items-count">0 item(s)</div>
            </div>
            <div id="mobile-items" class="mobile-items"></div>
            <div class="mobile-empty" id="mobile-empty">Aun no agregaste productos.</div>
        </section>

        <section class="mobile-card">
            <div class="mobile-card-title">Resumen</div>
            <div class="mobile-summary">
                <div class="mobile-grid">
                    <label class="field">
                        <span>Descuento documento</span>
                        <input type="number" step="0.01" min="0" name="descuento" id="doc-discount" value="{{ old('descuento', $ventaEdit->descuento ?? 0) }}">
                    </label>
                    <label class="field">
                        <span>Impuesto %</span>
                        <input type="number" step="0.01" min="0" max="100" name="impuesto_porcentaje" id="tax-percent" value="{{ $impuestoPorcentajeInicial }}">
                    </label>
                </div>
                <div class="mobile-summary-grid">
                    <div><span>Subtotal</span><strong id="sum-subtotal">Bs 0.00</strong></div>
                    <div><span>Impuesto</span><strong id="sum-tax">Bs 0.00</strong></div>
                    <div><span>Total</span><strong id="sum-total">Bs 0.00</strong></div>
                </div>
            </div>
        </section>

        <div class="mobile-sticky-actions">
            <div class="mobile-submit-grid">
                <button class="btn mobile-draft-btn" type="submit" name="submit_mode" value="draft">Guardar borrador</button>
                <button class="btn btn-primary mobile-submit-btn" type="submit" name="submit_mode" value="confirm">{{ $submitLabel ?? 'Guardar y confirmar venta' }}</button>
            </div>
        </div>
    </form>
</div>

<template id="mobile-item-template">
    <article class="mobile-item-card">
        <div class="mobile-item-head">
            <div>
                <strong data-role="name"></strong>
                <div class="help" data-role="codigo"></div>
            </div>
            <button type="button" class="btn btn-danger" data-role="remove">Quitar</button>
        </div>
        <div class="mobile-item-grid">
            <label class="field">
                <span>Presentacion</span>
                <input data-role="presentacion_nombre" type="text" readonly>
            </label>
            <label class="field">
                <span>Cantidad</span>
                <input data-role="cantidad" type="number" min="0.0001" step="0.0001">
            </label>
            <label class="field">
                <span>Precio</span>
                <input data-role="precio" type="number" min="0" step="0.0001">
            </label>
            <label class="field">
                <span>Descuento</span>
                <input data-role="descuento" type="number" min="0" step="0.01" value="0">
            </label>
            <label class="field">
                <span>Bonificacion</span>
                <input data-role="bonificacion" type="checkbox" value="1">
            </label>
        </div>
        <div class="mobile-item-foot">
            <span>Subtotal</span>
            <strong data-role="subtotal">Bs 0.00</strong>
        </div>
    </article>
</template>

<style>
    .mobile-sale-shell { max-width: 860px; margin: 0 auto; display: grid; gap: 14px; }
    .mobile-sale-topbar { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
    .mobile-hero {
        background: linear-gradient(135deg, #0f172a, #0f766e);
        color: #f8fafc;
        border-radius: 18px;
        padding: 18px;
        display: grid;
        gap: 12px;
        box-shadow: var(--shadow);
    }
    .mobile-kicker { font-size: 12px; letter-spacing: .12em; text-transform: uppercase; opacity: .82; font-weight: 800; }
    .mobile-hero h1 { margin: 0; font-size: clamp(26px, 5vw, 34px); line-height: 1.05; }
    .mobile-subtitle { opacity: .9; font-size: 14px; }
    .mobile-pills { display: flex; gap: 8px; flex-wrap: wrap; }
    .mobile-sale-form { display: grid; gap: 14px; }
    .mobile-card {
        background: linear-gradient(180deg, var(--card-1), var(--card-2));
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 14px;
        display: grid;
        gap: 12px;
    }
    .mobile-card-title { font-size: 15px; font-weight: 800; }
    .mobile-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .mobile-grid-products { align-items: end; }
    .mobile-grid-wide { grid-column: span 2; }
    .mobile-add-btn { min-height: 42px; justify-content: center; }
    .mobile-grid-actions {
        display: grid;
        gap: 8px;
        align-self: end;
    }
    .mobile-clear-btn {
        min-height: 42px;
        justify-content: center;
    }
    .mobile-search-results {
        margin-top: 8px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: rgba(255,255,255,.02);
        max-height: 220px;
        overflow: auto;
        display: none;
    }
    .mobile-search-item {
        width: 100%;
        border: 0;
        border-bottom: 1px solid var(--line-soft);
        background: transparent;
        color: var(--text);
        text-align: left;
        padding: 10px 12px;
        display: grid;
        gap: 3px;
        cursor: pointer;
    }
    .mobile-search-item:last-child { border-bottom: 0; }
    .mobile-search-item:hover,
    .mobile-search-item.active { background: rgba(14, 165, 164, .10); }
    .mobile-search-item strong { font-size: 13px; }
    .mobile-search-item span { font-size: 12px; color: var(--muted); }
    .mobile-selected-product {
        margin-top: 8px;
        border: 1px dashed var(--line);
        border-radius: 12px;
        padding: 10px 12px;
        display: none;
        gap: 4px;
        background: rgba(255,255,255,.02);
    }
    .mobile-selected-product-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }
    .mobile-items { display: grid; gap: 10px; }
    .mobile-item-card {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 12px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 10px;
    }
    .mobile-item-head, .mobile-item-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }
    .mobile-item-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .mobile-summary-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .mobile-inline-card {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 12px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 10px;
    }
    .mobile-inline-card-title { font-size: 13px; font-weight: 800; }
    .mobile-summary-grid > div {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 12px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 4px;
    }
    .mobile-summary-grid span { color: var(--muted); font-size: 12px; }
    .mobile-summary-grid strong { font-size: 18px; }
    .mobile-empty {
        color: var(--muted);
        font-size: 14px;
        border: 1px dashed var(--line);
        border-radius: 12px;
        padding: 16px;
        text-align: center;
    }
    .mobile-sticky-actions {
        position: sticky;
        bottom: 10px;
        z-index: 8;
        padding-top: 2px;
    }
    .mobile-submit-grid {
        display: grid;
        grid-template-columns: 1fr 1.3fr;
        gap: 10px;
    }
    .mobile-draft-btn {
        min-height: 52px;
        justify-content: center;
        font-size: 15px;
        font-weight: 800;
        border-radius: 14px;
        background: linear-gradient(135deg, #dbeafe, #bfdbfe);
        color: #1e3a8a;
        border-color: #93c5fd;
    }
    .mobile-submit-btn {
        min-height: 52px;
        justify-content: center;
        font-size: 16px;
        font-weight: 800;
        border-radius: 14px;
        box-shadow: 0 16px 32px rgba(15, 118, 110, .25);
    }
    @media (max-width: 900px) {
        .mobile-grid,
        .mobile-item-grid,
        .mobile-summary-grid { grid-template-columns: 1fr; }
        .mobile-grid-wide { grid-column: span 1; }
        .mobile-hero { padding: 16px; }
        .mobile-card { padding: 12px; }
        .mobile-item-head { align-items: flex-start; }
        .mobile-submit-grid { grid-template-columns: 1fr; }
    }
</style>

<script>
(() => {
    let index = 0;
    const itemsRoot = document.getElementById('mobile-items');
    const emptyState = document.getElementById('mobile-empty');
    const countLabel = document.getElementById('items-count');
    const discountInput = document.getElementById('doc-discount');
    const taxPercentInput = document.getElementById('tax-percent');
    const pickerProducto = document.getElementById('picker-producto');
    const pickerSearch = document.getElementById('picker-search');
    const pickerResults = document.getElementById('picker-results');
    const pickerCantidad = document.getElementById('picker-cantidad');
    const pickerPresentacion = document.getElementById('picker-presentacion');
    const pickerBonificacion = document.getElementById('picker-bonificacion');
    const addBtn = document.getElementById('btn-add-item');
    const clearSearchBtn = document.getElementById('btn-clear-search');
    const saleType = document.getElementById('sale-type');
    const salePaymentWrap = document.getElementById('sale-payment-wrap');
    const salePaymentMethod = document.getElementById('sale-payment-method');
    const salePaymentAccountWrap = document.getElementById('sale-payment-account-wrap');
    const salePaymentAccount = document.getElementById('sale-payment-account');
    const template = document.getElementById('mobile-item-template');
    const productos = @json($productosRutaJson);
    const initialItems = @json($itemsInicialesRuta);
    let selectedProducto = null;

    const selectedBox = document.createElement('div');
    selectedBox.className = 'mobile-selected-product';
    pickerResults.insertAdjacentElement('afterend', selectedBox);

    function formatMoney(value) {
        return 'Bs ' + Number(value || 0).toFixed(2);
    }

    function syncContadoPayment() {
        const isContado = String(saleType?.value || 'contado') === 'contado';
        const metodo = String(salePaymentMethod?.value || 'EFECTIVO').toUpperCase();
        const requiereCuenta = ['QR', 'TRANSFERENCIA', 'DEPOSITO'].includes(metodo);

        if (salePaymentWrap) {
            salePaymentWrap.style.display = isContado ? 'grid' : 'none';
        }

        if (salePaymentAccountWrap) {
            salePaymentAccountWrap.style.display = isContado && requiereCuenta ? 'grid' : 'none';
        }

        if (salePaymentAccount) {
            salePaymentAccount.required = isContado && requiereCuenta;
            if (!isContado || !requiereCuenta) {
                salePaymentAccount.value = '';
            }
        }
    }

    function renderSelectedProduct() {
        if (!selectedProducto) {
            selectedBox.style.display = 'none';
            selectedBox.innerHTML = '';
            return;
        }
        selectedBox.style.display = 'grid';
        selectedBox.innerHTML = `
            <div class="mobile-selected-product-head">
                <strong>${selectedProducto.codigo || '-'} - ${selectedProducto.nombre}</strong>
                <button type="button" class="btn btn-danger" id="btn-clear-selected-product">Borrar</button>
            </div>
                <span class="help">Precio base: Bs ${Number(selectedProducto.precio || 0).toFixed(2)}</span>
        `;
        selectedBox.querySelector('#btn-clear-selected-product')?.addEventListener('click', () => {
            selectedProducto = null;
            pickerProducto.value = '';
            pickerSearch.value = '';
            renderSelectedProduct();
        });
    }

    function presentacionesProducto(producto) {
        const list = Array.isArray(producto?.presentaciones) ? producto.presentaciones : [];
        return list.length ? list : [{
            id: 0,
            nombre: 'UND',
            factor: 1,
            precio: Number(producto?.precio || 0).toFixed(4),
        }];
    }

    function precioPresentacion(producto, presentacion) {
        const precioBase = Number(producto?.precio || 0);
        const factor = Math.max(1, Number(presentacion?.factor || 1));
        const precioConfigurado = Number(presentacion?.precio || 0);

        if (Number.isFinite(precioConfigurado) && precioConfigurado > 0) {
            return precioConfigurado;
        }

        return Number.isFinite(precioBase) ? (precioBase * factor) : 0;
    }

    function findProductoByQuery(query) {
        const q = String(query || '').trim().toLowerCase();
        if (!q) {
            return null;
        }

        const exact = productos.find((item) => {
            const codigo = String(item.codigo || '').trim().toLowerCase();
            const nombre = String(item.nombre || '').trim().toLowerCase();
            return codigo === q || nombre === q || `${codigo} - ${nombre}` === q;
        });
        if (exact) {
            return exact;
        }

        const matches = productos.filter((item) => `${item.codigo || ''} ${item.nombre}`.toLowerCase().includes(q));
        return matches.length === 1 ? matches[0] : null;
    }

    function selectProducto(producto, selectedPresentacionId = null) {
        selectedProducto = producto || null;
        pickerProducto.value = selectedProducto ? String(selectedProducto.id) : '';
        pickerSearch.value = selectedProducto ? `${selectedProducto.codigo || '-'} - ${selectedProducto.nombre}` : '';
        syncPickerPresentaciones(selectedPresentacionId);
        pickerResults.style.display = 'none';
        pickerResults.innerHTML = '';
        renderSelectedProduct();
    }

    function syncPickerPresentaciones(selectedId = null) {
        if (!pickerPresentacion) return;
        pickerPresentacion.innerHTML = '<option value="">Seleccione</option>';

        if (!selectedProducto) {
            return;
        }

        const presentaciones = presentacionesProducto(selectedProducto);
        presentaciones.forEach((p) => {
            const option = document.createElement('option');
            option.value = String(p.id);
            option.textContent = `${p.nombre} (${Number(p.factor || 1).toFixed(4)} und)`;
            option.dataset.price = precioPresentacion(selectedProducto, p).toFixed(4);
            if (selectedId != null && String(selectedId) === String(p.id)) {
                option.selected = true;
            }
            pickerPresentacion.appendChild(option);
        });

        if (pickerPresentacion.options.length > 1 && pickerPresentacion.selectedIndex <= 0) {
            pickerPresentacion.selectedIndex = 1;
        }
    }

    function renderSearchResults(query) {
        const q = String(query || '').trim().toLowerCase();
        if (!q) {
            pickerResults.style.display = 'none';
            pickerResults.innerHTML = '';
            return;
        }

        const matches = productos
            .filter((item) => `${item.codigo || ''} ${item.nombre}`.toLowerCase().includes(q))
            .slice(0, 10);

        if (!matches.length) {
            pickerResults.style.display = 'none';
            pickerResults.innerHTML = '';
            return;
        }

        pickerResults.style.display = 'block';
        pickerResults.innerHTML = matches.map((item) => `
            <button type="button" class="mobile-search-item" data-id="${item.id}">
                <strong>${item.codigo || '-'} - ${item.nombre}</strong>
                <span>Precio sugerido: Bs ${Number(item.precio || 0).toFixed(2)}</span>
            </button>
        `).join('');

        pickerResults.querySelectorAll('[data-id]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const producto = productos.find((item) => String(item.id) === String(btn.dataset.id)) || null;
                selectProducto(producto);
            });
        });
    }

    function syncSummary() {
        const cards = itemsRoot.querySelectorAll('.mobile-item-card');
        let subtotal = 0;

        cards.forEach((card) => {
            const qty = Number(card.querySelector('[data-role="cantidad"]').value || 0);
            const price = Number(card.querySelector('[data-role="precio"]').value || 0);
            const discount = Number(card.querySelector('[data-role="descuento"]').value || 0);
            const lineSubtotal = Math.max(0, (qty * price) - discount);
            subtotal += lineSubtotal;
            card.querySelector('[data-role="subtotal"]').textContent = formatMoney(lineSubtotal);
        });

        const docDiscount = Number(discountInput.value || 0);
        const taxable = Math.max(0, subtotal - docDiscount);
        const taxPercent = Math.max(0, Number(taxPercentInput?.value || 0));
        const tax = taxable * (taxPercent / 100);
        const total = taxable + tax;

        document.getElementById('sum-subtotal').textContent = formatMoney(subtotal);
        document.getElementById('sum-tax').textContent = formatMoney(tax);
        document.getElementById('sum-total').textContent = formatMoney(total);

        countLabel.textContent = cards.length + ' item(s)';
        emptyState.style.display = cards.length ? 'none' : 'block';
    }

    function wireCard(card) {
        card.querySelectorAll('input').forEach((input) => {
            input.addEventListener('input', syncSummary);
            input.addEventListener('change', syncSummary);
        });
        const bonificacionInput = card.querySelector('[data-role="bonificacion"]');
        const precioInput = card.querySelector('[data-role="precio"]');
        const descuentoInput = card.querySelector('[data-role="descuento"]');
        const toggleBonificacion = () => {
            const isBonificacion = Boolean(bonificacionInput?.checked);
            if (precioInput) {
                if (isBonificacion) {
                    precioInput.dataset.previousValue = precioInput.value;
                    precioInput.value = '0.0000';
                } else if (precioInput.dataset.previousValue && Number(precioInput.value || 0) === 0) {
                    precioInput.value = precioInput.dataset.previousValue;
                }
                precioInput.readOnly = isBonificacion;
            }
            if (descuentoInput) {
                if (isBonificacion) {
                    descuentoInput.dataset.previousValue = descuentoInput.value;
                    descuentoInput.value = '0.00';
                } else if (descuentoInput.dataset.previousValue && Number(descuentoInput.value || 0) === 0) {
                    descuentoInput.value = descuentoInput.dataset.previousValue;
                }
                descuentoInput.readOnly = isBonificacion;
            }
        };
        bonificacionInput?.addEventListener('change', toggleBonificacion);
        toggleBonificacion();
        card.querySelector('[data-role="remove"]').addEventListener('click', () => {
            card.remove();
            syncSummary();
        });
    }

    function addItem() {
        if (!selectedProducto || !pickerProducto.value) {
            alert('Selecciona un producto.');
            return;
        }

        const presentacionOption = pickerPresentacion?.options[pickerPresentacion.selectedIndex];
        const presentacionId = presentacionOption ? Number(presentacionOption.value || 0) : 0;
        const presentacionNombre = presentacionOption ? String(presentacionOption.textContent || 'UND') : 'UND';

        const fragment = template.content.cloneNode(true);
        const card = fragment.querySelector('.mobile-item-card');
        const qty = Number(pickerCantidad.value || 1);
        const isBonificacion = Boolean(pickerBonificacion?.checked);
        const priceBase = Number(selectedProducto.precio || 0);
        const pricePresentacion = Number(presentacionOption?.dataset.price || priceBase);
        const price = isBonificacion ? 0 : (Number.isFinite(pricePresentacion) ? pricePresentacion : priceBase);

        card.querySelector('[data-role="name"]').textContent = selectedProducto.nombre;
        card.querySelector('[data-role="codigo"]').textContent = 'Codigo: ' + (selectedProducto.codigo || '-');
        card.querySelector('[data-role="presentacion_nombre"]').value = presentacionNombre;

        const qtyInput = card.querySelector('[data-role="cantidad"]');
        const priceInput = card.querySelector('[data-role="precio"]');
        const discountInputLine = card.querySelector('[data-role="descuento"]');
        const bonificacionInput = card.querySelector('[data-role="bonificacion"]');

        qtyInput.name = `items[${index}][cantidad]`;
        priceInput.name = `items[${index}][precio_unitario]`;
        discountInputLine.name = `items[${index}][descuento]`;
        bonificacionInput.name = `items[${index}][es_bonificacion]`;

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = `items[${index}][producto_id]`;
        hidden.value = selectedProducto.id;
        card.appendChild(hidden);

        const hiddenPresentacion = document.createElement('input');
        hiddenPresentacion.type = 'hidden';
        hiddenPresentacion.name = `items[${index}][presentacion_id]`;
        hiddenPresentacion.value = presentacionId > 0 ? String(presentacionId) : '';
        card.appendChild(hiddenPresentacion);

        qtyInput.value = qty > 0 ? qty : 1;
        priceInput.value = price.toFixed(4);
        discountInputLine.value = '0';
        bonificacionInput.checked = isBonificacion;

        itemsRoot.appendChild(card);
        wireCard(card);
        syncSummary();

        index += 1;
        pickerProducto.value = '';
        selectedProducto = null;
        renderSelectedProduct();
        if (pickerPresentacion) {
            pickerPresentacion.innerHTML = '<option value="">Seleccione</option>';
        }
        pickerCantidad.value = '1';
        if (pickerBonificacion) {
            pickerBonificacion.checked = false;
        }
        pickerSearch.value = '';
    }

    function addExistingItem(item) {
        const product = productos.find((entry) => String(entry.id) === String(item.producto_id));
        if (!product) return;

        const fragment = template.content.cloneNode(true);
        const card = fragment.querySelector('.mobile-item-card');
        card.querySelector('[data-role="name"]').textContent = product.nombre;
        card.querySelector('[data-role="codigo"]').textContent = 'Codigo: ' + (product.codigo || '-');
        const presentaciones = presentacionesProducto(product);
        const selectedPresentacion = presentaciones.find((entry) => String(entry.id) === String(item.presentacion_id)) || presentaciones[0];
        card.querySelector('[data-role="presentacion_nombre"]').value = item.presentacion_nombre || selectedPresentacion?.nombre || 'UND';

        const qtyInput = card.querySelector('[data-role="cantidad"]');
        const priceInput = card.querySelector('[data-role="precio"]');
        const discountInputLine = card.querySelector('[data-role="descuento"]');
        const bonificacionInput = card.querySelector('[data-role="bonificacion"]');

        qtyInput.name = `items[${index}][cantidad]`;
        priceInput.name = `items[${index}][precio_unitario]`;
        discountInputLine.name = `items[${index}][descuento]`;
        bonificacionInput.name = `items[${index}][es_bonificacion]`;

        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = `items[${index}][producto_id]`;
        hidden.value = product.id;
        card.appendChild(hidden);

        const hiddenPresentacion = document.createElement('input');
        hiddenPresentacion.type = 'hidden';
        hiddenPresentacion.name = `items[${index}][presentacion_id]`;
        hiddenPresentacion.value = item.presentacion_id ?? selectedPresentacion?.id ?? '';
        card.appendChild(hiddenPresentacion);

        qtyInput.value = item.cantidad ?? '1';
        priceInput.value = item.precio_unitario ?? Number(product.precio || 0).toFixed(4);
        discountInputLine.value = item.descuento ?? '0';
        bonificacionInput.checked = Boolean(item.es_bonificacion);

        itemsRoot.appendChild(card);
        wireCard(card);
        index += 1;
    }

    addBtn?.addEventListener('click', addItem);
        clearSearchBtn?.addEventListener('click', () => {
        selectProducto(null);
        pickerCantidad.value = '1';
        if (pickerBonificacion) {
            pickerBonificacion.checked = false;
        }
    });
    pickerSearch?.addEventListener('input', (e) => {
        selectedProducto = null;
        pickerProducto.value = '';
        if (pickerPresentacion) {
            pickerPresentacion.innerHTML = '<option value="">Seleccione</option>';
        }
        renderSelectedProduct();
        renderSearchResults(e.target.value);
    });
    pickerSearch?.addEventListener('change', (e) => {
        const producto = findProductoByQuery(e.target.value);
        if (producto) {
            selectProducto(producto);
        }
    });
    pickerSearch?.addEventListener('blur', (e) => {
        const producto = findProductoByQuery(e.target.value);
        if (producto) {
            selectProducto(producto);
        }
    });
    pickerSearch?.addEventListener('keydown', (e) => {
        if (e.key !== 'Enter') {
            return;
        }
        const producto = findProductoByQuery(e.target.value);
        if (producto) {
            e.preventDefault();
            selectProducto(producto);
        }
    });
    pickerSearch?.addEventListener('focus', (e) => {
        renderSearchResults(e.target.value);
    });
    document.addEventListener('click', (e) => {
        if (!pickerResults.contains(e.target) && e.target !== pickerSearch) {
            pickerResults.style.display = 'none';
        }
    });
    saleType?.addEventListener('change', syncContadoPayment);
    salePaymentMethod?.addEventListener('change', syncContadoPayment);
    if (Array.isArray(initialItems) && initialItems.length) {
        initialItems.forEach((item) => addExistingItem(item));
    }
    discountInput?.addEventListener('input', syncSummary);
    taxPercentInput?.addEventListener('input', syncSummary);
    syncContadoPayment();
    syncSummary();
})();
</script>
@endsection



