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
.quick-filters {
    display:flex;
    flex-wrap:wrap;
    gap:8px;
    margin-bottom:12px;
}
</style>
<div class="route-mobile-page">
<div class="card route-mobile-card">
    <div class="route-mobile-hero">
        <div>
            <div class="route-mobile-kicker">Modo vendedor</div>
            <h1 style="margin:0;">Ventas en Ruta</h1>
            <div class="route-mobile-subtitle">Pantalla rapida para avanzar sin perder tiempo: revisa lo de hoy, entra al cliente y cierra tus ventas del dia o del rango que elijas.</div>
            @if(!$isAdmin)
                <div class="route-route-chip">
                    Ruta: {{ $rutaVendedor?->codigo ? ($rutaVendedor->codigo . ' - ' . $rutaVendedor->nombre) : 'SIN RUTA ASIGNADA' }}
                </div>
            @endif
        </div>
        @if(!empty($checkin))
            <form method="POST" action="{{ route('ventas.ruta.checkout') }}" class="js-ruta-geo-form">
                @csrf
                <input type="hidden" name="gps_lat" value="">
                <input type="hidden" name="gps_lng" value="">
                <button class="btn route-soft-btn" type="submit">Cerrar check-in</button>
            </form>
        @endif
    </div>

    @if(!empty($checkin))
        <div class="route-active-checkin">
            <div class="route-active-dot"></div>
            <div>
                <strong>{{ $checkin['cliente_nombre'] ?? '-' }}</strong>
                <div class="help">Check-in activo | {{ $checkin['fecha'] ?? '' }}</div>
            </div>
        </div>
    @endif

    <div class="route-quick-nav">
        <a class="btn route-soft-btn" href="#ruta-hoy">Hoy</a>
        <a class="btn route-soft-btn" href="#ruta-clientes">Clientes</a>
        <a class="btn route-soft-btn" href="#ruta-ventas">Ventas</a>
        <a class="btn btn-primary" href="{{ route('ventas.ruta-clientes.create') }}">+ Nuevo cliente</a>
    </div>

    <div class="grid grid-3" style="margin-bottom:14px;">
        <div class="card route-mobile-card" style="padding:12px;">
            <strong>1. Buscar cliente</strong>
            <div class="help" style="margin-top:6px;">Empieza en clientes cuando necesites vender, revisar deuda o ubicar rapido a quien vas a atender.</div>
        </div>
        <div class="card route-mobile-card" style="padding:12px;">
            <strong>2. Iniciar venta</strong>
            <div class="help" style="margin-top:6px;">Usa `Iniciar venta` como accion principal. `Abrir venta` queda como apoyo si quieres entrar directo al formulario.</div>
        </div>
        <div class="card route-mobile-card" style="padding:12px;">
            <strong>3. Cerrar el dia</strong>
            <div class="help" style="margin-top:6px;">Baja a `Cierre y ventas` para revisar vendido, cobrado y saldo del dia o del rango.</div>
        </div>
    </div>

    @if(isset($agendaOperativaRuta) && $agendaOperativaRuta->sum('total') > 0)
        <div class="card route-mobile-card" id="ruta-hoy">
            <div class="route-block-header">
                <div>
                    <h2 style="margin:0;">Lo de hoy</h2>
                    <div class="page-subtitle">Solo lo accionable para el vendedor: atrasadas, hoy y manana.</div>
                </div>
                <button type="button" class="btn route-soft-btn" id="toggle-route-agenda">Ocultar</button>
            </div>
            <div class="route-agenda-compact" id="route-agenda-compact">
                @foreach($agendaOperativaRuta as $bucket)
                    @if(($bucket['total'] ?? 0) > 0)
                        <div class="route-agenda-card">
                            <div class="row-between" style="gap:8px;">
                                <div>
                                    <span class="route-agenda-label">{{ $bucket['label'] }}</span>
                                    <strong class="route-agenda-total">{{ $bucket['total'] }}</strong>
                                </div>
                                <span class="badge {{ $bucket['badge'] }}">{{ strtoupper((string) $bucket['label']) }}</span>
                            </div>
                            <div class="route-week-stats">
                                <b>P {{ $bucket['pendiente'] }}</b>
                                <b>E {{ $bucket['en_progreso'] }}</b>
                                @if($bucket['realizada'] > 0)
                                    <b>R {{ $bucket['realizada'] }}</b>
                                @endif
                                @if($bucket['no_realizada'] > 0)
                                    <b>NR {{ $bucket['no_realizada'] }}</b>
                                @endif
                                @if($bucket['omitida'] > 0)
                                    <b>O {{ $bucket['omitida'] }}</b>
                                @endif
                            </div>
                            <div class="help" style="margin-top:6px;">
                                @foreach($bucket['items']->take(2) as $item)
                                    <div>{{ $item->cliente?->nombre ?? '-' }} @if($item->hora_estimada)| {{ $item->hora_estimada }} @endif</div>
                                @endforeach
                                @if($bucket['items']->count() > 2)
                                    <div>+ {{ $bucket['items']->count() - 2 }} mas</div>
                                @endif
                            </div>
                        </div>
                    @endif
                @endforeach
                @if($agendaOperativaRuta->every(fn ($bucket) => (int) ($bucket['total'] ?? 0) === 0))
                    <div class="help">Sin agenda operativa cercana.</div>
                @endif
            </div>
        </div>
    @endif

    @if(isset($visitasProgramadasHoy) && $visitasProgramadasHoy->isNotEmpty())
        <div class="card route-mobile-card">
            <div class="route-block-header">
                <div>
                    <h2 style="margin:0;">Siguiente accion</h2>
                    <div class="page-subtitle">Agenda definida desde administracion para la ruta del vendedor.</div>
                </div>
            </div>

            <form method="GET" class="searchbar route-client-search" style="margin-bottom:12px;">
                <input type="hidden" name="q" value="{{ $q }}">
                <input type="hidden" name="ventas_fecha_desde" value="{{ $ventasFechaDesde ?? '' }}">
                <input type="hidden" name="ventas_fecha_hasta" value="{{ $ventasFechaHasta ?? '' }}">
                <input type="hidden" name="ventas_q" value="{{ $ventasQ ?? '' }}">
                <input type="hidden" name="ventas_estado" value="{{ $ventasEstado ?? '' }}">
                <input type="hidden" name="ventas_tipo" value="{{ $ventasTipo ?? '' }}">
                @if(!empty($buscarVentasRuta))
                    <input type="hidden" name="ventas_buscar" value="1">
                @endif
                <select name="visita_estado">
                    <option value="">Todas las visitas</option>
                    @foreach(($labelsEstadosProgramacion ?? []) as $estadoItem => $labelEstado)
                        <option value="{{ $estadoItem }}" @selected(($visitaEstado ?? '') === $estadoItem)>{{ $labelEstado }}</option>
                    @endforeach
                </select>
                <button class="btn route-soft-btn" type="submit">Filtrar</button>
                <a class="btn route-soft-btn" href="{{ route('ventas.ruta.index', array_filter([
                    'q' => $q,
                    'ventas_fecha_desde' => $ventasFechaDesde,
                    'ventas_fecha_hasta' => $ventasFechaHasta,
                    'ventas_q' => $ventasQ,
                    'ventas_estado' => $ventasEstado,
                    'ventas_tipo' => $ventasTipo,
                    'ventas_buscar' => !empty($buscarVentasRuta) ? 1 : null,
                ])) }}">Limpiar filtro</a>
            </form>

            <div class="stack-14">
                @foreach($visitasProgramadasHoy as $programacion)
                    <div class="card route-client-item" style="padding:12px;">
                        <div class="row-between route-client-row">
                            <div>
                                <strong class="route-client-name">{{ $programacion->cliente?->nombre ?? '-' }}</strong>
                                <div class="help">
                                    Hora: {{ $programacion->hora_estimada ?: 'Sin hora' }}
                                    | Orden: {{ (int) $programacion->orden }}
                                    @if($programacion->cliente?->company_name)
                                        | Empresa: {{ $programacion->cliente->company_name }}
                                    @endif
                                </div>
                                @if($programacion->notas)
                                    <div class="help">{{ $programacion->notas }}</div>
                                @endif
                            </div>
                            <span class="badge {{
                                $programacion->estado === 'realizada' ? 'badge-ok' :
                                ($programacion->estado === 'en_progreso' ? 'badge-warn' :
                                ($programacion->estado === 'no_realizada' || $programacion->estado === 'omitida' ? 'badge-danger' : 'badge-off'))
                            }}">{{ $labelsEstadosProgramacion[$programacion->estado] ?? strtoupper((string) $programacion->estado) }}</span>
                        </div>
                        <div class="actions route-mobile-actions" style="margin-top:10px;">
                            <a class="btn route-soft-btn" href="{{ route('ventas.ruta-clientes.show', $programacion->cliente_id) }}">Ver cliente</a>
                            @if(!in_array($programacion->estado, ['realizada', 'omitida'], true))
                                <form method="POST" action="{{ route('ventas.ruta.checkin') }}" class="stack-12 js-ruta-checkin-form">
                                    @csrf
                                    <input type="hidden" name="cliente_id" value="{{ $programacion->cliente_id }}">
                                    <input type="hidden" name="gps_lat" value="">
                                    <input type="hidden" name="gps_lng" value="">
                                    <button class="btn btn-primary" type="submit">Iniciar visita</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @elseif(($visitaEstado ?? '') !== '')
        <div class="card route-mobile-card">
            <div class="help">No hay visitas programadas hoy con ese estado.</div>
        </div>
    @endif

    <div class="route-block-header" id="ruta-clientes">
        <div>
            <h2 style="margin:0;">Clientes</h2>
            <div class="page-subtitle">Busca un cliente y elige una sola accion principal: vender, ver ficha o abrir la venta manualmente.</div>
        </div>
        <a class="btn btn-primary" href="{{ route('ventas.ruta-clientes.create') }}">+ Nuevo cliente</a>
    </div>

    <form method="GET" class="searchbar route-client-search" style="margin-bottom:12px;" id="route-client-search-form" autocomplete="off">
        <div class="route-search-box">
            <input name="q" id="route-client-search-input" value="{{ $q }}" placeholder="Escribe el nombre del cliente">
            <div class="route-search-suggestions" id="route-client-suggestions"></div>
        </div>
        <input type="hidden" name="ventas_fecha_desde" value="{{ $ventasFechaDesde ?? '' }}">
        <input type="hidden" name="ventas_fecha_hasta" value="{{ $ventasFechaHasta ?? '' }}">
        <input type="hidden" name="ventas_q" value="{{ $ventasQ ?? '' }}">
        <input type="hidden" name="ventas_estado" value="{{ $ventasEstado ?? '' }}">
        <input type="hidden" name="ventas_tipo" value="{{ $ventasTipo ?? '' }}">
        @if(!empty($buscarVentasRuta))
            <input type="hidden" name="ventas_buscar" value="1">
        @endif
        <button class="btn route-soft-btn" type="submit">Buscar</button>
        <a class="btn route-soft-btn" href="{{ route('ventas.ruta.index') }}">Limpiar</a>
    </form>

    <div class="stack-14">
        @forelse($clientes as $cliente)
            @php
                $deuda = (float) ($cliente->deuda_total ?? 0);
                $limite = (float) ($cliente->limite_credito ?? 0);
                $sinLimiteCredito = (bool) ($cliente->credito_sin_limite ?? false);
                $riesgo = 'BAJO';
                $bloqueadoCredito = ! $sinLimiteCredito && $limite > 0 && $deuda >= $limite;
                if (! $sinLimiteCredito && $limite > 0 && $deuda >= $limite) {
                    $riesgo = 'ALTO';
                } elseif ($deuda > 0) {
                    $riesgo = 'MEDIO';
                }
                $badge = $riesgo === 'ALTO' ? 'badge-danger' : ($riesgo === 'MEDIO' ? 'badge-warn' : 'badge-ok-soft');
            @endphp

            <div class="card route-client-item" style="padding:12px;">
                <div class="row-between route-client-row">
                    <div>
                        <strong class="route-client-name">{{ $cliente->nombre }}</strong>
                        <div class="help">
                            Ruta: {{ $cliente->ruta_codigo ?: ($cliente->rutaVenta?->codigo ?? '-') }}
                            @if($cliente->company_name)
                                | Empresa: {{ $cliente->company_name }}
                            @endif
                            | Tel: {{ $cliente->telefono ?: '-' }}
                        </div>
                        @if($bloqueadoCredito)
                            <div class="help route-credit-warning">Credito bloqueado: la deuda actual alcanzo o supero el limite.</div>
                        @endif
                    </div>
                    <div class="route-badge-stack">
                        @if($bloqueadoCredito)
                            <span class="badge badge-danger route-risk-badge">BLOQUEADO</span>
                        @endif
                        <span class="badge {{ $badge }} route-risk-badge">{{ $riesgo }}</span>
                    </div>
                </div>

                <div class="route-client-kpis">
                    <div><span>Deuda total</span><strong>Bs {{ number_format((float) ($cliente->deuda_total ?? 0), 2) }}</strong></div>
                    <div><span>Limite credito</span><strong>{{ $sinLimiteCredito ? 'Sin limite' : ('Bs ' . number_format((float) ($cliente->limite_credito ?? 0), 2)) }}</strong></div>
                    <div><span>Disponible</span><strong>{{ $sinLimiteCredito ? 'Sin limite' : ('Bs ' . number_format((float) ($cliente->credito_disponible ?? 0), 2)) }}</strong></div>
                </div>

                <div class="route-client-meta-grid">
                    <div class="route-client-meta-card">
                        <span>Ultima venta</span>
                        <strong>{{ $cliente->ultima_venta_numero ?: 'Sin ventas' }}</strong>
                        <small>{{ $cliente->ultima_venta_fecha ? \Illuminate\Support\Carbon::parse($cliente->ultima_venta_fecha)->format('d/m/Y') : 'Sin fecha' }}</small>
                    </div>
                    <div class="route-client-meta-card">
                        <span>Ultima cobranza</span>
                        <strong>{{ $cliente->ultima_cobranza_monto ? ('Bs ' . number_format((float) $cliente->ultima_cobranza_monto, 2)) : 'Sin cobranza' }}</strong>
                        <small>{{ $cliente->ultima_cobranza_fecha ? \Illuminate\Support\Carbon::parse($cliente->ultima_cobranza_fecha)->format('d/m/Y') : 'Sin fecha' }}</small>
                    </div>
                </div>

                <form method="POST" action="{{ route('ventas.ruta.checkin') }}" class="stack-12 js-ruta-checkin-form" style="margin-top:10px;">
                    @csrf
                    <input type="hidden" name="cliente_id" value="{{ $cliente->id }}">
                    <input type="hidden" name="gps_lat" value="">
                    <input type="hidden" name="gps_lng" value="">
                    <div class="actions route-mobile-actions">
                        <button class="btn btn-primary route-main-action" type="submit" @disabled($bloqueadoCredito) title="{{ $bloqueadoCredito ? 'Cliente bloqueado por credito' : '' }}">Iniciar venta</button>
                        <a class="btn route-soft-btn" href="{{ route('ventas.ruta-clientes.show', $cliente) }}">Ver cliente</a>
                        <a class="btn route-soft-btn" href="{{ route('ventas.ruta.create', $cliente) }}">Abrir venta</a>
                    </div>
                </form>
            </div>
        @empty
            @if($q !== '')
                <div class="help">No se encontraron clientes parecidos con ese nombre.</div>
            @else
                <div class="help">Escribe un nombre para buscar clientes de ruta.</div>
            @endif
        @endforelse
    </div>

    <div style="margin-top:12px;">{{ $clientes->links() }}</div>
