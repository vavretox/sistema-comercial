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
.route-collect-guide {
    padding:12px 14px;
    border:1px solid var(--line);
    border-radius:16px;
    background:rgba(255,255,255,.03);
    display:grid;
    gap:4px;
    margin-bottom:12px;
}
.route-collect-summary {
    display:grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap:12px;
    margin-bottom:12px;
}
.route-client-shell {
    display:grid;
    gap:14px;
}
.route-client-header {
    display:flex;
    justify-content:space-between;
    align-items:flex-start;
    gap:12px;
    flex-wrap:wrap;
}
.route-client-title {
    display:grid;
    gap:6px;
}
.route-client-context {
    color:var(--muted);
    font-size:.92rem;
}
.route-client-badges {
    display:flex;
    gap:8px;
    flex-wrap:wrap;
}
.route-client-finance-grid {
    display:grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap:12px;
}
.route-client-finance-card {
    border:1px solid var(--line);
    border-radius:16px;
    padding:12px;
    background:rgba(255,255,255,.02);
    display:grid;
    gap:4px;
}
.route-client-finance-card span {
    color:var(--muted);
    font-size:.82rem;
}
.route-manual-debt-note {
    padding:10px 12px;
    border-radius:12px;
    background:rgba(245,158,11,.12);
    border:1px solid rgba(245,158,11,.25);
}
.route-sales-section {
    display:grid;
    gap:10px;
}
.route-sales-section-head {
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}
.route-sales-stack {
    display:grid;
    gap:10px;
}
.route-sales-toggle {
    border:1px solid var(--line);
    border-radius:16px;
    background:rgba(255,255,255,.02);
    overflow:hidden;
}
.route-sales-toggle summary {
    list-style:none;
    cursor:pointer;
    padding:12px 14px;
    font-weight:700;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:10px;
}
.route-sales-toggle summary::-webkit-details-marker {
    display:none;
}
.route-sales-toggle-body {
    padding:0 14px 14px;
    border-top:1px solid var(--line-soft);
    display:grid;
    gap:12px;
}
.route-manual-form {
    border:1px solid var(--line);
    border-radius:16px;
    padding:12px;
    background:rgba(255,255,255,.02);
    display:grid;
    gap:12px;
}
@media (max-width: 900px) {
    .route-collect-summary,
    .route-client-finance-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
@media (max-width: 640px) {
    .route-collect-summary,
    .route-client-finance-grid {
        grid-template-columns: 1fr;
    }
}
</style>
<div class="route-mobile-page">
    <div class="card route-mobile-card">
        <div class="route-mobile-hero">
            <div>
                <div class="route-mobile-kicker">Modo vendedor</div>
                <h1 style="margin:0;">Cobranzas en Ruta</h1>
                <div class="route-mobile-subtitle">Busca al cliente y cobra las ventas pendientes registradas desde ruta movil.</div>
            </div>
        </div>

        <div class="route-block-header">
            <div>
                <h2 style="margin:0;">Buscar cliente</h2>
                <div class="page-subtitle">Se muestran clientes y ventas confirmadas con saldo pendiente.</div>
            </div>
            <div class="page-actions-toolbar">
                <div class="page-actions-main"></div>
                <details class="page-actions-more">
                    <summary class="btn route-soft-btn">Mas acciones</summary>
                    <div class="page-actions-panel">
                        <a class="btn route-soft-btn" href="{{ route('ventas.ruta-cobranzas.exportar.xlsx', array_filter(['q' => $q])) }}">Exportar Excel</a>
                        <a class="btn route-soft-btn" target="_blank" href="{{ route('ventas.ruta-cobranzas.exportar.pdf', array_filter(['q' => $q])) }}">Exportar PDF</a>
                    </div>
                </details>
            </div>
        </div>

        <form method="GET" class="searchbar route-client-search" style="margin-bottom:12px;" id="route-client-search-form" autocomplete="off">
            <div class="route-search-box">
                <input name="q" id="route-client-search-input" value="{{ $q }}" placeholder="Escribe el nombre del cliente">
                <div class="route-search-suggestions" id="route-client-suggestions"></div>
            </div>
            <input type="hidden" name="cobranza_fecha_desde" value="{{ $cobranzaFechaDesde ?? '' }}">
            <input type="hidden" name="cobranza_fecha_hasta" value="{{ $cobranzaFechaHasta ?? '' }}">
            @if(!empty($buscarCobranzasRealizadas))
                <input type="hidden" name="cobranza_buscar" value="1">
            @endif
            <button class="btn route-soft-btn" type="submit">Buscar</button>
            <a class="btn route-soft-btn" href="{{ route('ventas.ruta-cobranzas.index') }}">Limpiar</a>
        </form>

        @php
            $saldoResumen = (float) ($resumenCobranzasRuta['saldo'] ?? 0);
            $cobradoResumen = (float) ($resumenCobranzasRuta['cobrado'] ?? 0);
            $saldoCardClass = $saldoResumen > 0 ? ($saldoResumen >= 1000 ? 'summary-alert' : 'summary-warn') : 'summary-ok';
            $cobradoCardClass = $cobradoResumen > 0 ? 'summary-ok' : '';
        @endphp
        @if($q !== '')
            <div class="route-collect-guide">
                <strong>Como leer esta pantalla</strong>
                <div class="help">El saldo por ventas viene de creditos confirmados. La deuda manual se muestra aparte para que tengas la foto completa del cliente, pero este formulario reparte cobros solo sobre las ventas seleccionadas.</div>
            </div>
            <div class="route-collect-summary">
                <div class="route-summary-card"><span>Ventas</span><strong>{{ number_format((int) ($resumenCobranzasRuta['ventas'] ?? 0)) }}</strong></div>
                <div class="route-summary-card"><span>Clientes</span><strong>{{ number_format((int) ($resumenCobranzasRuta['clientes'] ?? 0)) }}</strong></div>
                <div class="route-summary-card"><span>Total credito</span><strong>Bs {{ number_format((float) ($resumenCobranzasRuta['total'] ?? 0), 2) }}</strong></div>
                <div class="route-summary-card {{ $cobradoCardClass }}"><span>Cobrado</span><strong>Bs {{ number_format((float) ($resumenCobranzasRuta['cobrado'] ?? 0), 2) }}</strong></div>
                <div class="route-summary-card {{ $saldoCardClass }}"><span>Saldo</span><strong>Bs {{ number_format((float) ($resumenCobranzasRuta['saldo'] ?? 0), 2) }}</strong></div>
                <div class="route-summary-card"><span>Deuda manual</span><strong>Bs {{ number_format((float) ($resumenCobranzasRuta['deuda_manual'] ?? 0), 2) }}</strong></div>
                <div class="route-summary-card summary-alert"><span>Pendiente total</span><strong>Bs {{ number_format((float) ($resumenCobranzasRuta['pendiente_total'] ?? 0), 2) }}</strong></div>
            </div>
        @endif

        <div class="stack-12">
            @forelse($clientesCobranza as $clienteCobranza)
                @php
                    $cliente = $clienteCobranza['cliente'] ?? null;
                    $ventasCliente = $clienteCobranza['ventas'] ?? collect();
                    $totalCliente = (float) ($clienteCobranza['total_credito'] ?? 0);
                    $cobradoCliente = (float) ($clienteCobranza['total_cobrado'] ?? 0);
                    $saldoCliente = (float) ($clienteCobranza['saldo_ventas'] ?? 0);
                    $deudaManualCliente = (float) ($clienteCobranza['deuda_manual'] ?? 0);
                    $pendienteTotalCliente = (float) ($clienteCobranza['pendiente_total'] ?? 0);
                @endphp
                <article class="card route-sale-item" style="padding:12px;">
                    <div class="route-client-shell">
                    <div class="route-client-header">
                        <div class="route-client-title">
                            <strong>{{ $cliente?->nombre ?? '-' }}</strong>
                            <div class="route-client-context">
                                Codigo ruta: {{ $cliente?->ruta_codigo ?: '-' }}
                                @if($cliente?->company_name)
                                    | Empresa: {{ $cliente->company_name }}
                                @endif
                                @if($cliente?->telefono)
                                    | Tel: {{ $cliente->telefono }}
                                @endif
                            </div>
                        </div>
                        <div class="route-client-badges">
                            <span class="badge badge-warn">Saldo por ventas</span>
                            @if($deudaManualCliente > 0)
                                <span class="badge badge-danger">Deuda manual</span>
                            @endif
                        </div>
                    </div>

                    <div class="route-client-finance-grid">
                        <div class="route-client-finance-card"><span>Ventas credito</span><strong>{{ number_format((int) ($clienteCobranza['ventas_count'] ?? 0)) }}</strong></div>
                        <div class="route-client-finance-card"><span>Total credito</span><strong>Bs {{ number_format($totalCliente, 2) }}</strong></div>
                        <div class="route-client-finance-card"><span>Saldo ventas</span><strong>Bs {{ number_format($saldoCliente, 2) }}</strong></div>
                        <div class="route-client-finance-card"><span>Pendiente total</span><strong>Bs {{ number_format($pendienteTotalCliente, 2) }}</strong></div>
                    </div>

                    @if($deudaManualCliente > 0)
                        <div class="route-manual-debt-note">
                            <strong>Deuda manual registrada:</strong> Bs {{ number_format($deudaManualCliente, 2) }}. Esta referencia se muestra para contexto del cliente; la cobranza rapida de abajo se aplica solo sobre ventas.
                        </div>

                        <form method="POST" action="{{ route('ventas.ruta.cobranzas.store-manual', $cliente) }}" class="route-collect-form route-manual-form">
                            @csrf
                            <div class="route-sales-section-head">
                                <h3 style="margin:0;">Cobrar deuda manual</h3>
                                <div class="help">Usa este bloque cuando el cobro no corresponde a una venta puntual.</div>
                            </div>
                            <div class="grid grid-2">
                                <label class="field">
                                    <span>Fecha *</span>
                                    <input type="date" name="fecha" value="{{ now()->toDateString() }}" required>
                                </label>
                                <label class="field">
                                    <span>Monto manual *</span>
                                    <input type="number" name="monto_manual" min="0.01" step="0.01" value="{{ number_format($deudaManualCliente, 2, '.', '') }}" max="{{ number_format($deudaManualCliente, 2, '.', '') }}" required>
                                </label>
                            </div>
                            <div class="grid grid-2">
                                <label class="field">
                                    <span>Metodo</span>
                                    <select name="metodo_manual" data-role="metodo-cobro">
                                        <option value="">Seleccione</option>
                                        <option value="EFECTIVO">EFECTIVO</option>
                                        <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                                        <option value="QR">QR</option>
                                        <option value="DEPOSITO">DEPOSITO</option>
                                    </select>
                                </label>
                                <label class="field" data-role="cuenta-cobro-wrap" style="display:none;">
                                    <span>Cuenta destino *</span>
                                    <select name="cuenta_cobro_id_manual" data-role="cuenta-cobro-select">
                                        <option value="">Seleccione cuenta</option>
                                        @foreach($cuentasCobro as $cuentaCobro)
                                            <option value="{{ $cuentaCobro->id }}">{{ $cuentaCobro->nombre }}{{ $cuentaCobro->detalle ? ' | ' . $cuentaCobro->detalle : '' }}</option>
                                        @endforeach
                                    </select>
                                </label>
                            </div>
                            <label class="field">
                                <span>Observacion</span>
                                <input type="text" name="observacion_manual" placeholder="Ej. abono a deuda manual acumulada">
                            </label>
                            <div class="actions route-mobile-actions">
                                <button class="btn btn-primary route-main-action" type="submit">Cobrar deuda manual</button>
                            </div>
                        </form>
                    @endif

                    @if(($clienteCobranza['ventas_count'] ?? 0) > 0)
                    <div class="route-sales-section">
                        <div class="route-sales-section-head">
                            <h3 style="margin:0;">Cobro rapido por ventas</h3>
                            <div class="help">Selecciona ventas y montos a repartir.</div>
                        </div>

                    <details class="route-sales-toggle">
                        <summary>
                            <span>Ver ventas pendientes y repartir cobro</span>
                            <span class="help">{{ number_format((int) ($clienteCobranza['ventas_count'] ?? 0)) }} ventas</span>
                        </summary>
                        <div class="route-sales-toggle-body">
                    <form method="POST" action="{{ route('ventas.ruta.cobranzas.store-cliente', $cliente) }}" class="route-collect-form stack-12">
                        @csrf
                        <div class="field">
                            <span>Ventas a cobrar *</span>
                            <div class="table-wrap" style="margin-top:8px;">
                                <table>
                                    <thead>
                                        <tr>
                                            <th style="width:44px;"></th>
                                            <th>Venta</th>
                                            <th>Fecha</th>
                                            <th>Total</th>
                                            <th>Cobrado</th>
                                            <th>Saldo</th>
                                            <th>Monto a cobrar</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($ventasCliente as $venta)
                                            <tr>
                                                <td>
                                                    <input type="checkbox" name="venta_ids[]" value="{{ $venta->id }}" data-role="venta-select" data-saldo="{{ number_format((float) $venta->saldo, 2, '.', '') }}" checked>
                                                </td>
                                                <td>{{ $venta->numero }}</td>
                                                <td>{{ optional($venta->fecha)->format('d/m/Y') }}</td>
                                                <td>Bs {{ number_format((float) $venta->total, 2) }}</td>
                                                <td>Bs {{ number_format((float) $venta->monto_pagado, 2) }}</td>
                                                <td>Bs {{ number_format((float) $venta->saldo, 2) }}</td>
                                                <td>
                                                    <input type="number" name="montos[{{ $venta->id }}]" min="0" step="0.01" value="{{ number_format((float) $venta->saldo, 2, '.', '') }}" max="{{ number_format((float) $venta->saldo, 2, '.', '') }}" data-role="venta-monto" data-saldo="{{ number_format((float) $venta->saldo, 2, '.', '') }}" style="min-width:110px;">
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            <div class="help" data-role="cliente-saldo-seleccionado">Saldo seleccionado: Bs {{ number_format($saldoCliente, 2) }}</div>
                        </div>
                        <div class="grid grid-2">
                            <label class="field">
                                <span>Fecha *</span>
                                <input type="date" name="fecha" value="{{ now()->toDateString() }}" required>
                            </label>
                            <label class="field">
                                <span>Monto total a cobrar *</span>
                                <input type="number" name="monto" min="0.01" step="0.01" value="{{ number_format($saldoCliente, 2, '.', '') }}" data-role="cliente-monto-cobro" readonly required>
                            </label>
                        </div>
                        <div class="grid grid-2">
                            <label class="field">
                                <span>Metodo</span>
                                <select name="metodo" data-role="metodo-cobro">
                                    <option value="">Seleccione</option>
                                    <option value="EFECTIVO">EFECTIVO</option>
                                    <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                                    <option value="QR">QR</option>
                                    <option value="DEPOSITO">DEPOSITO</option>
                                </select>
                            </label>
                            <label class="field" data-role="cuenta-cobro-wrap" style="display:none;">
                                <span>Cuenta destino *</span>
                                <select name="cuenta_cobro_id" data-role="cuenta-cobro-select">
                                    <option value="">Seleccione cuenta</option>
                                    @foreach($cuentasCobro as $cuentaCobro)
                                        <option value="{{ $cuentaCobro->id }}">{{ $cuentaCobro->nombre }}{{ $cuentaCobro->detalle ? ' | ' . $cuentaCobro->detalle : '' }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <div class="grid grid-2">
                            <label class="field">
                                <span>Accion rapida</span>
                                <div class="actions">
                                    <button type="button" class="btn" data-role="cliente-fill-total">Llenar saldos</button>
                                    <button type="button" class="btn" data-role="cliente-fill-half">Mitad</button>
                                    <button type="button" class="btn" data-role="cliente-clear-montos">Limpiar</button>
                                </div>
                            </label>
                        </div>
                        <label class="field">
                            <span>Observacion</span>
                            <input type="text" name="observacion" placeholder="Ej. pago general del cliente">
                        </label>
                        <div class="actions route-mobile-actions">
                            <button class="btn btn-primary route-main-action" type="submit">Registrar cobranza</button>
                        </div>
                    </form>

                    <div class="route-sales-section-head">
                        <h3 style="margin:0;">Detalle de ventas pendientes</h3>
                        <div class="help">Vista rapida por venta antes de cobrar.</div>
                    </div>
                    <div class="route-sales-stack">
                        @foreach($ventasCliente as $venta)
                            <div class="route-cobranza-sale-card">
                                <div class="help route-sale-meta">
                                    Venta: {{ $venta->numero }}
                                    | Fecha: {{ optional($venta->fecha)->format('d/m/Y') }}
                                    | Almacen: {{ $venta->almacen?->nombre ?? '-' }}
                                </div>
                                <div class="route-sale-totals route-sale-totals-flat" style="margin-top:8px;">
                                    <div><span>Total</span><strong>Bs {{ number_format((float) $venta->total, 2) }}</strong></div>
                                    <div><span>Cobrado</span><strong>Bs {{ number_format((float) $venta->monto_pagado, 2) }}</strong></div>
                                    <div><span>Saldo</span><strong>Bs {{ number_format((float) $venta->saldo, 2) }}</strong></div>
                                </div>
                                <div class="actions route-mobile-actions" style="margin-top:10px;">
                                    <a class="btn route-soft-btn" href="{{ route('ventas.ruta.cobranzas.show', $venta) }}">Abrir detalle</a>
                                    <a class="btn route-soft-btn" href="{{ route('ventas.ruta.ventas.show', $venta) }}">Ver venta</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                        </div>
                    </details>
                    </div>
                    @endif
                    </div>
                </article>
            @empty
                @if($q !== '')
                    <div class="help">No se encontraron clientes parecidos con ese nombre.</div>
                @else
                    <div class="help">Escribe un nombre para buscar clientes de ruta.</div>
                @endif
            @endforelse
        </div>

        <div style="margin-top:12px;">{{ $ventas->links() }}</div>
    </div>

    <div class="card route-mobile-card">
        <div class="page-header" style="margin-bottom:12px;">
            <div>
                <h2 style="margin:0;">Cobranzas Realizadas</h2>
                <div class="page-subtitle">Consulta por dia o rango las cobranzas efectivas registradas en ruta.</div>
            </div>
            @if(!empty($buscarCobranzasRealizadas))
                <div class="actions">
                    <a class="btn route-soft-btn" href="{{ route('ventas.ruta-cobranzas.historial.exportar.xlsx', array_filter([
                        'cobranza_fecha_desde' => $cobranzaFechaDesde,
                        'cobranza_fecha_hasta' => $cobranzaFechaHasta,
                    ])) }}">Exportar Excel</a>
                    <a class="btn route-soft-btn" target="_blank" href="{{ route('ventas.ruta-cobranzas.historial.exportar.pdf', array_filter([
                        'cobranza_fecha_desde' => $cobranzaFechaDesde,
                        'cobranza_fecha_hasta' => $cobranzaFechaHasta,
                    ])) }}">Exportar PDF</a>
                </div>
            @endif
        </div>

        <form method="GET" class="searchbar route-client-search" style="margin-bottom:12px;">
            <input type="hidden" name="q" value="{{ $q }}">
            <label class="field" style="min-width:180px;">
                <span>Desde</span>
                <input type="date" name="cobranza_fecha_desde" value="{{ $cobranzaFechaDesde ?? '' }}">
            </label>
            <label class="field" style="min-width:180px;">
                <span>Hasta</span>
                <input type="date" name="cobranza_fecha_hasta" value="{{ $cobranzaFechaHasta ?? '' }}">
            </label>
            <button class="btn route-soft-btn" type="submit" name="cobranza_buscar" value="1">Buscar</button>
            <a class="btn route-soft-btn" href="{{ route('ventas.ruta-cobranzas.index', array_filter(['q' => $q])) }}">Limpiar</a>
        </form>

        @if(!empty($buscarCobranzasRealizadas))
            @if($reporteCobranzasRealizadas)
                <div class="route-summary-grid" style="margin-bottom:12px;">
                    <div class="route-summary-card"><span>Cobranzas</span><strong>{{ number_format((int) ($reporteCobranzasRealizadas['cobranzas'] ?? 0)) }}</strong></div>
                    <div class="route-summary-card"><span>Ventas</span><strong>{{ number_format((int) ($reporteCobranzasRealizadas['ventas'] ?? 0)) }}</strong></div>
                    <div class="route-summary-card"><span>Clientes</span><strong>{{ number_format((int) ($reporteCobranzasRealizadas['clientes'] ?? 0)) }}</strong></div>
                    <div class="route-summary-card summary-ok"><span>Monto cobrado</span><strong>Bs {{ number_format((float) ($reporteCobranzasRealizadas['monto'] ?? 0), 2) }}</strong></div>
                </div>
            @endif

            <div class="stack-12">
                @forelse($cobranzasRealizadas as $cobranza)
                    <article class="card route-sale-item" style="padding:12px;">
                        <div class="route-sale-head">
                            <div class="route-sale-title">
                                <strong>{{ $cobranza->cliente_nombre ?? '-' }}</strong>
                                <span class="badge badge-ok-soft">{{ strtoupper((string) ($cobranza->tipo_label ?? 'Cobranza')) }}</span>
                            </div>
                            <div class="help route-sale-meta">
                                Codigo ruta: {{ $cobranza->ruta_codigo ?: '-' }}
                                @if($cobranza->empresa)
                                    | Empresa: {{ $cobranza->empresa }}
                                @endif
                                @if($cobranza->telefono)
                                    | Tel: {{ $cobranza->telefono }}
                                @endif
                            </div>
                            <div class="help route-sale-meta">
                                Tipo: {{ $cobranza->tipo_label ?? '-' }}
                                @if(!empty($cobranza->venta_numero))
                                | Venta: {{ $cobranza->venta_numero }}
                                @endif
                                | Fecha cobranza: {{ optional($cobranza->fecha)->format('d/m/Y') }}
                                @if(!empty($cobranza->almacen_nombre))
                                | Almacen: {{ $cobranza->almacen_nombre }}
                                @endif
                                | Metodo: {{ $cobranza->metodo ?: '-' }}
                            </div>
                        </div>

                        <div class="route-sale-totals route-sale-totals-flat">
                            <div><span>Monto cobrado</span><strong>Bs {{ number_format((float) $cobranza->monto, 2) }}</strong></div>
                            <div><span>Referencia</span><strong>{{ $cobranza->tipo_label ?? '-' }}</strong></div>
                            <div><span>Observacion</span><strong>{{ $cobranza->observacion ?: '-' }}</strong></div>
                        </div>
                    </article>
                @empty
                    <div class="help">No se encontraron cobranzas efectivas en ese dia o rango de fechas.</div>
                @endforelse
            </div>
        @else
            <div class="help">Selecciona un dia o rango de fechas y pulsa Buscar para ver cobranzas efectivas.</div>
        @endif
    </div>
