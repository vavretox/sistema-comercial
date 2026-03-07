@extends('layouts.app')

@section('content')
<style>
@media (max-width: 768px) {
    .inventario-stock-table table { min-width: 1120px; }
}
</style>
<div class="card">
    <div class="page-header">
        <div>
            <h1>Inventario</h1>
            <div class="page-subtitle">Stock por almacen</div>
        </div>
        <div class="actions">
            <button type="button" class="btn" id="btn-open-import">Importar Excel</button>
            <button type="button" class="btn" id="btn-open-export-xlsx">Exportar Excel</button>
            <button type="button" class="btn" id="btn-open-export-pdf">Exportar PDF</button>
            <a href="{{ route('inventario.stock.plantilla') }}" class="btn">Descargar plantilla</a>
            <a class="btn" href="{{ route('inventario.almacenes.index') }}">Ver almacenes</a>
        </div>
    </div>

    <form method="GET" class="searchbar" style="margin:12px 0;">
        <input name="q" value="{{ $q }}" placeholder="Buscar producto / SKU / codigo">
        <select name="almacen_id">
            @forelse($almacenes as $almacen)
                <option value="{{ $almacen->id }}" @selected((string) $almacenId === (string) $almacen->id)>{{ $almacen->nombre }}</option>
            @empty
                <option value="">Sin almacenes activos</option>
            @endforelse
        </select>
        <label class="filter-check">
            <input type="checkbox" name="solo_con_stock" value="1" @checked($soloConStock)>
            <span>Solo con stock</span>
        </label>
        <button class="btn">Filtrar</button>
    </form>

    <div class="table-wrap inventario-stock-table">
        <table>
            <thead>
                <tr>
                    <th>Almacen</th>
                    <th>SKU</th>
                    <th>Producto</th>
                    <th>Categoria</th>
                    <th>Unidad</th>
                    <th>Ingresos (fecha / cantidad)</th>
                    <th>Prox. vencimiento</th>
                    <th>Stock actual</th>
                    <th>Disponible</th>
                    <th>Actualizar stock</th>
                </tr>
            </thead>
            <tbody>
                @forelse($productos as $row)
                    @php
                        $disponible = (float) $row->stock_actual - (float) $row->stock_reservado;
                        $key = $row->id . '-' . $almacenId;
                        $ingresos = $ingresosPorStock[$key] ?? collect();
                        $vencimiento = $vencimientosPorProducto[$row->id] ?? null;
                        $diasVencimiento = !empty($vencimiento['fecha_vencimiento'])
                            ? now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($vencimiento['fecha_vencimiento'])->startOfDay(), false)
                            : null;
                    @endphp
                    <tr>
                        <td>{{ $almacenSeleccionado?->nombre ?? '-' }}</td>
                        <td>{{ $row->sku ?? '-' }}</td>
                        <td>
                            <a href="{{ route('inventario.productos.show', $row) }}">{{ $row->nombre }}</a>
                        </td>
                        <td>{{ $row->categoria?->nombre ?? '-' }}</td>
                        <td>{{ $row->unidadMedida?->abreviatura ?? '-' }}</td>
                        <td>
                            @if(!$almacenSeleccionado)
                                <span class="help">Seleccione un almacen</span>
                            @elseif($ingresos->isEmpty())
                                <span class="help">Sin ingresos</span>
                            @else
                                <button
                                    type="button"
                                    class="btn btn-sm btn-ingresos"
                                    data-producto="{{ $row->nombre ?? 'Producto' }}"
                                    data-almacen="{{ $almacenSeleccionado?->nombre ?? 'Almacen' }}"
                                    data-ingresos='@json($ingresos->values())'
                                >
                                    Ver ingresos ({{ $ingresos->count() }})
                                </button>
                            @endif
                        </td>
                        <td>
                            @if(!empty($vencimiento['fecha_vencimiento']))
                                <div>{{ $vencimiento['fecha_vencimiento'] }}</div>
                                <div class="help">Lote {{ $vencimiento['numero_lote'] ?: '-' }}</div>
                                <div class="help">
                                    @if($diasVencimiento !== null && $diasVencimiento < 0)
                                        <span class="badge badge-danger">Vencido</span>
                                    @elseif($diasVencimiento !== null && $diasVencimiento <= $diasAlertaVencimiento)
                                        <span class="badge badge-warn">Pronto a vencer</span>
                                    @else
                                        <span class="badge badge-ok-soft">Vigente</span>
                                    @endif
                                </div>
                            @else
                                <span class="help">Sin vencimiento</span>
                            @endif
                        </td>
                        <td>{{ number_format((float) $row->stock_actual, 4) }}</td>
                        <td>{{ number_format($disponible, 4) }}</td>
                        <td style="min-width: 220px;">
                            @if($almacenSeleccionado)
                                <form method="POST" action="{{ route('inventario.stock.actualizar') }}" class="stock-edit-form">
                                    @csrf
                                    <input type="hidden" name="producto_id" value="{{ $row->id }}">
                                    <input type="hidden" name="almacen_id" value="{{ $almacenId }}">
                                    <input type="hidden" name="q" value="{{ $q }}">
                                    <input type="hidden" name="solo_con_stock" value="{{ $soloConStock ? '1' : '0' }}">
                                    <input
                                        type="number"
                                        step="0.0001"
                                        min="0"
                                        name="stock_actual"
                                        value="{{ number_format((float) $row->stock_actual, 4, '.', '') }}"
                                        required
                                    >
                                    <button class="btn btn-sm btn-primary" type="submit">Guardar</button>
                                </form>
                            @else
                                <span class="help">No hay almacen activo</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10">No se encontraron productos en inventario.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px;">{{ $productos->links() }}</div>
