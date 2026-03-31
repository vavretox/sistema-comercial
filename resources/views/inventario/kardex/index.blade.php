@extends('layouts.app')

@section('content')
<style>
@media (max-width: 768px) {
    .kardex-resumen-table table { min-width: 980px; }
    .kardex-movimientos-table table { min-width: 1380px; }
}
.page-actions-toolbar {
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:16px;
    flex-wrap:wrap;
}
.page-actions-main {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    align-items:center;
}
.page-actions-more {
    position:relative;
}
.page-actions-more summary {
    list-style:none;
    cursor:pointer;
}
.page-actions-more summary::-webkit-details-marker {
    display:none;
}
.page-actions-panel {
    position:absolute;
    right:0;
    top:calc(100% + 8px);
    min-width:240px;
    padding:12px;
    border:1px solid var(--line);
    border-radius:14px;
    background:linear-gradient(180deg, var(--card-1), var(--card-2));
    box-shadow:var(--shadow);
    display:grid;
    gap:8px;
    z-index:20;
}
</style>
<div class="card">
    <div class="page-header">
        <div>
            <h1>Kardex de Inventario</h1>
            <div class="page-subtitle">Cruce de producto, compras e inventario por almacen</div>
        </div>
        <div class="page-actions-toolbar">
            <div class="page-actions-main"></div>
            <details class="page-actions-more">
                <summary class="btn">Mas acciones</summary>
                <div class="page-actions-panel">
                    <button type="button" class="btn" id="btn-open-export-xlsx">Exportar Excel</button>
                    <button type="button" class="btn" id="btn-open-export-pdf">Exportar PDF</button>
                </div>
            </details>
        </div>
    </div>

    <form method="GET" class="searchbar" style="margin-bottom:14px;">
        <div class="suggest-wrap">
            <input type="text" name="codigo" value="{{ $codigo ?? '' }}" placeholder="Filtrar por codigo" autocomplete="off" data-kardex-suggest="codigo">
            <div class="suggest-list" data-kardex-suggest-list="codigo" hidden></div>
        </div>
        <div class="suggest-wrap">
            <input type="text" name="producto" value="{{ $producto }}" placeholder="Filtrar por producto" autocomplete="off" data-kardex-suggest="producto">
            <div class="suggest-list" data-kardex-suggest-list="producto" hidden></div>
        </div>
        <select name="almacen_id">
            <option value="0">Todos los almacenes</option>
            @foreach($almacenes as $almacen)
                <option value="{{ $almacen->id }}" @selected((string) $almacenId === (string) $almacen->id)>{{ $almacen->nombre }}</option>
            @endforeach
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('inventario.kardex.index') }}">Limpiar</a>
    </form>

    <h3 style="margin:4px 0 10px;">Resumen por producto</h3>
    <div class="table-wrap kardex-resumen-table">
        <table>
            <thead>
                <tr>
                    <th>Codigo</th>
                    <th>Producto</th>
                    <th>Categoria / Marca</th>
                    <th>Unidad</th>
                    <th>Estado</th>
                    <th>Stock actual</th>
                    <th>Precio compra / venta actual</th>
                    <th>Ultima compra</th>
                    <th>Ultimo movimiento</th>
                </tr>
            </thead>
            <tbody>
                @forelse($productos as $p)
                    @php
                        $uCompra = $ultimasComprasPorProducto[(int) $p->id] ?? null;
                        $uMov = $ultimosMovimientosPorProducto[(int) $p->id] ?? null;
                    @endphp
                    <tr>
                        <td>{{ $p->codigo }}</td>
                        <td><a href="{{ route('inventario.productos.show', $p) }}">{{ $p->nombre }}</a></td>
                        <td>
                            <div>{{ $p->categoria?->nombre ?? '-' }}</div>
                            <div class="help">{{ $p->marca?->nombre ?? '-' }}</div>
                        </td>
                        <td>{{ $p->unidadMedida?->abreviatura ?? '-' }}</td>
                        <td>{{ ucfirst((string) $p->estado) }}</td>
                        <td>{{ number_format((float) ($p->stock_actual ?? 0), 4) }}</td>
                        <td>
                            <div>Compra: {{ number_format((float) ($p->precio_compra ?? 0), 2) }}</div>
                            <div>Venta: {{ number_format((float) ($p->precio_venta_minorista ?? 0), 2) }}</div>
                        </td>
                        <td>
                            @if($uCompra)
                                <div>#{{ $uCompra->compra_numero ?? $uCompra->compra_id }}</div>
                                <div class="help">{{ \Illuminate\Support\Carbon::parse($uCompra->compra_fecha)->format('Y-m-d') }} | {{ $uCompra->proveedor_nombre ?? '-' }}</div>
                                <div class="help">Costo: {{ number_format((float) $uCompra->costo_unitario, 4) }} | Cant: {{ number_format((float) $uCompra->cantidad, 4) }}</div>
                            @else
                                <span class="help">Sin compras</span>
                            @endif
                        </td>
                        <td>
                            @if($uMov)
                                <div>{{ $uMov->tipo }} | {{ optional($uMov->fecha)->format('Y-m-d H:i') }}</div>
                                <div class="help">Cant: {{ number_format((float) $uMov->cantidad, 4) }} | Stock: {{ number_format((float) $uMov->stock_nuevo, 4) }}</div>
                            @else
                                <span class="help">Sin movimientos</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9">No hay productos para el filtro seleccionado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px;">{{ $productos->links() }}</div>

    <h3 style="margin:18px 0 10px;">Movimientos de inventario (Kardex)</h3>
    <div class="table-wrap kardex-movimientos-table">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Almacen</th>
                    <th>Codigo</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th>Documento</th>
                    <th>Cantidad</th>
                    <th>Costo Unit.</th>
                    <th>Costo Total</th>
                    <th>Stock (antes / nuevo)</th>
                    <th>Proveedor</th>
                    <th>Usuario</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movimientos as $m)
                    <tr>
                        <td>{{ optional($m->fecha)->format('Y-m-d H:i') }}</td>
                        <td>{{ $m->almacen?->nombre ?? '-' }}</td>
                        <td>{{ $m->producto?->codigo ?? '-' }}</td>
                        <td>{{ $m->producto?->nombre ?? '-' }}</td>
                        <td>{{ $m->tipo }}</td>
                        <td>
                            @if($m->documento_tipo === 'compra' && !empty($m->compra_numero))
                                Compra #{{ $m->compra_numero }}
                            @else
                                {{ $m->documento_tipo ?: '-' }}{{ $m->documento_id ? ' #' . $m->documento_id : '' }}
                            @endif
                            @if(!empty($m->observacion))
                                <div class="help">{{ $m->observacion }}</div>
                            @endif
                        </td>
                        <td>{{ number_format((float) $m->cantidad, 4) }}</td>
                        <td>{{ number_format((float) $m->costo_unitario, 4) }}</td>
                        <td>{{ number_format((float) $m->costo_total, 4) }}</td>
                        <td>{{ number_format((float) $m->stock_anterior, 4) }} / {{ number_format((float) $m->stock_nuevo, 4) }}</td>
                        <td>{{ $m->proveedor_nombre ?? '-' }}</td>
                        <td>{{ $m->usuario_nombre ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="12">No hay movimientos de kardex para el filtro seleccionado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:12px;">{{ $movimientos->links() }}</div>
</div>

<dialog id="modal-export-xlsx" class="mini-modal">
    <div class="mini-modal-box" style="min-width:560px;">
        <div class="mini-modal-head">
            <div>
                <h3>Exportar Excel</h3>
                <div class="help">Selecciona los campos para exportar kardex.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('inventario.kardex.exportar.xlsx') }}" class="stack-14">
            @csrf
            <input type="hidden" name="codigo" value="{{ $codigo ?? '' }}">
            <input type="hidden" name="producto" value="{{ $producto }}">
            <input type="hidden" name="almacen_id" value="{{ $almacenId }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="fecha" checked><span>Fecha</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="almacen" checked><span>Almacen</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="codigo" checked><span>Codigo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="producto" checked><span>Producto</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="tipo" checked><span>Tipo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="documento_tipo" checked><span>Documento tipo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="documento_id" checked><span>Documento ID</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="documento" checked><span>Documento</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="cantidad" checked><span>Cantidad</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="costo_unitario"><span>Costo unitario</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="costo_total"><span>Costo total</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock_anterior"><span>Stock anterior</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock_nuevo" checked><span>Stock nuevo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="proveedor"><span>Proveedor</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="usuario"><span>Usuario</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="observacion"><span>Observacion</span></label>
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-export-xlsx">Cancelar</button>
                <button type="submit" class="btn btn-primary">Generar Excel</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="modal-export-pdf" class="mini-modal">
    <div class="mini-modal-box" style="min-width:560px;">
        <div class="mini-modal-head">
            <div>
                <h3>Exportar PDF</h3>
                <div class="help">Selecciona los campos para exportar kardex.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('inventario.kardex.exportar.pdf') }}" target="_blank" class="stack-14">
            @csrf
            <input type="hidden" name="codigo" value="{{ $codigo ?? '' }}">
            <input type="hidden" name="producto" value="{{ $producto }}">
            <input type="hidden" name="almacen_id" value="{{ $almacenId }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="fecha" checked><span>Fecha</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="almacen" checked><span>Almacen</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="codigo" checked><span>Codigo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="producto" checked><span>Producto</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="tipo" checked><span>Tipo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="documento_tipo" checked><span>Documento tipo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="documento_id" checked><span>Documento ID</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="documento" checked><span>Documento</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="cantidad" checked><span>Cantidad</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="costo_unitario"><span>Costo unitario</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="costo_total"><span>Costo total</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock_anterior"><span>Stock anterior</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock_nuevo" checked><span>Stock nuevo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="proveedor"><span>Proveedor</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="usuario"><span>Usuario</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="observacion"><span>Observacion</span></label>
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-export-pdf">Cancelar</button>
                <button type="submit" class="btn btn-primary">Generar PDF</button>
            </div>
        </form>
    </div>
