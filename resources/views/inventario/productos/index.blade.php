@extends('layouts.app')

@section('content')
<style>
@media (max-width: 768px) {
    .productos-index-table table { min-width: 980px; }
}
.productos-toolbar {
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:16px;
    flex-wrap:wrap;
}
.productos-toolbar-main,
.productos-badges,
.productos-list-head {
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    align-items:center;
}
.productos-toolbar-more {
    position:relative;
}
.productos-toolbar-more summary {
    list-style:none;
    cursor:pointer;
}
.productos-toolbar-more summary::-webkit-details-marker {
    display:none;
}
.productos-toolbar-panel {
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
.productos-resumen {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));
    gap:12px;
    margin-bottom:14px;
}
.productos-resumen-card,
.productos-filtros {
    border:1px solid var(--line);
    border-radius:16px;
    background:linear-gradient(180deg, var(--card-1), var(--card-2));
}
.productos-resumen-card {
    padding:14px;
}
.productos-resumen-card strong {
    display:block;
    margin-top:4px;
    font-size:1.5rem;
    line-height:1.1;
}
.productos-filtros {
    padding:14px;
    margin-bottom:14px;
}
.productos-filtros-head,
.productos-list-head {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}
.productos-filtros-head {
    margin-bottom:10px;
}
.productos-filtros-form {
    display:grid;
    grid-template-columns:minmax(260px, 2fr) minmax(180px, 1fr) auto auto;
    gap:10px;
}
@media (max-width: 900px) {
    .productos-filtros-form {
        grid-template-columns:1fr;
    }
}
</style>

