@extends('layouts.app')

@section('content')
<div class="stack-14">
    @php
        $vendedorSeleccionado = $vendedores->firstWhere('id', $vendedorId);
    @endphp
    <div class="card">
        <div class="page-header">
            <div>
                <h1 style="margin:0;">Distribucion</h1>
                <div class="page-subtitle">Hoja operativa para distribuidor y almacenero: todas las ventas confirmadas del filtro actual, contado y credito, en una impresion consolidada.</div>
            </div>
            <div class="actions">
                @if($vendedorId > 0)
                    <a class="btn" id="btn-print-vendedor" target="_blank" href="{{ route('comercial.distribucion.imprimir-vendedor', array_filter(['fecha' => $fecha, 'vendedor_id' => $vendedorId, 'ruta_id' => $rutaId ?: null, 'q' => $q ?: null])) }}">Imprimir ventas del vendedor</a>
                @endif
                <a class="btn btn-primary" id="btn-print-consolidado" target="_blank" href="{{ route('comercial.distribucion.imprimir-consolidado', array_filter(['fecha' => $fecha, 'vendedor_id' => $vendedorId ?: null, 'ruta_id' => $rutaId ?: null, 'q' => $q ?: null])) }}">
                    {{ $vendedorId > 0 ? 'Imprimir ventas de ' . ($vendedorSeleccionado?->display_name ?? $vendedorSeleccionado?->name ?? 'vendedor') : 'Imprimir todas las ventas' }}
                </a>
                <a class="btn" id="btn-print-general" target="_blank" href="{{ route('comercial.distribucion.imprimir-general', array_filter(['fecha' => $fecha, 'vendedor_id' => $vendedorId ?: null, 'ruta_id' => $rutaId ?: null, 'q' => $q ?: null])) }}">
                    {{ $vendedorId > 0 ? 'Imprimir resumen del vendedor filtrado' : 'Imprimir todos los vendedores' }}
                </a>
                <a class="btn" href="{{ route('comercial.distribucion.configuracion') }}">Configurar</a>
            </div>
        </div>

        <form method="GET" class="searchbar" id="distribucion-filter-form">
            <div class="field">
                <label>Fecha</label>
                <input type="date" name="fecha" value="{{ $fecha }}">
            </div>
            <div class="field">
                <label>Vendedor</label>
                <select name="vendedor_id">
                    <option value="">Todos</option>
                    @foreach($vendedores as $vendedor)
                        <option value="{{ $vendedor->id }}" @selected($vendedorId === (int) $vendedor->id)>{{ $vendedor->display_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Ruta</label>
                <select name="ruta_id">
                    <option value="">Todas</option>
                    @foreach($rutas as $ruta)
                        <option value="{{ $ruta->id }}" @selected($rutaId === (int) $ruta->id)>{{ $ruta->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field" style="min-width:280px;">
                <label>Buscar</label>
                <input type="text" name="q" value="{{ $q }}" placeholder="Numero, cliente o direccion">
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit">Aplicar</button>
                <a class="btn" href="{{ route('comercial.distribucion.index') }}">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="grid grid-4">
        <div class="card summary-card"><span class="help">Ventas a despachar</span><strong>{{ number_format((int) $resumen['ventas']) }}</strong></div>
        <div class="card summary-card"><span class="help">Clientes</span><strong>{{ number_format((int) $resumen['clientes']) }}</strong></div>
        <div class="card summary-card"><span class="help">Unidades</span><strong>{{ number_format((float) $resumen['unidades'], 2) }}</strong></div>
        <div class="card summary-card"><span class="help">Monto</span><strong>Bs {{ number_format((float) $resumen['monto'], 2) }}</strong></div>
    </div>

    @if($confirmacionesHabilitadas)
        <div class="card">
            <div class="page-header">
                <div>
                    <h2 style="margin:0;">Confirmacion de distribucion</h2>
                    <div class="page-subtitle">Cierra el corte por fecha, vendedor y ruta para dejar evidencia y reporte de despacho confirmado.</div>
                </div>
                @if($confirmacionActual)
                    <span class="badge badge-ok-soft">Confirmado {{ optional($confirmacionActual->confirmado_at)->format('d/m/Y H:i') }}</span>
                @else
                    <span class="badge badge-warn">Pendiente de confirmar</span>
                @endif
            </div>

            <div class="grid grid-4" style="margin-bottom:12px;">
                <div class="summary-card-mini">
                    <span>Fecha</span>
                    <strong>{{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}</strong>
                </div>
                <div class="summary-card-mini">
                    <span>Vendedor</span>
                    <strong>{{ $vendedorSeleccionado?->display_name ?? $vendedorSeleccionado?->name ?? 'Todos' }}</strong>
                </div>
                <div class="summary-card-mini">
                    <span>Ruta</span>
                    <strong>{{ $rutas->firstWhere('id', $rutaId)?->nombre ?? 'Todas' }}</strong>
                </div>
                <div class="summary-card-mini">
                    <span>Estado</span>
                    <strong>{{ $confirmacionActual ? 'Confirmado' : 'Pendiente' }}</strong>
                </div>
            </div>

            @if($confirmacionActual)
                <div class="help" style="margin-bottom:12px;">
                    Confirmado por: {{ $confirmacionActual->confirmadoPor?->display_name ?? $confirmacionActual->confirmadoPor?->name ?? '-' }}
                    | Ventas: {{ number_format((int) $confirmacionActual->total_ventas) }}
                    | Clientes: {{ number_format((int) $confirmacionActual->total_clientes) }}
                    | Unidades: {{ number_format((float) $confirmacionActual->total_unidades, 2) }}
                    | Monto: Bs {{ number_format((float) $confirmacionActual->total_monto, 2) }}
                    @if($confirmacionActual->observacion)
                        | Obs: {{ $confirmacionActual->observacion }}
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('comercial.distribucion.confirmar') }}" class="searchbar">
                @csrf
                <input type="hidden" name="fecha" value="{{ $fecha }}">
                <input type="hidden" name="vendedor_id" value="{{ $vendedorId ?: '' }}">
                <input type="hidden" name="ruta_id" value="{{ $rutaId ?: '' }}">
                <div class="field" style="min-width:320px;">
                    <label>Observacion de cierre</label>
                    <input type="text" name="observacion" value="{{ $confirmacionActual->observacion ?? '' }}" placeholder="Ej. despacho preparado y entregado a distribucion">
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" type="submit">{{ $confirmacionActual ? 'Actualizar confirmacion' : 'Confirmar distribucion' }}</button>
                </div>
            </form>
        </div>
    @endif

    <div class="card">
        <div class="page-header">
            <div>
                <h2 style="margin:0;">Resumen para almacen</h2>
                <div class="page-subtitle">Cantidad total por producto para preparar la salida del dia.</div>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Codigo</th>
                        <th>Cantidad total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($resumenProductos as $item)
                        <tr>
                            <td>{{ $item->producto }}</td>
                            <td>{{ $item->codigo ?: '-' }}</td>
                            <td>{{ number_format((float) $item->cantidad, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3">No hay productos para esta fecha y filtro.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($confirmacionesHabilitadas)
        <div class="card">
            <div class="page-header">
                <div>
                    <h2 style="margin:0;">Reporte de confirmaciones</h2>
                    <div class="page-subtitle">Historial reciente de cortes de distribucion ya confirmados.</div>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Vendedor</th>
                            <th>Ruta</th>
                            <th>Ventas</th>
                            <th>Clientes</th>
                            <th>Unidades</th>
                            <th>Monto</th>
                            <th>Confirmado por</th>
                            <th>Hora</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($confirmacionesRecientes as $confirmacion)
                            <tr>
                                <td>{{ optional($confirmacion->fecha)->format('d/m/Y') }}</td>
                                <td>{{ $confirmacion->vendedor?->display_name ?? $confirmacion->vendedor?->name ?? 'Todos' }}</td>
                                <td>{{ $confirmacion->ruta?->nombre ?? 'Todas' }}</td>
                                <td>{{ number_format((int) $confirmacion->total_ventas) }}</td>
                                <td>{{ number_format((int) $confirmacion->total_clientes) }}</td>
                                <td>{{ number_format((float) $confirmacion->total_unidades, 2) }}</td>
                                <td>Bs {{ number_format((float) $confirmacion->total_monto, 2) }}</td>
                                <td>{{ $confirmacion->confirmadoPor?->display_name ?? $confirmacion->confirmadoPor?->name ?? '-' }}</td>
                                <td>{{ optional($confirmacion->confirmado_at)->format('d/m/Y H:i') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">Todavia no hay confirmaciones de distribucion registradas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="stack-14">
        @forelse($ventas as $venta)
            <div class="card despacho-card">
                <div class="row-between">
                    <div>
                        <div class="despacho-head">
                            <strong>{{ $venta->numero }}</strong>
                            <span class="badge badge-ok-soft">{{ optional($venta->fecha)->format('d/m/Y') }}</span>
                            <span class="badge badge-off">{{ strtoupper((string) $venta->tipo) }}</span>
                        </div>
                        <div class="help">
                            Cliente: {{ $venta->cliente?->nombre ?? '-' }}
                            @if($venta->cliente?->company_name)
                                | Empresa: {{ $venta->cliente->company_name }}
                            @endif
                        </div>
                        <div class="help">
                            Vendedor: {{ $venta->vendedor?->display_name ?? $venta->vendedor?->name ?? '-' }}
                            | Ruta: {{ $venta->cliente?->rutaVenta?->nombre ?? '-' }}
                            | Almacen: {{ $venta->almacen?->nombre ?? '-' }}
                        </div>
                        <div class="help">
                            Direccion: {{ $venta->cliente?->direccion ?: '-' }}
                            | Referencia: {{ $venta->cliente?->gps_referencia ?: '-' }}
                            | Telefono: {{ $venta->cliente?->telefono ?: '-' }}
                        </div>
                    </div>
                    <div class="actions">
                        <a class="btn" href="{{ route('ventas.ventas.show', $venta) }}">Ver venta</a>
                    </div>
                </div>

                <div class="table-wrap" style="margin-top:12px;">
                    <table>
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Codigo</th>
                                <th>Cantidad</th>
                                <th>Precio</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($venta->detalles as $detalle)
                                <tr>
                                    <td>{{ $detalle->producto?->nombre ?? 'Producto eliminado' }}</td>
                                    <td>{{ $detalle->producto?->codigo ?: '-' }}</td>
                                    <td>{{ number_format((float) $detalle->cantidad, 2) }}</td>
                                    <td>Bs {{ number_format((float) $detalle->precio_unitario, 2) }}</td>
                                    <td>Bs {{ number_format((float) $detalle->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="row-between" style="margin-top:12px;">
                    <div class="help">
                        Preparado por: ____________________ | Entregado por: ____________________ | Recibido por cliente: ____________________
                    </div>
                    <div>
                        <strong>Total venta: Bs {{ number_format((float) $venta->total, 2) }}</strong>
                    </div>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="help">No hay ventas confirmadas para distribucion con el filtro seleccionado.</div>
            </div>
        @endforelse
    </div>

    <div>{{ $ventas->links() }}</div>
</div>

<style>
    .summary-card strong { display:block; margin-top:6px; font-size:24px; }
    .summary-card-mini {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 12px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 4px;
    }
    .summary-card-mini span { color: var(--muted); font-size: 12px; }
    .summary-card-mini strong { font-size: 15px; }
    .despacho-card { padding:14px; }
    .despacho-head {
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
        margin-bottom:4px;
    }
</style>
<script>
(() => {
    const form = document.getElementById('distribucion-filter-form');
    if (!form) return;

    const fieldFecha = form.querySelector('[name="fecha"]');
    const fieldVendedor = form.querySelector('[name="vendedor_id"]');
    const fieldRuta = form.querySelector('[name="ruta_id"]');
    const fieldQ = form.querySelector('[name="q"]');

    const links = {
        consolidado: document.getElementById('btn-print-consolidado'),
        general: document.getElementById('btn-print-general'),
        vendedor: document.getElementById('btn-print-vendedor'),
    };

    const bases = {
        consolidado: @json(route('comercial.distribucion.imprimir-consolidado')),
        general: @json(route('comercial.distribucion.imprimir-general')),
        vendedor: @json(route('comercial.distribucion.imprimir-vendedor')),
    };

    function selectedVendedorText() {
        const option = fieldVendedor?.selectedOptions?.[0];
        const text = option?.textContent?.trim() || '';
        return fieldVendedor?.value ? text : '';
    }

    function buildUrl(base, requireVendedor) {
        const params = new URLSearchParams();
        const fecha = fieldFecha?.value?.trim() || '';
        const vendedor = fieldVendedor?.value?.trim() || '';
        const ruta = fieldRuta?.value?.trim() || '';
        const q = fieldQ?.value?.trim() || '';

        if (fecha) params.set('fecha', fecha);
        if (vendedor) params.set('vendedor_id', vendedor);
        if (ruta) params.set('ruta_id', ruta);
        if (q) params.set('q', q);

        if (requireVendedor && !vendedor) {
            return null;
        }

        const query = params.toString();
        return query ? `${base}?${query}` : base;
    }

    function syncPrintLinks() {
        const vendedorLabel = selectedVendedorText();

        if (links.consolidado) {
            links.consolidado.href = buildUrl(bases.consolidado, false);
            links.consolidado.textContent = vendedorLabel
                ? `Imprimir ventas de ${vendedorLabel}`
                : 'Imprimir todas las ventas';
        }
        if (links.general) {
            links.general.href = buildUrl(bases.general, false);
            links.general.textContent = vendedorLabel
                ? `Imprimir resumen de ${vendedorLabel}`
                : 'Imprimir todos los vendedores';
        }
        if (links.vendedor) {
            const url = buildUrl(bases.vendedor, true);
            if (url) {
                links.vendedor.href = url;
                links.vendedor.style.display = '';
                links.vendedor.textContent = vendedorLabel
                    ? `Imprimir ventas del vendedor: ${vendedorLabel}`
                    : 'Imprimir ventas del vendedor';
            } else {
                links.vendedor.style.display = 'none';
            }
        }
    }

    [fieldFecha, fieldVendedor, fieldRuta, fieldQ].forEach((field) => {
        field?.addEventListener('input', syncPrintLinks);
        field?.addEventListener('change', syncPrintLinks);
    });

    syncPrintLinks();
})();
</script>
@endsection