</div>

<style>
    .route-mobile-page {
        max-width: 760px;
        margin: 0 auto;
        display: grid;
        gap: 16px;
    }
    .route-mobile-card {
        padding: 16px;
        border-radius: 22px;
        overflow: visible;
    }
    .route-mobile-hero {
        display:flex;
        justify-content:space-between;
        align-items:flex-start;
        gap:12px;
        margin: -16px -16px 14px;
        padding: 18px 16px 16px;
        border-bottom: 1px solid rgba(255,255,255,.08);
        background:
            radial-gradient(circle at top right, rgba(34,197,94,.18), transparent 34%),
            radial-gradient(circle at top left, rgba(59,130,246,.18), transparent 34%),
            linear-gradient(135deg, rgba(15,23,42,.96), rgba(9,14,28,.96));
    }
    .route-mobile-kicker {
        margin-bottom: 8px;
        font-size: 11px;
        font-weight: 800;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: #93c5fd;
    }
    .route-mobile-hero h1 {
        font-size: clamp(30px, 6vw, 38px);
        line-height: 1.02;
        color: #f8fafc;
    }
    .route-mobile-subtitle {
        margin-top: 8px;
        max-width: 540px;
        color: #cbd5e1;
        font-size: 14px;
        line-height: 1.45;
    }
    .route-block-header {
        display:flex;
        justify-content:space-between;
        align-items:flex-end;
        gap:12px;
        margin-bottom:12px;
    }
    .route-block-header h2 {
        font-size: 28px;
        line-height: 1.05;
    }
    .route-client-search {
        padding:12px;
        border:1px solid var(--line);
        border-radius:18px;
        background:linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
    }
    .route-search-box { min-width: 260px; }
    .route-search-box {
        position: relative;
        min-width: 260px;
    }
    .route-search-box > input { width:100%; }
    .route-search-suggestions {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        right: 0;
        z-index: 15;
        display: none;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: linear-gradient(180deg, var(--card-1), var(--card-2));
        box-shadow: var(--shadow);
        overflow: hidden;
    }
    .route-search-suggestions button {
        width: 100%;
        border: 0;
        border-bottom: 1px solid var(--line-soft);
        background: transparent;
        color: var(--text);
        text-align: left;
        padding: 10px 12px;
        cursor: pointer;
        font: inherit;
    }
    .route-search-suggestions button:last-child {
        border-bottom: 0;
    }
    .route-search-suggestions button:hover {
        background: rgba(14, 165, 164, .10);
    }
    .route-soft-btn {
        background: rgba(255,255,255,.06);
        border-color: rgba(148,163,184,.22);
    }
    .route-summary-grid {
        display:grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap:8px;
    }
    .route-summary-card {
        border:1px solid var(--line);
        border-radius:14px;
        padding:10px;
        background: rgba(255,255,255,.03);
        display:grid;
        gap:4px;
    }
    .route-summary-card.summary-ok {
        border-color: rgba(34,197,94,.35);
        background: rgba(34,197,94,.08);
    }
    .route-summary-card.summary-warn {
        border-color: rgba(245,158,11,.4);
        background: rgba(245,158,11,.08);
    }
    .route-summary-card.summary-alert {
        border-color: rgba(239,68,68,.45);
        background: rgba(239,68,68,.10);
    }
    .route-summary-card span {
        font-size: 11px;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: .08em;
    }
    .route-summary-card strong {
        font-size: 16px;
    }
    .route-sale-item {
        border-radius: 18px;
        background:
            linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02)),
            linear-gradient(180deg, var(--card-1), var(--card-2));
        border-color: rgba(148,163,184,.18);
    }
    .route-collect-form {
        border-top: 1px solid var(--line-soft);
        padding-top: 12px;
    }
    .route-cobranza-sale-card {
        border: 1px solid var(--line-soft);
        border-radius: 14px;
        padding: 10px;
        background: rgba(255,255,255,.03);
    }
    .route-sale-title {
        display:flex;
        align-items:center;
        gap:10px;
        flex-wrap:wrap;
        margin-bottom: 6px;
    }
    .route-sale-title strong {
        font-size: 22px;
        line-height: 1.05;
    }
    .route-sale-head {
        display:grid;
        gap:6px;
    }
    .route-sale-meta { line-height: 1.45; }
    .route-sale-totals-flat {
        margin-top: 12px;
    }
    .route-sale-totals {
        display:grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap:8px;
        margin-top: 10px;
    }
    .route-sale-totals > div {
        border:1px solid var(--line);
        border-radius:14px;
        padding:10px;
        background: rgba(255,255,255,.03);
        display:grid;
        gap:4px;
    }
    .route-sale-totals span {
        font-size: 11px;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: .08em;
    }
    .route-sale-totals strong { font-size: 16px; }
    .route-mobile-actions {
        width: 100%;
        gap: 8px;
    }
    .route-mobile-actions .btn {
        flex: 1 1 160px;
        min-height: 44px;
        width: 100%;
        justify-content: center;
    }
    .route-main-action { box-shadow: 0 14px 30px rgba(14,165,164,.18); }
    @media (max-width: 768px) {
        .route-mobile-card {
            padding: 12px;
            border-radius: 18px;
        }
        .route-mobile-hero {
            margin: -12px -12px 14px;
            padding: 16px 12px 14px;
            border-radius: 18px 18px 0 0;
            display:grid;
        }
        .route-block-header,
        .route-client-search.searchbar {
            display:grid;
            gap:8px;
        }
        .route-search-box { min-width: 100%; }
        .route-summary-grid,
        .route-sale-totals,
        .route-mobile-actions { grid-template-columns: 1fr; display:grid; }
        .route-sale-row {
            display:grid;
            gap:10px;
        }
    }