</div>

<div class="card route-mobile-card" id="ruta-ventas">
    <div class="page-header" style="margin-bottom:12px;">
        <div>
            <h2 style="margin:0;">Cierre y ventas</h2>
            <div class="page-subtitle">Selecciona un dia o un rango de fechas y pulsa Buscar para revisar el cierre de ruta y el detalle.</div>
        </div>
        @if(!empty($buscarVentasRuta))
            <div class="page-actions-toolbar">
                <div class="page-actions-main"></div>
                <details class="page-actions-more">
                    <summary class="btn route-soft-btn">Mas acciones</summary>
                    <div class="page-actions-panel">
                        <a class="btn route-soft-btn" href="{{ route('ventas.ruta.exportar.xlsx', array_filter([
                            'ventas_fecha_desde' => $ventasFechaDesde,
                            'ventas_fecha_hasta' => $ventasFechaHasta,
                            'ventas_q' => $ventasQ,
                            'ventas_estado' => $ventasEstado,
                            'ventas_tipo' => $ventasTipo,
                        ])) }}">Exportar Excel</a>
                        <a class="btn route-soft-btn" target="_blank" href="{{ route('ventas.ruta.exportar.pdf', array_filter([
                            'ventas_fecha_desde' => $ventasFechaDesde,
                            'ventas_fecha_hasta' => $ventasFechaHasta,
                            'ventas_q' => $ventasQ,
                            'ventas_estado' => $ventasEstado,
                            'ventas_tipo' => $ventasTipo,
                        ])) }}">Exportar PDF</a>
                    </div>
                </details>
            </div>
        @endif
    </div>

    <form method="GET" class="searchbar route-client-search" style="margin-bottom:12px;">
        <input type="hidden" name="q" value="{{ $q }}">
        <input type="text" name="ventas_q" value="{{ $ventasQ ?? '' }}" placeholder="Buscar por venta o cliente">
        <label class="field" style="min-width:180px;">
            <span>Desde</span>
            <input type="date" name="ventas_fecha_desde" value="{{ $ventasFechaDesde ?? '' }}">
        </label>
        <label class="field" style="min-width:180px;">
            <span>Hasta</span>
            <input type="date" name="ventas_fecha_hasta" value="{{ $ventasFechaHasta ?? '' }}">
        </label>
        <select name="ventas_estado">
            <option value="">Todos los estados</option>
            <option value="confirmada" @selected(($ventasEstado ?? '') === 'confirmada')>Confirmadas</option>
            <option value="borrador" @selected(($ventasEstado ?? '') === 'borrador')>Borradores</option>
            <option value="anulada" @selected(($ventasEstado ?? '') === 'anulada')>Anuladas</option>
        </select>
        <select name="ventas_tipo">
            <option value="">Todos los tipos</option>
            <option value="contado" @selected(($ventasTipo ?? '') === 'contado')>Contado</option>
            <option value="credito" @selected(($ventasTipo ?? '') === 'credito')>Credito</option>
        </select>
        <button class="btn route-soft-btn" type="submit" name="ventas_buscar" value="1">Buscar</button>
        <a class="btn route-soft-btn" href="{{ route('ventas.ruta.index', array_filter(['q' => $q])) }}">Limpiar</a>
    </form>

    <div class="quick-filters">
        <a class="btn route-soft-btn" href="{{ route('ventas.ruta.index', array_filter([
            'q' => $q,
            'ventas_fecha_desde' => now()->toDateString(),
            'ventas_fecha_hasta' => now()->toDateString(),
            'ventas_buscar' => 1,
        ])) }}">Hoy</a>
        <a class="btn route-soft-btn" href="{{ route('ventas.ruta.index', array_filter([
            'q' => $q,
            'ventas_fecha_desde' => now()->subDays(6)->toDateString(),
            'ventas_fecha_hasta' => now()->toDateString(),
            'ventas_buscar' => 1,
        ])) }}">Ultimos 7 dias</a>
        <a class="btn route-soft-btn" href="{{ route('ventas.ruta.index', array_filter([
            'q' => $q,
            'ventas_fecha_desde' => now()->toDateString(),
            'ventas_fecha_hasta' => now()->toDateString(),
            'ventas_estado' => 'confirmada',
            'ventas_buscar' => 1,
        ])) }}">Confirmadas hoy</a>
        <a class="btn route-soft-btn" href="{{ route('ventas.ruta.index', array_filter([
            'q' => $q,
            'ventas_fecha_desde' => now()->subDays(29)->toDateString(),
            'ventas_fecha_hasta' => now()->toDateString(),
            'ventas_tipo' => 'credito',
            'ventas_buscar' => 1,
        ])) }}">Credito 30 dias</a>
    </div>

    @if(!empty($buscarVentasRuta))
        @if($resumenVentasRuta)
            <div class="route-summary-grid" style="margin-bottom:12px;">
                <div class="route-summary-card"><span>Ventas</span><strong>{{ number_format((int) ($resumenVentasRuta['cantidad'] ?? 0)) }}</strong></div>
                <div class="route-summary-card"><span>Clientes</span><strong>{{ number_format((int) ($resumenVentasRuta['clientes'] ?? 0)) }}</strong></div>
                <div class="route-summary-card"><span>Total vendido</span><strong>Bs {{ number_format((float) ($resumenVentasRuta['total'] ?? 0), 2) }}</strong></div>
                <div class="route-summary-card"><span>Cobrado</span><strong>Bs {{ number_format((float) ($resumenVentasRuta['cobrado'] ?? 0), 2) }}</strong></div>
                <div class="route-summary-card"><span>Saldo</span><strong>Bs {{ number_format((float) ($resumenVentasRuta['saldo'] ?? 0), 2) }}</strong></div>
            </div>
        @endif

        @if($cierreRuta)
            <div class="route-closeout-card" style="margin-bottom:12px;">
                <div class="row-between" style="margin-bottom:10px;">
                    <div>
                        <strong>{{ $cierreRuta['etiqueta'] ?? 'Cierre de ruta' }}</strong>
                        <div class="help">
                            Periodo:
                            {{ \Illuminate\Support\Carbon::parse($cierreRuta['periodo'][0])->format('d/m/Y') }}
                            al
                            {{ \Illuminate\Support\Carbon::parse($cierreRuta['periodo'][1])->format('d/m/Y') }}
                        </div>
                    </div>
                    <span class="badge badge-ok-soft">Clientes atendidos: {{ number_format((int) ($cierreRuta['clientes_atendidos'] ?? 0)) }}</span>
                </div>
                <div class="route-closeout-grid">
                    <div><span>Confirmadas</span><strong>{{ number_format((int) ($cierreRuta['ventas_confirmadas'] ?? 0)) }}</strong></div>
                    <div><span>Borradores</span><strong>{{ number_format((int) ($cierreRuta['ventas_borrador'] ?? 0)) }}</strong></div>
                    <div><span>Contado</span><strong>{{ number_format((int) ($cierreRuta['ventas_contado'] ?? 0)) }}</strong></div>
                    <div><span>Credito</span><strong>{{ number_format((int) ($cierreRuta['ventas_credito'] ?? 0)) }}</strong></div>
                    <div><span>Vendido</span><strong>Bs {{ number_format((float) ($cierreRuta['monto_vendido'] ?? 0), 2) }}</strong></div>
                    <div><span>Cobrado en ventas</span><strong>Bs {{ number_format((float) ($cierreRuta['monto_cobrado_en_ventas'] ?? 0), 2) }}</strong></div>
                    <div><span>Cobranzas del periodo</span><strong>Bs {{ number_format((float) ($cierreRuta['cobranzas_periodo'] ?? 0), 2) }}</strong></div>
                    <div><span>Saldo pendiente</span><strong>Bs {{ number_format((float) ($cierreRuta['saldo_pendiente'] ?? 0), 2) }}</strong></div>
                </div>
            </div>
        @endif

        <div class="stack-12">
            @forelse($ventasRuta as $venta)
                @php
                    $badge = $venta->estado === 'confirmada'
                        ? ((float) ($venta->saldo ?? 0) > 0 ? 'badge-warn' : 'badge-ok')
                        : ($venta->estado === 'anulada' ? 'badge-danger' : 'badge-off');
                @endphp
                <div class="card route-sale-item" style="padding:12px;">
                    <div class="row-between route-sale-row">
                        <div>
                            <div class="route-sale-title">
                                <strong>{{ $venta->numero }}</strong>
                                <span class="badge {{ $badge }}">{{ strtoupper((string) $venta->estado) }}</span>
                            </div>
                            <div class="help route-sale-meta">
                                Cliente: {{ $venta->cliente?->nombre ?? '-' }}
                                @if($venta->cliente?->company_name)
                                    | Empresa: {{ $venta->cliente->company_name }}
                                @endif
                            </div>
                            <div class="help route-sale-meta">
                                Fecha: {{ optional($venta->fecha)->format('d/m/Y') }}
                                | Almacen: {{ $venta->almacen?->nombre ?? '-' }}
                                | Tipo: {{ strtoupper((string) $venta->tipo) }}
                            </div>
                            <div class="route-sale-totals">
                                <div><span>Total</span><strong>Bs {{ number_format((float) $venta->total, 2) }}</strong></div>
                                <div><span>Cobrado</span><strong>Bs {{ number_format((float) $venta->monto_pagado, 2) }}</strong></div>
                                <div><span>Saldo</span><strong>Bs {{ number_format((float) $venta->saldo, 2) }}</strong></div>
                            </div>
                        </div>
                        <div class="actions route-mobile-actions route-sale-actions">
                            @if($venta->estado === 'borrador')
                                <a class="btn route-soft-btn" href="{{ route('ventas.ruta.ventas.edit', $venta) }}">Modificar</a>
                            @endif
                            <a class="btn route-soft-btn" href="{{ route('ventas.ruta.ventas.show', $venta) }}">Ver</a>
                            @if($venta->estado === 'confirmada' && (float) ($venta->saldo ?? 0) > 0)
                                <a class="btn btn-primary" href="{{ route('ventas.ruta.cobranzas.show', $venta) }}">Cobrar</a>
                            @endif
                            <form method="POST" action="{{ route('ventas.ruta.ventas.destroy', $venta) }}" onsubmit="return confirm('Borrar esta venta?');" style="display:inline;">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger" type="submit">Borrar venta</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="help">No se encontraron ventas de ruta en ese dia o rango de fechas.</div>
            @endforelse
        </div>
    @else
        <div class="help">Selecciona un dia o rango de fechas y pulsa Buscar para ver el detalle de ventas realizadas.</div>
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
    .route-quick-nav {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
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
    .route-route-chip {
        display:inline-flex;
        align-items:center;
        margin-top: 10px;
        padding: 8px 12px;
        border-radius: 999px;
        background: rgba(255,255,255,.10);
        color: #ecfeff;
        font-size: 12px;
        font-weight: 700;
    }
    .route-soft-btn {
        background: rgba(255,255,255,.06);
        border-color: rgba(148,163,184,.22);
    }
    .route-active-checkin {
        display:flex;
        align-items:center;
        gap:12px;
        padding: 12px 14px;
        margin-bottom: 14px;
        border: 1px solid #86efac;
        border-radius: 16px;
        background: linear-gradient(135deg, rgba(220,252,231,.92), rgba(240,253,244,.92));
        color: #14532d;
    }
    .route-active-dot {
        width: 12px;
        height: 12px;
        border-radius: 999px;
        background: #16a34a;
        box-shadow: 0 0 0 6px rgba(34,197,94,.14);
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
    .route-search-box {
        position: relative;
        min-width: 260px;
    }
    .route-search-box > input {
        width: 100%;
    }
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
    .route-client-item,
    .route-sale-item {
        border-radius: 18px;
        background:
            linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02)),
            linear-gradient(180deg, var(--card-1), var(--card-2));
        border-color: rgba(148,163,184,.18);
        scroll-margin-top: 92px;
    }
    .route-client-item {
        position: relative;
        overflow: hidden;
    }
    .route-client-item::before {
        content: "";
        position: absolute;
        inset: 0 auto 0 0;
        width: 4px;
        background: linear-gradient(180deg, #0ea5a4, #22c55e);
    }
    .route-client-name {
        display:block;
        font-size: 20px;
        line-height: 1.1;
        letter-spacing: -.02em;
    }
    .route-agenda-compact {
        display:grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap:8px;
    }
    .route-agenda-card {
        border:1px solid var(--line);
        border-radius:14px;
        padding:10px;
        background: rgba(255,255,255,.03);
        display:grid;
        gap:4px;
    }
    .route-agenda-label {
        font-size: 11px;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: .08em;
    }
    .route-agenda-total {
        font-size: 18px;
        line-height: 1;
        display:block;
    }
    .route-week-stats {
        display:flex;
        flex-wrap:wrap;
        gap:6px;
        margin-top: 4px;
        font-size: 11px;
    }
    .route-week-stats b {
        padding: 4px 6px;
        border-radius: 999px;
        background: rgba(255,255,255,.06);
    }
    .route-risk-badge {
        font-size: 11px;
        letter-spacing: .08em;
    }
    .route-badge-stack {
        display:grid;
        gap:6px;
        justify-items:end;
    }
    .route-credit-warning {
        color: #fca5a5;
        margin-top: 6px;
        font-weight: 600;
    }
    .route-client-kpis,
    .route-summary-grid,
    .route-closeout-grid {
        display:grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap:8px;
        margin-top: 10px;
    }
    .route-client-kpis > div,
    .route-summary-card,
    .route-closeout-grid > div {
        border:1px solid var(--line);
        border-radius:14px;
        padding:10px;
        background: rgba(255,255,255,.03);
        display:grid;
        gap:4px;
    }
    .route-client-kpis span,
    .route-summary-card span,
    .route-closeout-grid span,
    .route-client-meta-card span {
        font-size: 11px;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: .08em;
    }
    .route-client-kpis strong,
    .route-summary-card strong,
    .route-closeout-grid strong {
        font-size: 16px;
    }
    .route-client-meta-grid {
        display:grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap:8px;
        margin-top: 10px;
    }
    .route-client-meta-card,
    .route-closeout-card {
        border:1px solid var(--line);
        border-radius:14px;
        padding:10px 12px;
        background: rgba(255,255,255,.03);
        display:grid;
        gap:4px;
    }
    .route-client-meta-card strong {
        font-size: 15px;
    }
    .route-client-meta-card small {
        color: var(--muted);
        font-size: 12px;
    }
    .route-mobile-actions {
        width: 100%;
        gap: 8px;
    }
    .route-mobile-actions .btn,
    .route-mobile-actions form {
        flex: 1 1 160px;
    }
    .route-mobile-actions .btn,
    .route-mobile-actions form .btn {
        min-height: 44px;
        width: 100%;
        justify-content: center;
    }
    .route-main-action {
        box-shadow: 0 14px 30px rgba(14,165,164,.18);
    }
    .route-main-action:disabled {
        opacity: .55;
        cursor: not-allowed;
        box-shadow: none;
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
    .route-sale-meta {
        line-height: 1.45;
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
    .route-sale-totals strong {
        font-size: 16px;
    }
    @media (max-width: 768px) {
        .route-mobile-page {
            max-width: 100%;
        }
        .route-quick-nav {
            flex-direction: column;
        }
        .route-mobile-card {
            padding: 12px;
            border-radius: 18px;
        }
        .route-mobile-hero {
            margin: -12px -12px 14px;
            padding: 16px 12px 14px;
            border-radius: 18px 18px 0 0;
        }
        .route-block-header,
        .route-client-row,
        .route-sale-row,
        .page-header,
        .route-mobile-hero {
            display: grid;
            gap: 10px;
        }
        .route-client-search {
            padding: 10px;
        }
        .route-client-search.searchbar {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
            align-items: stretch;
        }
        .route-search-box {
            min-width: 100%;
        }
        .route-mobile-actions {
            display: grid;
            grid-template-columns: 1fr;
        }
        .route-mobile-actions .btn,
        .route-mobile-actions form {
            flex: 1 1 auto;
        }
        .route-sale-actions {
            display: grid;
            grid-template-columns: 1fr;
            gap: 8px;
        }
        .route-agenda-compact,
        .route-sale-totals {
            grid-template-columns: 1fr;
        }
        .route-client-kpis,
        .route-summary-grid,
        .route-closeout-grid,
        .route-client-meta-grid {
            grid-template-columns: 1fr;
        }
        .help {
            line-height: 1.45;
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

    function bindGeoSubmit(form) {
        if (!form) {
            return;
        }

        form.addEventListener('submit', (event) => {
            if (form.dataset.geoReady === '1') {
                return;
            }

            const latInput = form.querySelector('input[name="gps_lat"]');
            const lngInput = form.querySelector('input[name="gps_lng"]');
            if (!latInput || !lngInput || !navigator.geolocation) {
                return;
            }

            event.preventDefault();
            navigator.geolocation.getCurrentPosition((position) => {
                latInput.value = Number(position.coords.latitude).toFixed(7);
                lngInput.value = Number(position.coords.longitude).toFixed(7);
                form.dataset.geoReady = '1';
                form.requestSubmit();
            }, () => {
                form.dataset.geoReady = '1';
                form.requestSubmit();
            }, {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            });
        });
    }

    document.querySelectorAll('.js-ruta-checkin-form, .js-ruta-geo-form').forEach(bindGeoSubmit);

    const agendaButton = document.getElementById('toggle-route-agenda');
    const agendaPanel = document.getElementById('route-agenda-compact');
    agendaButton?.addEventListener('click', () => {
        if (!agendaPanel) {
            return;
        }

        const hidden = agendaPanel.style.display === 'none';
        agendaPanel.style.display = hidden ? 'grid' : 'none';
        agendaButton.textContent = hidden ? 'Ocultar' : 'Mostrar';
    });
})();
</script>

@endsection
