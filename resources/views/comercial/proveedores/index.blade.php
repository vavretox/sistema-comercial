@extends('layouts.app')

@section('content')
<style>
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
            <h1>Proveedores</h1>
            <div class="page-subtitle">Administra proveedores y su informacion comercial principal.</div>
        </div>
        <div class="page-actions-toolbar">
            <div class="page-actions-main">
                <a class="btn btn-primary" href="{{ route('comercial.proveedores.create') }}">+ Nuevo proveedor</a>
            </div>
            <details class="page-actions-more">
                <summary class="btn">Mas acciones</summary>
                <div class="page-actions-panel">
                    <button type="button" class="btn" id="btn-open-import">Importar Excel</button>
                    <button type="button" class="btn" id="btn-open-export-xlsx">Exportar Excel</button>
                    <button type="button" class="btn" id="btn-open-export-pdf">Exportar PDF</button>
                    <a href="{{ route('comercial.proveedores.plantilla') }}" class="btn">Descargar plantilla</a>
                </div>
            </details>
        </div>
    </div>

    <form method="GET" class="searchbar" style="margin-bottom:12px;">
        <input name="q" value="{{ $q }}" placeholder="Buscar por nombre, NIT, ciudad o gerente">
        <select name="estado">
            <option value="">Todos los estados</option>
            <option value="activo" @selected(($estado ?? '') === 'activo')>Activo</option>
            <option value="inactivo" @selected(($estado ?? '') === 'inactivo')>Inactivo</option>
        </select>
        <button class="btn" type="submit">Buscar</button>
        <a class="btn" href="{{ route('comercial.proveedores.index') }}">Limpiar</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>NIT</th>
                    <th>Ciudad</th>
                    <th>Gerente</th>
                    <th>Telefono</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($proveedores as $proveedor)
                    <tr>
                        <td>{{ $proveedor->id }}</td>
                        <td>{{ $proveedor->nombre }}</td>
                        <td>{{ $proveedor->nit ?: '-' }}</td>
                        <td>{{ $proveedor->ciudad ?: '-' }}</td>
                        <td>{{ $proveedor->gerente_general ?: '-' }}</td>
                        <td>{{ $proveedor->telefono ?: '-' }}</td>
                        <td>{{ ucfirst($proveedor->estado) }}</td>
                        <td>
                            <div class="actions">
                                <a class="btn" href="{{ route('comercial.proveedores.show', $proveedor) }}">Ver</a>
                                <a class="btn" href="{{ route('comercial.proveedores.edit', $proveedor) }}">Editar</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">Sin proveedores.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px;">{{ $proveedores->links() }}</div>
</div>

@if(session('import_success'))
<dialog id="modal-import-success" class="mini-modal">
    <div class="mini-modal-box" style="min-width:540px;">
        <div class="mini-modal-head">
            <div>
                <h3>Importacion correcta</h3>
                <div class="help">Los proveedores se importaron correctamente.</div>
            </div>
        </div>
        <div>{{ session('import_success') }}</div>
        <div class="actions" style="justify-content:flex-end;">
            <button type="button" class="btn btn-primary" id="btn-close-import-success">Aceptar</button>
        </div>
    </div>
</dialog>
@endif

@if(session('import_warning'))
<dialog id="modal-import-warning" class="mini-modal">
    <div class="mini-modal-box" style="min-width:540px;">
        <div class="mini-modal-head">
            <div>
                <h3>Advertencia de importacion</h3>
                <div class="help">La importacion se proceso con observaciones.</div>
            </div>
        </div>
        <div>{{ session('import_warning') }}</div>
        <div class="actions" style="justify-content:flex-end;">
            <button type="button" class="btn" id="btn-close-import-warning">Cerrar</button>
        </div>
    </div>
</dialog>
@endif

<dialog id="modal-import-proveedores" class="mini-modal">
    <div class="mini-modal-box" style="min-width:540px;">
        <div class="mini-modal-head">
            <div>
                <h3>Importar proveedores</h3>
                <div class="help">Puedes importar XLSX o CSV UTF-8.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('comercial.proveedores.importar') }}" enctype="multipart/form-data" class="stack-14">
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
        <form method="GET" action="{{ route('comercial.proveedores.exportar.xlsx') }}" class="stack-14">
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="estado" value="{{ $estado ?? '' }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="id"><span>ID</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nombre" checked><span>Nombre</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="razon_social"><span>Razon social</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nit" checked><span>NIT</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="gerente_general" checked><span>Gerente</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="contacto"><span>Contacto</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="telefono" checked><span>Telefono</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="telefono_secundario"><span>Telefono 2</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="email"><span>Email</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="sitio_web"><span>Sitio web</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="direccion"><span>Direccion</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ciudad" checked><span>Ciudad</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="pais"><span>Pais</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="estado" checked><span>Estado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="observaciones"><span>Observaciones</span></label>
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
        <form method="POST" action="{{ route('comercial.proveedores.exportar.pdf') }}" target="_blank" class="stack-14">
            @csrf
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="estado" value="{{ $estado ?? '' }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="id"><span>ID</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nombre" checked><span>Nombre</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="razon_social"><span>Razon social</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nit" checked><span>NIT</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="gerente_general" checked><span>Gerente</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="contacto"><span>Contacto</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="telefono" checked><span>Telefono</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="telefono_secundario"><span>Telefono 2</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="email"><span>Email</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="sitio_web"><span>Sitio web</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="direccion"><span>Direccion</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ciudad" checked><span>Ciudad</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="pais"><span>Pais</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="estado" checked><span>Estado</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="observaciones"><span>Observaciones</span></label>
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
    if (modalImportSuccess?.showModal) modalImportSuccess.showModal();
    closeImportSuccess?.addEventListener('click', () => modalImportSuccess?.close?.());

    const modalImportWarning = document.getElementById('modal-import-warning');
    const closeImportWarning = document.getElementById('btn-close-import-warning');
    if (modalImportWarning?.showModal) modalImportWarning.showModal();
    closeImportWarning?.addEventListener('click', () => modalImportWarning?.close?.());

    const modalImport = document.getElementById('modal-import-proveedores');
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
})();
</script>
@endsection