</style>
<script>
(() => {
    const input = document.getElementById('route-client-search-input');
    const box = document.getElementById('route-client-suggestions');
    const form = document.getElementById('route-client-search-form');
    let timer = null;

    async function loadSuggestions(query) {
        if (!query) {
            box.style.display = 'none';
            box.innerHTML = '';
            return;
        }

        const url = `{{ route('ventas.ruta.sugerencias.clientes') }}?q=${encodeURIComponent(query)}`;
        const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await response.json();

        if (!Array.isArray(data) || data.length === 0) {
            box.style.display = 'none';
            box.innerHTML = '';
            return;
        }

        box.innerHTML = data.map((item) => `<button type="button" data-name="${item.nombre}">${item.nombre}</button>`).join('');
        box.style.display = 'block';

        box.querySelectorAll('button').forEach((btn) => {
            btn.addEventListener('click', () => {
                input.value = btn.dataset.name || '';
                box.style.display = 'none';
                form.submit();
            });
        });
    }

    input?.addEventListener('input', () => {
        clearTimeout(timer);
        const value = input.value.trim();
        timer = setTimeout(() => loadSuggestions(value), 180);
    });

    document.addEventListener('click', (e) => {
        if (!box.contains(e.target) && e.target !== input) {
            box.style.display = 'none';
        }
    });

    function obtenerFilasCobroCliente(formEl) {
        return Array.from(formEl?.querySelectorAll('[data-role="venta-select"]') || []).map((checkbox) => ({
            checkbox,
            montoInput: formEl.querySelector(`input[name="montos[${checkbox.value}]"]`),
        }));
    }

    function calcularTotalCobroCliente(formEl) {
        let total = 0;
        obtenerFilasCobroCliente(formEl).forEach(({ checkbox, montoInput }) => {
            if (!checkbox.checked || !montoInput) return;
            total += Number(montoInput.value || 0);
        });
        return total;
    }

    function syncCobroCliente(formEl) {
        const total = calcularTotalCobroCliente(formEl);
        const help = formEl.querySelector('[data-role="cliente-saldo-seleccionado"]');
        const totalInput = formEl.querySelector('[data-role="cliente-monto-cobro"]');

        if (help) {
            help.textContent = `Saldo seleccionado: Bs ${total.toFixed(2)}`;
        }

        if (totalInput) {
            totalInput.value = total > 0 ? total.toFixed(2) : '';
        }
    }

    document.querySelectorAll('.route-collect-form').forEach((formEl) => {
        const metodo = formEl.querySelector('[data-role="metodo-cobro"]');
        const cuentaWrap = formEl.querySelector('[data-role="cuenta-cobro-wrap"]');
        const cuentaSelect = formEl.querySelector('[data-role="cuenta-cobro-select"]');
        if (metodo && cuentaWrap && cuentaSelect) {
            const syncCuenta = () => {
                const metodoValue = (metodo.value || '').toUpperCase();
                const requiereCuenta = ['QR', 'TRANSFERENCIA', 'DEPOSITO'].includes(metodoValue);
                cuentaWrap.style.display = requiereCuenta ? '' : 'none';
                cuentaSelect.required = requiereCuenta;
                if (!requiereCuenta) {
                    cuentaSelect.value = '';
                }
            };

            metodo.addEventListener('change', syncCuenta);
            syncCuenta();
        }

        if (!formEl.querySelector('[data-role="venta-select"]')) return;

        obtenerFilasCobroCliente(formEl).forEach(({ checkbox, montoInput }) => {
            const syncFila = () => {
                if (!montoInput) return;
                montoInput.disabled = !checkbox.checked;
                if (!checkbox.checked) {
                    montoInput.value = '0.00';
                } else if (Number(montoInput.value || 0) <= 0) {
                    montoInput.value = Number(montoInput.dataset.saldo || 0).toFixed(2);
                }
                syncCobroCliente(formEl);
            };

            checkbox.addEventListener('change', syncFila);

            montoInput?.addEventListener('input', () => {
                const max = Number(montoInput.dataset.saldo || 0);
                const value = Number(montoInput.value || 0);
                if (value < 0) {
                    montoInput.value = '0.00';
                } else if (value > max) {
                    montoInput.value = max.toFixed(2);
                }
                if (Number(montoInput.value || 0) > 0 && !checkbox.checked) {
                    checkbox.checked = true;
                }
                syncCobroCliente(formEl);
            });

            syncFila();
        });

        formEl.querySelector('[data-role="cliente-fill-total"]')?.addEventListener('click', () => {
            obtenerFilasCobroCliente(formEl).forEach(({ checkbox, montoInput }) => {
                if (!montoInput) return;
                checkbox.checked = true;
                montoInput.disabled = false;
                montoInput.value = Number(montoInput.dataset.saldo || 0).toFixed(2);
            });
            syncCobroCliente(formEl);
        });

        formEl.querySelector('[data-role="cliente-fill-half"]')?.addEventListener('click', () => {
            obtenerFilasCobroCliente(formEl).forEach(({ checkbox, montoInput }) => {
                if (!montoInput) return;
                checkbox.checked = true;
                montoInput.disabled = false;
                montoInput.value = (Number(montoInput.dataset.saldo || 0) / 2).toFixed(2);
            });
            syncCobroCliente(formEl);
        });

        formEl.querySelector('[data-role="cliente-clear-montos"]')?.addEventListener('click', () => {
            obtenerFilasCobroCliente(formEl).forEach(({ checkbox, montoInput }) => {
                checkbox.checked = false;
                if (!montoInput) return;
                montoInput.disabled = true;
                montoInput.value = '0.00';
            });
            syncCobroCliente(formEl);
        });

        syncCobroCliente(formEl);
    });
})();
</script>
@endsection