</div>

@if(session('import_success'))
<dialog id="modal-import-success" class="mini-modal">
    <div class="mini-modal-box" style="min-width:620px;">
        <div class="mini-modal-head">
            <div>
                <h3>Importacion correcta</h3>
                <div class="help">La importacion de inventario finalizo correctamente.</div>
            </div>
            <button type="button" class="btn" id="btn-close-import-success">Cerrar</button>
        </div>
        <div>{{ session('import_success') }}</div>
    </div>
</dialog>
@endif

@if(session('import_warning'))
<dialog id="modal-import-warning" class="mini-modal">
    <div class="mini-modal-box" style="min-width:620px;">
        <div class="mini-modal-head">
            <div>
                <h3>Advertencia de importacion</h3>
                <div class="help">La importacion se proceso con observaciones.</div>
            </div>
            <button type="button" class="btn" id="btn-close-import-warning">Cerrar</button>
        </div>
        <div>{{ session('import_warning') }}</div>
    </div>
</dialog>
@endif

<dialog id="modal-ingresos" class="mini-modal">
    <div class="mini-modal-box" style="min-width:640px;">
        <div class="mini-modal-head">
            <div>
                <h3 id="modal-ingresos-title" style="margin:0 0 4px;">Ingresos</h3>
                <div class="help" id="modal-ingresos-subtitle"></div>
            </div>
            <button type="button" class="btn" id="cerrar-modal-ingresos">Cerrar</button>
        </div>
        <div class="table-wrap" style="max-height:360px; overflow:auto;">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Cantidad ingresada</th>
                    </tr>
                </thead>
                <tbody id="modal-ingresos-body">
                </tbody>
            </table>
        </div>
    </div>
</dialog>

<dialog id="modal-import-productos" class="mini-modal">
    <div class="mini-modal-box" style="min-width:540px;">
        <div class="mini-modal-head">
            <div>
                <h3>Importar productos</h3>
                <div class="help">Columnas: almacen_codigo, sku, nombre, stock_actual.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('inventario.stock.importar') }}" enctype="multipart/form-data" class="stack-14">
            @csrf
            <div class="field">
                <label for="archivo_importacion">Archivo</label>
                <input id="archivo_importacion" name="archivo_importacion" type="file" accept=".csv,.txt,.xlsx,.xls" required>
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-import">Cancelar</button>
                <button type="submit" class="btn btn-primary">Importar</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="modal-export-xlsx" class="mini-modal">
    <div class="mini-modal-box" style="min-width:560px;">
        <div class="mini-modal-head">
            <div>
                <h3>Exportar Excel</h3>
                <div class="help">Selecciona los datos que deseas exportar.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('inventario.stock.exportar.xlsx') }}" class="stack-14">
            @csrf
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="almacen_id" value="{{ $almacenId }}">
            <input type="hidden" name="solo_con_stock" value="{{ $soloConStock ? '1' : '0' }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="almacen" checked><span>Almacen</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="sku" checked><span>SKU</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nombre" checked><span>Producto</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="categoria" checked><span>Categoria</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="unidad" checked><span>Unidad</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock_actual" checked><span>Stock actual</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock_reservado"><span>Stock reservado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="disponible"><span>Disponible</span></label>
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
                <div class="help">Selecciona los datos que deseas imprimir.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('inventario.stock.exportar.pdf') }}" target="_blank" class="stack-14">
            @csrf
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="almacen_id" value="{{ $almacenId }}">
            <input type="hidden" name="solo_con_stock" value="{{ $soloConStock ? '1' : '0' }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="almacen" checked><span>Almacen</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="sku" checked><span>SKU</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nombre" checked><span>Producto</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="categoria" checked><span>Categoria</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="unidad" checked><span>Unidad</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock_actual" checked><span>Stock actual</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock_reservado"><span>Stock reservado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="disponible"><span>Disponible</span></label>
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-export-pdf">Cancelar</button>
                <button type="submit" class="btn btn-primary">Generar PDF</button>
            </div>
        </form>
    </div>