</dialog>

<style>
.mini-modal { border:1px solid var(--line); border-radius:14px; padding:0; background:transparent; }
.mini-modal::backdrop { background: rgba(2, 6, 23, .55); }
.mini-modal-box { max-width:96vw; padding:16px; background:linear-gradient(180deg, var(--card-1), var(--card-2)); color:var(--text); border:1px solid var(--line); border-radius:14px; display:grid; gap:12px; box-shadow:var(--shadow); }
.mini-modal-box h3 { margin:0 0 4px; }
.mini-modal-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding-bottom:10px; border-bottom:1px solid var(--line-soft); }
.suggest-wrap { position: relative; min-width: 240px; }
.suggest-wrap > input { width: 100%; }
.suggest-list {
    position: absolute;
    top: calc(100% + 4px);
    left: 0;
    right: 0;
    z-index: 40;
    background: var(--card);
    border: 1px solid var(--line);
    border-radius: 10px;
    box-shadow: var(--shadow);
    overflow: hidden;
    max-height: 260px;
    overflow-y: auto;
}
.suggest-item {
    width: 100%;
    border: 0;
    background: transparent;
    color: var(--text);
    text-align: left;
    padding: 10px 12px;
    cursor: pointer;
    display: block;
}
.suggest-item:hover { background: rgba(59,130,246,.10); }
.suggest-item small { color: var(--muted); display: block; margin-top: 2px; }
</style>

