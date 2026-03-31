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
            <h1 style="margin:0;">Clientes</h1>
            <div class="page-subtitle">Administra clientes minoristas y mayoristas con sus datos comerciales y ubicacion.</div>
        </div>
        <div class="page-actions-toolbar">
            <div class="page-actions-main">
                <a href="{{ route('comercial.clientes.mapa', request()->query()) }}" class="btn">Ver mapa</a>
                <a class="btn btn-primary" href="{{ route('comercial.clientes.create') }}">+ Nuevo cliente</a>
            </div>
            <details class="page-actions-more">
                <summary class="btn">Mas acciones</summary>
                <div class="page-actions-panel">
                    <button type="button" class="btn" id="btn-open-import">Importar Excel</button>
                    <button type="button" class="btn" id="btn-open-export-xlsx">Exportar Excel</button>
                    <button type="button" class="btn" id="btn-open-export-pdf">Exportar PDF</button>
                    <a href="{{ route('comercial.clientes.plantilla') }}" class="btn">Descargar plantilla</a>
                </div>
            </details>
        </div>
    </div>

    <form method="GET" class="searchbar" style="margin-bottom:12px;">
        <input name="q" value="{{ $q }}" placeholder="Buscar por nombre, CI, NIT o empresa">
        <select name="tipo_cliente">
            <option value="">Todos los tipos</option>
            <option value="MINORISTA" @selected($tipo === 'MINORISTA')>MINORISTA</option>
            <option value="MAYORISTA" @selected($tipo === 'MAYORISTA')>MAYORISTA</option>
        </select>
        <select name="estado">
            <option value="">Todos los estados</option>
            <option value="activo" @selected($estado === 'activo')>Activo</option>
            <option value="inactivo" @selected($estado === 'inactivo')>Inactivo</option>
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('comercial.clientes.index') }}">Limpiar</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
            <tr>
                <th>ID</th>
                <th>Cliente</th>
                <th>Tipo</th>
                <th>CI</th>
                <th>NIT</th>
                <th>Empresa</th>
                <th>Ruta</th>
                <th>Telefono</th>
                <th>Deuda</th>
                <th>Actualizar deuda</th>
                <th>Dias mora</th>
                <th>Riesgo</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
            </thead>
            <tbody>
            @forelse($clientes as $cliente)
                <tr>
                    <td>{{ $cliente->id }}</td>
                    <td>{{ $cliente->nombre }}</td>
                    <td>{{ $cliente->tipo_cliente ?? 'MINORISTA' }}</td>
                    <td>{{ $cliente->ci ?: '-' }}</td>
                    <td>{{ $cliente->nit ?: '-' }}</td>
                    <td>{{ $cliente->company_name ?: '-' }}</td>
                    <td>{{ $cliente->rutaVenta?->codigo ? ($cliente->rutaVenta->codigo . ' - ' . $cliente->rutaVenta->nombre) : '-' }}</td>
                    <td>{{ $cliente->telefono ?: '-' }}</td>
                    <td>Bs {{ number_format((float) ($cliente->deuda_total ?? 0), 2) }}</td>
                    <td>
                        <form method="POST" action="{{ route('comercial.clientes.deuda', $cliente) }}" class="debt-inline-form">
                            @csrf
                            @method('PATCH')
                            <input type="number" name="deuda_manual" min="0" step="0.01" value="{{ number_format((float) ($cliente->deuda_manual ?? 0), 2, '.', '') }}" class="debt-inline-input">
                            <button class="btn btn-primary" type="submit">Guardar</button>
                        </form>
                        <div class="help">Manual: Bs {{ number_format((float) ($cliente->deuda_manual ?? 0), 2) }}</div>
                    </td>
                    <td>{{ (int) ($cliente->dias_mora ?? 0) }}</td>
                    <td>
                        @php
                            $riesgo = (string) ($cliente->riesgo_cobranza ?? 'BAJO');
                            $badge = $riesgo === 'ALTO' ? 'badge-danger' : ($riesgo === 'MEDIO' ? 'badge-warn' : 'badge-ok-soft');
                        @endphp
                        <span class="badge {{ $badge }}">{{ $riesgo }}</span>
                    </td>
                    <td>
                        <span class="badge {{ $cliente->estado === 'activo' ? 'badge-ok' : 'badge-off' }}">
                            {{ ucfirst($cliente->estado) }}
                        </span>
                    </td>
                    <td>
                        <div class="actions">
                            <a class="btn" href="{{ route('comercial.clientes.show', $cliente) }}">Ver</a>
                            <a class="btn" href="{{ route('comercial.clientes.edit', $cliente) }}">Editar</a>
                            <form method="POST" action="{{ route('comercial.clientes.destroy', $cliente) }}" onsubmit="return confirm('¿Eliminar este cliente?');" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger" type="submit">Borrar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="14">No hay clientes registrados.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px;">{{ $clientes->links() }}</div>
</div>

