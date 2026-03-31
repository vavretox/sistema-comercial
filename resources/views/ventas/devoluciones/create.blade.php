@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1>Nuevo cambio/devolucion</h1>
            <div class="page-subtitle">Registra devolucion del cliente y salida por cambio en un solo flujo</div>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('ventas.devoluciones.index') }}">Volver</a>
        </div>
    </div>

    @if($ventas->isEmpty())
        <div class="flash flash-warning">
            No hay ventas confirmadas disponibles para registrar cambios o devoluciones.
        </div>
    @else
        <form method="POST" action="{{ route('ventas.devoluciones.store') }}" class="grid" style="gap:12px;">
            @csrf

            <div class="grid grid-4">
                <div class="field">
                    <label>Venta</label>
                    <select name="venta_id" id="venta_id" required>
                        @foreach($ventas as $venta)
                            <option value="{{ $venta->id }}" @selected((int) old('venta_id', $ventaSeleccionadaId) === (int) $venta->id)>
                                {{ $venta->numero }} - {{ $venta->cliente?->nombre ?? '-' }} ({{ optional($venta->fecha)->format('Y-m-d') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label>Tipo</label>
                    <select name="tipo" id="tipo" required>
                        <option value="devolucion" @selected($oldTipo === 'devolucion')>Devolucion</option>
                        <option value="cambio" @selected($oldTipo === 'cambio')>Cambio</option>
                    </select>
                </div>
                <div class="field">
                    <label>Fecha</label>
                    <input type="date" name="fecha" value="{{ $oldFecha }}" required>
                </div>
                <div class="field">
                    <label>Almacen de venta</label>
                    <input id="almacen_info" value="-" readonly>
                </div>
            </div>

            <div class="field">
                <label>Motivo / observacion</label>
                <textarea name="motivo" placeholder="Detalle del motivo del cambio o devolucion">{{ $oldMotivo }}</textarea>
            </div>

            <div class="card">
                <strong>Productos vendidos (cantidad disponible para devolver)</strong>
                <div class="table-wrap" style="margin-top:10px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Vendida</th>
                                <th>Devuelta previa</th>
                                <th>Disponible</th>
                                <th>Cantidad a devolver</th>
                            </tr>
                        </thead>
                        <tbody id="devueltos-body"></tbody>
                    </table>
                </div>
                @error('devueltos')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div class="card" id="bloque-cambios">
                <div class="row-between">
                    <strong>Productos de cambio (salen del almacen)</strong>
                    <button class="btn" type="button" id="agregar-cambio">+ Agregar linea</button>
                </div>
                <div class="table-wrap" style="margin-top:10px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Cantidad</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="cambios-body"></tbody>
                    </table>
                </div>
                @error('cambios')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div class="actions">
                <button class="btn btn-primary" type="submit">Guardar</button>
                <a class="btn" href="{{ route('ventas.devoluciones.index') }}">Cancelar</a>
            </div>
        </form>
    @endif
</div>

@if($ventas->isNotEmpty())
<script>
(() => {
    const ventasData = @json($ventasData);
    const productosCambio = @json($productosCambio);
    const oldDevueltos = @json($oldDevueltos);
    const oldCambios = @json($oldCambios);

    const ventaSelect = document.getElementById('venta_id');
    const tipoSelect = document.getElementById('tipo');
    const almacenInfo = document.getElementById('almacen_info');
    const devueltosBody = document.getElementById('devueltos-body');
    const cambiosBody = document.getElementById('cambios-body');
    const bloqueCambios = document.getElementById('bloque-cambios');
    const agregarCambioBtn = document.getElementById('agregar-cambio');

    const mapVentas = new Map(ventasData.map(v => [Number(v.id), v]));

    function renderDevueltos() {
        const ventaId = Number(ventaSelect.value || 0);
        const venta = mapVentas.get(ventaId);
        devueltosBody.innerHTML = '';
        almacenInfo.value = venta ? (venta.almacen || '-') : '-';

        if (!venta || !Array.isArray(venta.lineas) || venta.lineas.length === 0) {
            devueltosBody.innerHTML = '<tr><td colspan="5">La venta no tiene lineas disponibles.</td></tr>';
            return;
        }

        venta.lineas.forEach((linea, idx) => {
            const productoId = Number(linea.producto_id || 0);
            const oldQty = Number(oldDevueltos[String(productoId)] || 0);
            const max = Number(linea.cantidad_disponible || 0);
            const value = Math.min(Math.max(oldQty, 0), max);

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td>
                    ${linea.nombre}
                    <input type="hidden" name="devueltos[${idx}][producto_id]" value="${productoId}">
                </td>
                <td>${Number(linea.cantidad_vendida || 0).toFixed(4)}</td>
                <td>${Number(linea.cantidad_devuelta || 0).toFixed(4)}</td>
                <td>${max.toFixed(4)}</td>
                <td>
                    <input
                        type="number"
                        name="devueltos[${idx}][cantidad]"
                        min="0"
                        max="${max.toFixed(4)}"
                        step="0.0001"
                        value="${value > 0 ? value.toFixed(4) : '0'}"
                    >
                </td>
            `;
            devueltosBody.appendChild(tr);
        });
    }

    function renderCambioRow(item = { producto_id: '', cantidad: '' }) {
        const idx = cambiosBody.querySelectorAll('tr').length;
        const tr = document.createElement('tr');

        const options = ['<option value="">Seleccione...</option>']
            .concat(productosCambio.map(p => {
                const id = Number(p.id);
                const selected = Number(item.producto_id || 0) === id ? 'selected' : '';
                return `<option value="${id}" ${selected}>${p.codigo || '-'} - ${p.nombre}</option>`;
            }))
            .join('');

        const qty = Number(item.cantidad || 0);
        tr.innerHTML = `
            <td>
                <select name="cambios[${idx}][producto_id]">${options}</select>
            </td>
            <td>
                <input type="number" name="cambios[${idx}][cantidad]" min="0" step="0.0001" value="${qty > 0 ? qty : ''}">
            </td>
            <td>
                <button class="btn btn-danger" type="button">Quitar</button>
            </td>
        `;

        tr.querySelector('button').addEventListener('click', () => {
            tr.remove();
            reindexCambios();
        });

        cambiosBody.appendChild(tr);
    }

    function reindexCambios() {
        [...cambiosBody.querySelectorAll('tr')].forEach((tr, idx) => {
            const select = tr.querySelector('select');
            const qty = tr.querySelector('input[type="number"]');
            if (select) {
                select.name = `cambios[${idx}][producto_id]`;
            }
            if (qty) {
                qty.name = `cambios[${idx}][cantidad]`;
            }
        });
    }

    function toggleCambios() {
        const isCambio = tipoSelect.value === 'cambio';
        bloqueCambios.style.display = isCambio ? '' : 'none';
    }

    agregarCambioBtn.addEventListener('click', () => renderCambioRow());
    ventaSelect.addEventListener('change', renderDevueltos);
    tipoSelect.addEventListener('change', toggleCambios);

    renderDevueltos();
    cambiosBody.innerHTML = '';
    const cambiosIniciales = Array.isArray(oldCambios) && oldCambios.length ? oldCambios : [{ producto_id: '', cantidad: '' }];
    cambiosIniciales.forEach(renderCambioRow);
    toggleCambios();
})();
</script>
@endif
@endsection