<script>
(() => {
    const modalXlsx = document.getElementById('modal-export-xlsx');
    const openXlsx = document.getElementById('btn-open-export-xlsx');
    const closeXlsx = document.getElementById('btn-close-export-xlsx');
    openXlsx?.addEventListener('click', () => modalXlsx?.showModal?.());
    closeXlsx?.addEventListener('click', () => modalXlsx?.close?.());

    const modalPdf = document.getElementById('modal-export-pdf');
    const openPdf = document.getElementById('btn-open-export-pdf');
    const closePdf = document.getElementById('btn-close-export-pdf');
    openPdf?.addEventListener('click', () => modalPdf?.showModal?.());
    closePdf?.addEventListener('click', () => modalPdf?.close?.());

    const skuInput = document.querySelector('[data-kardex-suggest="codigo"]');
    const productoInput = document.querySelector('[data-kardex-suggest="producto"]');
    const skuList = document.querySelector('[data-kardex-suggest-list="codigo"]');
    const productoList = document.querySelector('[data-kardex-suggest-list="producto"]');
    if (!skuInput || !productoInput || !skuList || !productoList) return;

    const urlBase = @json(route('inventario.kardex.sugerencias.productos'));
    let timer = null;

    const closeLists = () => {
        skuList.hidden = true;
        productoList.hidden = true;
        skuList.innerHTML = '';
        productoList.innerHTML = '';
    };

    const renderList = (items, targetList) => {
        targetList.innerHTML = '';
        if (!items.length) {
            targetList.hidden = true;
            return;
        }
        items.forEach((it) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'suggest-item';
            btn.innerHTML = '<strong>' + it.codigo + '</strong> - ' + it.nombre + '<small>' + it.label + '</small>';
            btn.addEventListener('click', () => {
                skuInput.value = it.codigo;
                productoInput.value = it.nombre;
                closeLists();
            });
            targetList.appendChild(btn);
        });
        targetList.hidden = false;
    };

    const buscar = (term, targetList) => {
        if (!term || term.length < 2) {
            targetList.hidden = true;
            targetList.innerHTML = '';
            return;
        }
        fetch(urlBase + '?q=' + encodeURIComponent(term), { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then((r) => r.ok ? r.json() : [])
            .then((data) => renderList(Array.isArray(data) ? data : [], targetList))
            .catch(() => {
                targetList.hidden = true;
                targetList.innerHTML = '';
            });
    };

    const onInput = (input, targetList) => {
        clearTimeout(timer);
        timer = setTimeout(() => buscar(input.value.trim(), targetList), 220);
    };

    skuInput.addEventListener('input', () => onInput(skuInput, skuList));
    productoInput.addEventListener('input', () => onInput(productoInput, productoList));
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.suggest-wrap')) closeLists();
    });
})();
</script>
@endsection