@if(session('import_success'))
<dialog id="modal-import-success" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Importacion correcta</h3>
                <div class="help">Los clientes se importaron correctamente.</div>
            </div>
        </div>
        <div class="modal-message">{{ session('import_success') }}</div>
        <div class="actions" style="justify-content:flex-end;">
            <button type="button" class="btn btn-primary" id="btn-close-import-success">Aceptar</button>
        </div>
    </div>
</dialog>
@endif

@if(session('import_warning'))
<dialog id="modal-import-warning" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Error de importacion</h3>
                <div class="help">Se detectaron errores y no se importo ningun cliente.</div>
            </div>
        </div>
        <div class="modal-message compact">{{ session('import_warning') }}</div>
        <div class="actions" style="justify-content:flex-end;">
            <button type="button" class="btn" id="btn-close-import-warning">Cerrar</button>
        </div>
    </div>
</dialog>
@endif

<dialog id="modal-import-clientes" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Importar clientes</h3>
                <div class="help">Puedes importar XLSX o CSV UTF-8. Usa la columna <strong>nombre</strong> como dato principal del cliente. Si existe un error, no se importa ninguna fila.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('comercial.clientes.importar') }}" enctype="multipart/form-data" class="stack-14">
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
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Exportar Excel</h3>
                <div class="help">Selecciona los atributos de clientes que deseas exportar.</div>
            </div>
        </div>
        <form method="GET" action="{{ route('comercial.clientes.exportar.xlsx') }}" class="stack-14">
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="tipo_cliente" value="{{ $tipo }}">
            <input type="hidden" name="estado" value="{{ $estado }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="id"><span>ID</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nombre" checked><span>Nombre</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="tipo_cliente" checked><span>Tipo cliente</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ruta_venta_id"><span>Ruta venta id</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ci" checked><span>CI</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nit" checked><span>NIT</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nit_ci"><span>NIT/CI</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="company_name" checked><span>Empresa</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ruta_codigo" checked><span>Ruta codigo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="telefono" checked><span>Telefono</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="email"><span>Email</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="direccion"><span>Direccion</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="gps_lat"><span>GPS lat</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="gps_lng"><span>GPS lng</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="gps_referencia"><span>GPS referencia</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="limite_credito"><span>Limite credito</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="deuda_manual" checked><span>Deuda manual</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="deuda_total" checked><span>Deuda total</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="dias_mora"><span>Dias mora</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="riesgo_cobranza"><span>Riesgo cobranza</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="estado" checked><span>Estado</span></label>
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-export-xlsx">Cancelar</button>
                <button type="submit" class="btn btn-primary">Generar Excel</button>
            </div>
        </form>
    </div>
</dialog>

<dialog id="modal-export-pdf" class="mini-modal">
    <div class="mini-modal-box">
        <div class="mini-modal-head">
            <div>
                <h3>Exportar PDF</h3>
                <div class="help">Selecciona los atributos de clientes que deseas imprimir.</div>
            </div>
        </div>
        <form method="POST" action="{{ route('comercial.clientes.exportar.pdf') }}" target="_blank" class="stack-14">
            @csrf
            <input type="hidden" name="q" value="{{ $q }}">
            <input type="hidden" name="tipo_cliente" value="{{ $tipo }}">
            <input type="hidden" name="estado" value="{{ $estado }}">
            <div class="grid grid-3">
                <label class="check-card"><input type="checkbox" name="columns[]" value="id"><span>ID</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nombre" checked><span>Nombre</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="tipo_cliente" checked><span>Tipo cliente</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ruta_venta_id"><span>Ruta venta id</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ci" checked><span>CI</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nit" checked><span>NIT</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="nit_ci"><span>NIT/CI</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="company_name" checked><span>Empresa</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="ruta_codigo" checked><span>Ruta codigo</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="telefono" checked><span>Telefono</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="email"><span>Email</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="direccion"><span>Direccion</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="gps_lat"><span>GPS lat</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="gps_lng"><span>GPS lng</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="gps_referencia"><span>GPS referencia</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="limite_credito"><span>Limite credito</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="deuda_manual" checked><span>Deuda manual</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="deuda_total" checked><span>Deuda total</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="dias_mora"><span>Dias mora</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="riesgo_cobranza"><span>Riesgo cobranza</span></label>
                <label class="check-card"><input type="checkbox" name="columns[]" value="estado" checked><span>Estado</span></label>
            </div>
            <div class="actions" style="justify-content:flex-end;">
                <button type="button" class="btn" id="btn-close-export-pdf">Cancelar</button>
                <button type="submit" class="btn btn-primary">Generar PDF</button>
            </div>
        </form>
    </div>
</dialog>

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

    const modalImport = document.getElementById('modal-import-clientes');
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
<style>
    .debt-inline-form {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .debt-inline-input {
        width: 120px;
        height: 38px;
        border: 1px solid var(--line);
        border-radius: 10px;
        background: var(--input-bg);
        color: var(--text);
        padding: 8px 10px;
    }
    @media (max-width: 768px) {
        .debt-inline-form {
            display: grid;
            grid-template-columns: 1fr;
        }
        .debt-inline-input {
            width: 100%;
        }
        .table-wrap table {
            min-width: 980px;
        }
    }
</style>
@endsection