<div class="card">
    <div class="page-header">
        <div>
            <h1>Productos</h1>
            <div class="page-subtitle">Administra el catalogo de productos y sus datos principales.</div>
        </div>
        <div class="productos-toolbar">
            <div class="productos-toolbar-main">
                <a href="{{ route('inventario.productos.create') }}" class="btn btn-primary">+ Nuevo producto</a>
                <a href="{{ route('inventario.productos.plantilla') }}" class="btn">Plantilla</a>
            </div>
            <details class="productos-toolbar-more">
                <summary class="btn">Mas acciones</summary>
                <div class="productos-toolbar-panel">
                    <button type="button" class="btn" id="btn-open-import">Importar Excel</button>
                    <button type="button" class="btn" id="btn-open-export-xlsx">Exportar Excel</button>
                    <button type="button" class="btn" id="btn-open-export-pdf">Exportar PDF</button>
                </div>
            </details>
        </div>
    </div>

    <div class="productos-resumen">
        <div class="productos-resumen-card">
            <div class="help">Productos visibles</div>
            <strong>{{ number_format((int) ($resumen['total'] ?? 0)) }}</strong>
            <div class="help">Segun los filtros aplicados</div>
        </div>
        <div class="productos-resumen-card">
            <div class="help">Activos</div>
            <strong>{{ number_format((int) ($resumen['activos'] ?? 0)) }}</strong>
            <div class="help">Listos para operar</div>
        </div>
        <div class="productos-resumen-card">
            <div class="help">Stock bajo</div>
            <strong>{{ number_format((int) ($resumen['stock_bajo'] ?? 0)) }}</strong>
            <div class="help">En o por debajo del minimo</div>
        </div>
        <div class="productos-resumen-card">
            <div class="help">Descontinuados</div>
            <strong>{{ number_format((int) ($resumen['descontinuados'] ?? 0)) }}</strong>
            <div class="help">Para limpiar el catalogo comercial</div>
        </div>
    </div>

    <div class="productos-filtros">
        <div class="productos-filtros-head">
            <div>
                <strong>Buscar y filtrar</strong>
                <div class="help">Ubica productos por codigo, nombre o codigo de barras sin abrir mas pantallas.</div>
            </div>
            <div class="productos-badges">
                <span class="badge badge-ok-soft">{{ $productos->total() }} resultados</span>
                <span class="badge {{ $filtrosActivos->isEmpty() ? 'badge-off' : 'badge-warn' }}">
                    {{ $filtrosActivos->isEmpty() ? 'Sin filtros activos' : $filtrosActivos->count() . ' filtros activos' }}
                </span>
            </div>
        </div>

        <form method="GET" class="productos-filtros-form" id="productos-search-form">
            <input type="text" name="q" id="productos-search-q" value="{{ $q }}" placeholder="Buscar por nombre, codigo o codigo barras" autocomplete="off" list="productos-search-datalist" data-suggest-url="{{ route('inventario.productos.sugerencias') }}">
            <datalist id="productos-search-datalist"></datalist>
            <select name="estado">
                <option value="">Todos los estados</option>
                <option value="activo" @selected($estado === 'activo')>Activo</option>
                <option value="inactivo" @selected($estado === 'inactivo')>Inactivo</option>
                <option value="descontinuado" @selected($estado === 'descontinuado')>Descontinuado</option>
            </select>
            <button class="btn" type="submit">Aplicar</button>
            <a href="{{ route('inventario.productos.index') }}" class="btn">Limpiar</a>
        </form>
    </div>

    @if(session('import_pending'))
        @php $pending = session('import_pending'); @endphp
        <div class="card" style="margin-bottom:12px; border:1px solid #fbbf24;">
            <div><strong>Se encontraron {{ (int) ($pending['count'] ?? 0) }} registros con codigo ya existente.</strong></div>
            @if(!empty($pending['ejemplos']))
                <div class="help" style="margin-top:6px;">
                    Ejemplos:
                    @foreach($pending['ejemplos'] as $e)
                        <span>[L{{ $e['line'] ?? '?' }}: {{ $e['codigo'] ?? '' }}]</span>
                    @endforeach
                </div>
            @endif
            <div class="actions" style="margin-top:10px;">
                <form method="POST" action="{{ route('inventario.productos.importar') }}">
                    @csrf
                    <input type="hidden" name="import_token" value="{{ $pending['token'] ?? '' }}">
                    <input type="hidden" name="import_action" value="overwrite">
                    <button class="btn btn-primary" type="submit">Sobreescribir</button>
                </form>
                <form method="POST" action="{{ route('inventario.productos.importar') }}">
                    @csrf
                    <input type="hidden" name="import_token" value="{{ $pending['token'] ?? '' }}">
                    <input type="hidden" name="import_action" value="cancel">
                    <button class="btn" type="submit">Cancelar</button>
                </form>
            </div>
        </div>
    @endif

    @if($productos->count() === 0)
        <div class="help">No hay productos registrados.</div>
    @else
        <div class="productos-list-head" style="margin-bottom:12px;">
            <div>
                <strong>Listado de productos</strong>
                <div class="help">Revisa primero estado y stock; las acciones quedan al final de cada fila.</div>
            </div>
            <div class="productos-badges">
                <span class="badge badge-ok-soft">Pagina {{ $productos->currentPage() }} de {{ $productos->lastPage() }}</span>
                <span class="badge badge-ok-soft">{{ $productos->count() }} en esta pagina</span>
            </div>
        </div>

        <div class="table-wrap productos-index-table">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Codigo</th>
                        <th>Producto</th>
                        <th>Categoria</th>
                        <th>Unidad</th>
                        <th>Precios</th>
                        <th>Stock</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($productos as $producto)
                        @php
                            $stockActual = (float) ($producto->stock_almacenes_sum_stock_actual ?? 0);
                            $stockBadge = $stockActual <= (float) ($producto->stock_minimo ?? 0) ? 'badge-danger' : (((float) $producto->stock_maximo > 0 && $stockActual >= (float) $producto->stock_maximo) ? 'badge-warn' : 'badge-ok-soft');
                            $stockLabel = $stockActual <= (float) ($producto->stock_minimo ?? 0) ? 'Bajo minimo' : ((((float) $producto->stock_maximo > 0) && $stockActual >= (float) $producto->stock_maximo) ? 'Sobre stock' : 'Normal');
                            $estadoBadge = $producto->estado === 'activo' ? 'badge-ok' : ($producto->estado === 'descontinuado' ? 'badge-warn' : 'badge-off');
                        @endphp
                        <tr>
                            <td>{{ $producto->id }}</td>
                            <td>{{ $producto->codigo }}</td>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div style="width:46px; height:46px; border-radius:10px; overflow:hidden; border:1px solid var(--line-soft); display:flex; align-items:center; justify-content:center; background:var(--card-2); flex:0 0 46px;">
                                        @if(!empty($producto->imagen))
                                            <img src="{{ asset('storage/' . ltrim($producto->imagen, '/')) }}" alt="{{ $producto->nombre }}" style="width:100%; height:100%; object-fit:cover;">
                                        @else
                                            <span class="help" style="font-size:11px;">Sin foto</span>
                                        @endif
                                    </div>
                                    <div>
                                        <div><strong>{{ $producto->nombre }}</strong></div>
                                        <div class="help">{{ $producto->codigo_barras ?: 'Sin codigo de barras' }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $producto->categoria->nombre ?? '-' }}</td>
                            <td>{{ $producto->unidadMedida->abreviatura ?? '-' }}</td>
                            <td>
                                <div class="help">Compra: {{ number_format((float) $producto->precio_compra, 2) }}</div>
                                <div class="help">Venta: {{ number_format((float) $producto->precio_venta_minorista, 2) }}</div>
                            </td>
                            <td>
                                <div>{{ number_format($stockActual, 4) }}</div>
                                <div class="help"><span class="badge {{ $stockBadge }}">{{ $stockLabel }}</span></div>
                            </td>
                            <td>
                                <span class="badge {{ $estadoBadge }}">{{ ucfirst($producto->estado) }}</span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn" href="{{ route('inventario.productos.show', $producto) }}">Ver</a>
                                    <a class="btn" href="{{ route('inventario.productos.edit', $producto) }}">Editar</a>
                                    <form method="POST" action="{{ route('inventario.productos.destroy', $producto) }}" onsubmit="return confirm('¿Eliminar producto?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-danger" type="submit">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:14px;">
            {{ $productos->links() }}
        </div>
    @endif