</dialog>

@if(session('warning_modal'))
<dialog id="modal-warning-import" class="mini-modal">
    <div class="mini-modal-box" style="min-width:620px;">
        <div class="mini-modal-head">
            <div>
                <h3>Advertencia de importacion</h3>
                <div class="help">Se detectaron filas invalidas en el archivo.</div>
            </div>
            <button type="button" class="btn" id="btn-close-warning-import">Cerrar</button>
        </div>
        <div>{{ session('warning_modal') }}</div>
    </div>
</dialog>
@endif

<style>
.mini-modal { border:1px solid var(--line); border-radius:14px; padding:0; background:transparent; }
.mini-modal::backdrop { background: rgba(2, 6, 23, .55); }
.mini-modal-box { max-width:96vw; padding:16px; background:linear-gradient(180deg, var(--card-1), var(--card-2)); color:var(--text); border:1px solid var(--line); border-radius:14px; display:grid; gap:12px; box-shadow:var(--shadow); }
.mini-modal-box h3 { margin:0 0 4px; }
.mini-modal-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; padding-bottom:10px; border-bottom:1px solid var(--line-soft); }
.stock-edit-form { display:flex; gap:8px; align-items:center; }
.stock-edit-form input { width:110px; }
</style>

<script>
(() => {
    const modalImport = document.getElementById('modal-import-productos');
    const openImport = document.getElementById('btn-open-import');
    const closeImport = document.getElementById('btn-close-import');
    openImport?.addEventListener('click', () => modalImport?.showModal?.());
    closeImport?.addEventListener('click', () => modalImport?.close?.());

    const modalPdf = document.getElementById('modal-export-pdf');
    const openPdf = document.getElementById('btn-open-export-pdf');
    const closePdf = document.getElementById('btn-close-export-pdf');
    openPdf?.addEventListener('click', () => modalPdf?.showModal?.());
    closePdf?.addEventListener('click', () => modalPdf?.close?.());

    const modalXlsx = document.getElementById('modal-export-xlsx');
    const openXlsx = document.getElementById('btn-open-export-xlsx');
    const closeXlsx = document.getElementById('btn-close-export-xlsx');
    openXlsx?.addEventListener('click', () => modalXlsx?.showModal?.());
    closeXlsx?.addEventListener('click', () => modalXlsx?.close?.());

    const modalWarning = document.getElementById('modal-warning-import');
    const closeWarning = document.getElementById('btn-close-warning-import');
    if (modalWarning?.showModal) modalWarning.showModal();
    closeWarning?.addEventListener('click', () => modalWarning?.close?.());

    const modalImportSuccess = document.getElementById('modal-import-success');
    const closeImportSuccess = document.getElementById('btn-close-import-success');
    if (modalImportSuccess?.showModal) modalImportSuccess.showModal();
    closeImportSuccess?.addEventListener('click', () => modalImportSuccess?.close?.());

    const modalImportWarning = document.getElementById('modal-import-warning');
    const closeImportWarning = document.getElementById('btn-close-import-warning');
    if (modalImportWarning?.showModal) modalImportWarning.showModal();
    closeImportWarning?.addEventListener('click', () => modalImportWarning?.close?.());

    const modal = document.getElementById('modal-ingresos');
    const title = document.getElementById('modal-ingresos-title');
    const subtitle = document.getElementById('modal-ingresos-subtitle');
    const body = document.getElementById('modal-ingresos-body');
    const closeBtn = document.getElementById('cerrar-modal-ingresos');

    function openIngresosModal(btn) {
        if (!modal || !body || !title || !subtitle) return;
        const producto = btn.dataset.producto || 'Producto';
        const almacen = btn.dataset.almacen || 'Almacen';
        let ingresos = [];
        try {
            ingresos = JSON.parse(btn.dataset.ingresos || '[]');
        } catch (_) {
            ingresos = [];
        }

        title.textContent = 'Historial de ingresos';
        subtitle.textContent = producto + ' | ' + almacen;
        body.innerHTML = '';

        if (!ingresos.length) {
            body.innerHTML = '<tr><td colspan="2">Sin ingresos registrados.</td></tr>';
        } else {
            ingresos.forEach((mov) => {
                const fecha = mov.fecha || '-';
                const cantidad = Number(mov.cantidad || 0).toFixed(4);
                const tr = document.createElement('tr');
                tr.innerHTML = '<td>' + fecha + '</td><td>+' + cantidad + '</td>';
                body.appendChild(tr);
            });
        }

        if (modal.showModal) modal.showModal();
    }

    document.querySelectorAll('.btn-ingresos').forEach((btn) => {
        btn.addEventListener('click', () => openIngresosModal(btn));
    });
    closeBtn?.addEventListener('click', () => modal?.close());
})();
</script>
@endsection