</div>

@if(session('import_success'))
<dialog id="modal-import-success" class="mini-modal">
    <div class="mini-modal-box" style="min-width:520px;">
        <div class="mini-modal-head">
            <div>
                <h3>Importacion correcta</h3>
                <div class="help">Los productos se importaron correctamente.</div>
            </div>
        </div>
        <div>{{ session('import_success') }}</div>
        <div class="actions" style="justify-content:flex-end;">
            <button type="button" class="btn btn-primary" id="btn-close-import-success">Aceptar</button>
        </div>
    </div>
</dialog>
@endif

<dialog id="modal-import-productos" class="mini-modal">
    <div class="mini-modal-box" style="min-width:540px;">
        <div class="mini-modal-head">
            <div>
                <h3>Importar productos</h3>
                <div class="help">Puedes importar XLSX o CSV UTF-8.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('inventario.productos.importar') }}" enctype="multipart/form-data" class="stack-14">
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
        <form method="GET" action="{{ route('inventario.productos.exportar.xlsx') }}" class="stack-14">
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="estado" value="{{ $estado }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="id"><span>ID</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="codigo" checked><span>Codigo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nombre" checked><span>Nombre</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="codigo_barras"><span>Codigo barras</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="categoria" checked><span>Categoria</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="marca"><span>Marca</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="unidad"><span>Unidad</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="precio_compra"><span>Precio compra</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="precio_venta_minorista" checked><span>Precio minorista</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="precio_venta_mayorista"><span>Precio mayorista</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock" checked><span>Stock</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="estado"><span>Estado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="descripcion"><span>Descripcion</span></label>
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
        <form method="POST" action="{{ route('inventario.productos.exportar.pdf') }}" target="_blank" class="stack-14">
            @csrf
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="estado" value="{{ $estado }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="id"><span>ID</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="codigo" checked><span>Codigo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nombre" checked><span>Nombre</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="codigo_barras"><span>Codigo barras</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="categoria" checked><span>Categoria</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="marca"><span>Marca</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="unidad"><span>Unidad</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="precio_compra"><span>Precio compra</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="precio_venta_minorista" checked><span>Precio minorista</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="precio_venta_mayorista"><span>Precio mayorista</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="stock" checked><span>Stock</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="estado"><span>Estado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="descripcion"><span>Descripcion</span></label>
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
</style>

<script>
(() => {
    const modalImportSuccess = document.getElementById('modal-import-success');
    const closeImportSuccess = document.getElementById('btn-close-import-success');
    if (modalImportSuccess?.showModal) {
        modalImportSuccess.showModal();
    }
    closeImportSuccess?.addEventListener('click', () => modalImportSuccess?.close?.());

    const modal = document.getElementById('modal-import-productos');
    const openBtn = document.getElementById('btn-open-import');
    const closeBtn = document.getElementById('btn-close-import');
    openBtn?.addEventListener('click', () => modal?.showModal?.());
    closeBtn?.addEventListener('click', () => modal?.close?.());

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

    const form = document.getElementById('productos-search-form');
    const qInput = document.getElementById('productos-search-q');
    const estadoSelect = form?.querySelector('select[name="estado"]');
    const datalist = document.getElementById('productos-search-datalist');
    const suggestUrl = qInput?.dataset?.suggestUrl || '';
    let timer = null;
    let abortCtrl = null;

    const renderSuggestions = (items) => {
        if (!datalist) return;
        datalist.innerHTML = '';
        (items || []).forEach((item) => {
            const opt = document.createElement('option');
            opt.value = item.nombre || item.codigo || item.texto || '';
            if (item.codigo && item.nombre) {
                opt.label = `${item.codigo} - ${item.nombre}`;
            }
            datalist.appendChild(opt);
        });
    };

    const fetchSuggestions = async () => {
        if (!qInput || !suggestUrl) return;
        const term = qInput.value.trim();
        if (term.length < 2) {
            renderSuggestions([]);
            return;
        }
        abortCtrl?.abort?.();
        abortCtrl = new AbortController();
        try {
            const url = suggestUrl + '?q=' + encodeURIComponent(term) + '&estado=' + encodeURIComponent(estadoSelect?.value || '');
            const res = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal,
            });
            if (!res.ok) return;
            const data = await res.json();
            renderSuggestions(Array.isArray(data) ? data : []);
        } catch (_e) {
            // Ignorar errores de red o cancelacion para no romper la UI.
        }
    };

    qInput?.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(fetchSuggestions, 220);
    });

    qInput?.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        form?.submit();
    });

    qInput?.addEventListener('change', () => {
        form?.submit();
    });

    estadoSelect?.addEventListener('change', () => {
        form?.submit();
    });
})();
</script>
@endsection
