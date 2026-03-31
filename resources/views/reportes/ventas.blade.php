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
    margin-top:12px;
}
</style>
<div class="stack-14 sales-report-page">
    <div class="card">
        <div class="page-header">
            <div>
                <h1>Tablero Comercial de Ventas</h1>
                <div class="page-subtitle">Seguimiento de ventas, cobranzas, alertas operativas y metas por vendedor o ruta.</div>
            </div>
            <div class="page-actions-toolbar">
                <div class="page-actions-main"></div>
                <details class="page-actions-more">
                    <summary class="btn">Mas acciones</summary>
                    <div class="page-actions-panel">
                        <a
                            class="btn{{ $rangoCompleto ? '' : ' btn-disabled' }}"
                            href="{{ $rangoCompleto ? route('reportes.ventas.exportar.xlsx', array_filter(['fecha_desde' => $fechaDesde, 'fecha_hasta' => $fechaHasta, 'vendedor_id' => $vendedorId ?: null, 'ruta_id' => $rutaId ?: null, 'tipo' => $tipoVenta ?: null, 'estado' => $estadoVenta ?: null, 'periodo_meta' => $periodoMeta])) : '#' }}"
                            @if(! $rangoCompleto) style="pointer-events:none; opacity:.6;" title="Selecciona fecha desde y hasta para exportar." @endif
                        >Exportar Excel</a>
                        <a
                            class="btn{{ $rangoCompleto ? '' : ' btn-disabled' }}"
                            target="_blank"
                            href="{{ $rangoCompleto ? route('reportes.ventas.exportar.pdf', array_filter(['fecha_desde' => $fechaDesde, 'fecha_hasta' => $fechaHasta, 'vendedor_id' => $vendedorId ?: null, 'ruta_id' => $rutaId ?: null, 'tipo' => $tipoVenta ?: null, 'estado' => $estadoVenta ?: null, 'periodo_meta' => $periodoMeta])) : '#' }}"
                            @if(! $rangoCompleto) style="pointer-events:none; opacity:.6;" title="Selecciona fecha desde y hasta para exportar." @endif
                        >Exportar PDF</a>
                    </div>
                </details>
            </div>
        </div>

        <form method="GET" action="{{ route('reportes.ventas') }}" class="searchbar">
            <div class="field">
                <label>Desde</label>
                <input type="date" name="fecha_desde" value="{{ $fechaDesde }}">
            </div>
            <div class="field">
                <label>Hasta</label>
                <input type="date" name="fecha_hasta" value="{{ $fechaHasta }}">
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
            <div class="field">
                <label>Tipo</label>
                <select name="tipo">
                    <option value="">Todos</option>
                    <option value="contado" @selected(($tipoVenta ?? '') === 'contado')>Contado</option>
                    <option value="credito" @selected(($tipoVenta ?? '') === 'credito')>Credito</option>
                </select>
            </div>
            <div class="field">
                <label>Estado</label>
                <select name="estado">
                    <option value="">Todos</option>
                    <option value="borrador" @selected(($estadoVenta ?? '') === 'borrador')>Borrador</option>
                    <option value="confirmada" @selected(($estadoVenta ?? '') === 'confirmada')>Confirmada</option>
                    <option value="anulada" @selected(($estadoVenta ?? '') === 'anulada')>Anulada</option>
                </select>
            </div>
            <div class="field">
                <label>Periodo metas</label>
                <input type="month" name="periodo_meta" value="{{ $periodoMeta }}">
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit">Aplicar</button>
                <a class="btn" href="{{ route('reportes.ventas') }}">Limpiar</a>
            </div>
        </form>

        <div class="quick-filters">
            <a class="btn" href="{{ route('reportes.ventas', ['fecha_desde' => now()->toDateString(), 'fecha_hasta' => now()->toDateString()]) }}">Hoy</a>
            <a class="btn" href="{{ route('reportes.ventas', ['fecha_desde' => now()->startOfMonth()->toDateString(), 'fecha_hasta' => now()->toDateString()]) }}">Mes actual</a>
            <a class="btn" href="{{ route('reportes.ventas', ['fecha_desde' => now()->subDays(6)->toDateString(), 'fecha_hasta' => now()->toDateString()]) }}">Ultimos 7 dias</a>
            <a class="btn" href="{{ route('reportes.ventas', ['fecha_desde' => now()->startOfMonth()->toDateString(), 'fecha_hasta' => now()->toDateString(), 'estado' => 'confirmada']) }}">Confirmadas</a>
        </div>
    </div>

    @if($rangoCompleto)
    <div class="card">
        <strong>Guia rapida</strong>
        <div class="help" style="margin-top:6px;">Empieza por el rango de fechas, luego revisa vendido, cobrado y saldo pendiente. Si el KPI ya responde tu pregunta, no necesitas bajar a todas las tablas.</div>
    </div>

    <div class="grid sales-kpis">
        <div class="card summary-card">
            <span class="help">Vendido</span>
            <strong>Bs {{ number_format((float) ($kpis['monto_confirmado'] ?? 0), 2) }}</strong>
            <small>{{ number_format((int) ($kpis['ventas_confirmadas'] ?? 0)) }} ventas confirmadas</small>
        </div>
        <div class="card summary-card">
            <span class="help">Costo</span>
            <strong>Bs {{ number_format((float) ($kpis['monto_costo_vendido'] ?? 0), 2) }}</strong>
            <small>Incluye lineas bonificadas</small>
        </div>
        <div class="card summary-card">
            <span class="help">Utilidad bruta</span>
            <strong>Bs {{ number_format((float) ($kpis['utilidad_bruta'] ?? $kpis['ganancia_estimada'] ?? 0), 2) }}</strong>
            <small>Venta menos costo de ultima compra</small>
        </div>
        <div class="card summary-card">
            <span class="help">Margen</span>
            <strong>{{ number_format((float) ($kpis['margen_ganancia'] ?? 0), 2) }}%</strong>
            <small>Ganancia / vendido</small>
        </div>
    </div>

    <div class="grid sales-health">
        <div class="card summary-card">
            <span class="help">Cobrado</span>
            <strong>Bs {{ number_format((float) ($kpis['monto_cobrado'] ?? 0), 2) }}</strong>
            <small>{{ number_format((int) ($kpis['cobranzas_registradas'] ?? 0)) }} cobranzas registradas</small>
        </div>
        <div class="card summary-card">
            <span class="help">Saldo pendiente</span>
            <strong>Bs {{ number_format((float) ($kpis['saldo_pendiente'] ?? 0), 2) }}</strong>
            <small>Cartera de ventas confirmadas</small>
        </div>
        <div class="card summary-card">
            <span class="help">Efectividad de cobro</span>
            <strong>{{ number_format((float) ($kpis['efectividad_cobro'] ?? 0), 2) }}%</strong>
            <small>Ticket prom. Bs {{ number_format((float) ($kpis['ticket_promedio'] ?? 0), 2) }}</small>
        </div>
    </div>

    <div class="grid grid-3">
        <div class="card comparison-card">
            <span class="help">{{ $comparativo['label_actual'] ?? 'Mes actual' }} vs {{ $comparativo['label_anterior'] ?? 'Mes anterior' }}</span>
            <strong>Ventas confirmadas</strong>
            <div class="comparison-values">
                <span>{{ number_format((int) ($comparativo['actual']['ventas_confirmadas'] ?? 0)) }}</span>
                <span>{{ number_format((int) ($comparativo['anterior']['ventas_confirmadas'] ?? 0)) }}</span>
            </div>
            <div class="comparison-badge {{ (($comparativo['variacion']['ventas_confirmadas'] ?? null) ?? -999) >= 0 ? 'comparison-up' : 'comparison-down' }}">
                {{ is_null($comparativo['variacion']['ventas_confirmadas'] ?? null) ? 'N/A' : number_format((float) $comparativo['variacion']['ventas_confirmadas'], 2) . '%' }}
            </div>
        </div>
        <div class="card comparison-card">
            <span class="help">{{ $comparativo['label_actual'] ?? 'Mes actual' }} vs {{ $comparativo['label_anterior'] ?? 'Mes anterior' }}</span>
            <strong>Monto confirmado</strong>
            <div class="comparison-values">
                <span>Bs {{ number_format((float) ($comparativo['actual']['monto_confirmado'] ?? 0), 2) }}</span>
                <span>Bs {{ number_format((float) ($comparativo['anterior']['monto_confirmado'] ?? 0), 2) }}</span>
            </div>
            <div class="comparison-badge {{ (($comparativo['variacion']['monto_confirmado'] ?? null) ?? -999) >= 0 ? 'comparison-up' : 'comparison-down' }}">
                {{ is_null($comparativo['variacion']['monto_confirmado'] ?? null) ? 'N/A' : number_format((float) $comparativo['variacion']['monto_confirmado'], 2) . '%' }}
            </div>
        </div>
        <div class="card comparison-card">
            <span class="help">{{ $comparativo['label_actual'] ?? 'Mes actual' }} vs {{ $comparativo['label_anterior'] ?? 'Mes anterior' }}</span>
            <strong>Monto cobrado</strong>
            <div class="comparison-values">
                <span>Bs {{ number_format((float) ($comparativo['actual']['monto_cobrado'] ?? 0), 2) }}</span>
                <span>Bs {{ number_format((float) ($comparativo['anterior']['monto_cobrado'] ?? 0), 2) }}</span>
            </div>
            <div class="comparison-badge {{ (($comparativo['variacion']['monto_cobrado'] ?? null) ?? -999) >= 0 ? 'comparison-up' : 'comparison-down' }}">
                {{ is_null($comparativo['variacion']['monto_cobrado'] ?? null) ? 'N/A' : number_format((float) $comparativo['variacion']['monto_cobrado'], 2) . '%' }}
            </div>
        </div>
    </div>

    <div class="card compact-ops">
        <div class="compact-head">
            <strong>Operativo rapido</strong>
            <span class="help">Bonificaciones y alertas en una sola banda.</span>
        </div>
        <div class="compact-inline">
            <span class="pill">Ventas con bonificacion: {{ number_format((int) ($kpis['ventas_con_bonificacion'] ?? 0)) }}</span>
            <span class="pill">Unidades bonificadas: {{ number_format((float) ($kpis['unidades_bonificadas'] ?? 0), 4) }}</span>
            <span class="pill">Borradores antiguos: {{ number_format((int) ($alertas['borradores_antiguos'] ?? 0)) }}</span>
            <span class="pill">Creditos sin abono: {{ number_format((int) ($alertas['creditos_sin_abono'] ?? 0)) }}</span>
            <span class="pill">Clientes sobre limite: {{ number_format((int) ($alertas['clientes_sobre_limite'] ?? 0)) }}</span>
            <span class="pill">Visitas atrasadas: {{ number_format((int) ($alertas['visitas_atrasadas'] ?? 0)) }}</span>
        </div>
    </div>

    <div class="grid sales-board">
        <div class="card">
            <div class="page-header" style="margin-bottom:10px;">
                <div>
                    <h2 style="margin:0;">Ranking vendedores</h2>
                    <div class="page-subtitle">Top 5 segun monto confirmado.</div>
                </div>
            </div>
            <div class="ranking-block">
                <div class="stack-12">
                    @forelse($rendimientoVendedores->take(5) as $fila)
                        <div class="ranking-card ranking-top">
                            <strong>{{ $fila->vendedor?->display_name ?? 'Sin vendedor' }}</strong>
                            <span>{{ number_format((int) $fila->ventas_count) }} ventas</span>
                            <div>Bs {{ number_format((float) $fila->monto_total, 2) }}</div>
                        </div>
                    @empty
                        <div class="help">Sin datos suficientes.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="card">
            <div class="page-header" style="margin-bottom:10px;">
                <div>
                    <h2 style="margin:0;">Tendencia diaria</h2>
                    <div class="page-subtitle">Total confirmado por fecha en el rango seleccionado.</div>
                </div>
            </div>
            <div class="sales-chart">
                @forelse($ventasPorDia as $fila)
                    @php
                        $monto = (float) $fila->total;
                        $altura = max(12, (int) round(($monto / max(1, (float) $ventasPorDiaMax)) * 160));
                    @endphp
                    <div class="sales-chart-col">
                        <div class="sales-chart-value">Bs {{ number_format($monto, 0) }}</div>
                        <div class="sales-chart-bar-wrap">
                            <div class="sales-chart-bar" style="height: {{ $altura }}px;"></div>
                        </div>
                        <div class="sales-chart-label">{{ \Illuminate\Support\Carbon::parse($fila->fecha)->format('d/m') }}</div>
                        <div class="sales-chart-meta">{{ number_format((int) $fila->cantidad) }} vtas</div>
                    </div>
                @empty
                    <div class="help">Sin ventas confirmadas en ese rango.</div>
                @endforelse
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Ventas</th>
                            <th>Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ventasPorDia as $fila)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($fila->fecha)->format('d/m/Y') }}</td>
                                <td>{{ number_format((int) $fila->cantidad) }}</td>
                                <td>Bs {{ number_format((float) $fila->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">Sin ventas confirmadas en ese rango.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header" style="margin-bottom:10px;">
                <div>
                    <h2 style="margin:0;">Metas comerciales</h2>
                    <div class="page-subtitle">Carga metas mensuales por vendedor o ruta.</div>
                </div>
            </div>

            <form method="POST" action="{{ route('reportes.ventas.metas.store') }}" class="stack-14">
                @csrf
                <div class="grid grid-2">
                    <div class="field">
                        <label>Periodo</label>
                        <input type="month" name="periodo_meta" value="{{ old('periodo_meta', $periodoMeta) }}" required>
                    </div>
                    <div class="field">
                        <label>Tipo meta</label>
                        <select name="scope_type" id="scope_type_meta" required>
                            <option value="vendedor" @selected(old('scope_type', 'vendedor') === 'vendedor')>Vendedor</option>
                            <option value="ruta" @selected(old('scope_type') === 'ruta')>Ruta</option>
                        </select>
                    </div>
                </div>
                <div class="grid grid-2">
                    <div class="field js-meta-scope-vendedor">
                        <label>Vendedor</label>
                        <select name="user_id">
                            <option value="">Seleccione</option>
                            @foreach($vendedores as $vendedor)
                                <option value="{{ $vendedor->id }}" @selected((int) old('user_id') === (int) $vendedor->id)>{{ $vendedor->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field js-meta-scope-ruta">
                        <label>Ruta</label>
                        <select name="ruta_venta_id">
                            <option value="">Seleccione</option>
                            @foreach($rutas as $ruta)
                                <option value="{{ $ruta->id }}" @selected((int) old('ruta_venta_id') === (int) $ruta->id)>{{ $ruta->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="grid grid-3">
                    <div class="field">
                        <label>Meta ventas (Bs)</label>
                        <input type="number" name="meta_monto_ventas" min="0" step="0.01" value="{{ old('meta_monto_ventas', 0) }}">
                    </div>
                    <div class="field">
                        <label>Meta cobranzas (Bs)</label>
                        <input type="number" name="meta_monto_cobranzas" min="0" step="0.01" value="{{ old('meta_monto_cobranzas', 0) }}">
                    </div>
                    <div class="field">
                        <label>Meta clientes visitados</label>
                        <input type="number" name="meta_clientes_visitados" min="0" step="1" value="{{ old('meta_clientes_visitados', 0) }}">
                    </div>
                </div>
                <div class="field">
                    <label>Observacion</label>
                    <input type="text" name="observacion" value="{{ old('observacion') }}" placeholder="Opcional">
                </div>
                <div class="actions">
                    <button class="btn btn-primary" type="submit">Guardar meta</button>
                </div>
            </form>
        </div>
    </div>

    <div class="grid sales-board">
        <div class="card">
            <div class="page-header" style="margin-bottom:10px;">
                <div>
                    <h2 style="margin:0;">Rendimiento por vendedor</h2>
                    <div class="page-subtitle">Ventas confirmadas en el rango filtrado.</div>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Vendedor</th>
                            <th>Ventas</th>
                            <th>Monto</th>
                            <th>Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rendimientoVendedores as $fila)
                            <tr>
                                <td>{{ $fila->vendedor?->display_name ?? 'Sin vendedor' }}</td>
                                <td>{{ number_format((int) $fila->ventas_count) }}</td>
                                <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                                <td>Bs {{ number_format((float) $fila->saldo_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">Sin ventas confirmadas para vendedores.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header" style="margin-bottom:10px;">
                <div>
                    <h2 style="margin:0;">Comparativo por vendedor</h2>
                    <div class="page-subtitle">{{ $comparativo['label_actual'] ?? 'Mes actual' }} vs {{ $comparativo['label_anterior'] ?? 'Mes anterior' }}.</div>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Vendedor</th>
                            <th>Ventas actual</th>
                            <th>Ventas anterior</th>
                            <th>Monto actual</th>
                            <th>Monto anterior</th>
                            <th>Variacion</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($comparativoVendedores as $fila)
                            <tr>
                                <td>{{ $fila['vendedor']?->display_name ?? 'Sin vendedor' }}</td>
                                <td>{{ number_format((int) $fila['actual_ventas']) }}</td>
                                <td>{{ number_format((int) $fila['anterior_ventas']) }}</td>
                                <td>Bs {{ number_format((float) $fila['actual_monto'], 2) }}</td>
                                <td>Bs {{ number_format((float) $fila['anterior_monto'], 2) }}</td>
                                <td>
                                    @php($variacion = $fila['variacion_monto'])
                                    <span class="comparison-badge {{ is_null($variacion) ? 'comparison-flat' : ($variacion >= 0 ? 'comparison-up' : 'comparison-down') }}">
                                        {{ is_null($variacion) ? 'N/A' : number_format((float) $variacion, 2) . '%' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">Sin ventas confirmadas para comparar por vendedor.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid sales-board">
        <div class="card">
            <div class="page-header" style="margin-bottom:10px;">
                <div>
                    <h2 style="margin:0;">Rendimiento por ruta</h2>
                    <div class="page-subtitle">Ventas confirmadas agrupadas por ruta del cliente.</div>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Ruta</th>
                            <th>Ventas</th>
                            <th>Monto</th>
                            <th>Saldo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rendimientoRutas as $fila)
                            <tr>
                                <td>{{ $fila->ruta_nombre ?: 'Sin ruta' }}</td>
                                <td>{{ number_format((int) $fila->ventas_count) }}</td>
                                <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                                <td>Bs {{ number_format((float) $fila->saldo_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4">Sin ventas confirmadas para rutas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid sales-board">
        <div class="card">
            <div class="page-header" style="margin-bottom:10px;">
                <div>
                    <h2 style="margin:0;">Utilidad por producto vendido</h2>
                    <div class="page-subtitle">Calculada con costo historico guardado en cada venta confirmada.</div>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Codigo</th>
                            <th>Producto</th>
                            <th>Unidades</th>
                            <th>Vendido</th>
                            <th>Costo prom. hist.</th>
                            <th>Costo total</th>
                            <th>Utilidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($utilidadPorProducto as $fila)
                            <tr>
                                <td>{{ $fila->codigo ?? '-' }}</td>
                                <td>{{ $fila->nombre ?? '-' }}</td>
                                <td>{{ number_format((float) $fila->cantidad_unidades, 4) }}</td>
                                <td>Bs {{ number_format((float) $fila->monto_vendido, 2) }}</td>
                                <td>Bs {{ number_format((float) $fila->costo_unitario_promedio, 4) }}</td>
                                <td>Bs {{ number_format((float) $fila->costo_total, 2) }}</td>
                                <td>Bs {{ number_format((float) $fila->utilidad_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">Sin ventas confirmadas por producto en ese rango.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header" style="margin-bottom:10px;">
                <div>
                    <h2 style="margin:0;">Ventas por presentacion</h2>
                    <div class="page-subtitle">Unidades de presentacion, unidades base y monto confirmado.</div>
                </div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Presentacion</th>
                            <th>Lineas</th>
                            <th>Cant. presentacion</th>
                            <th>Cant. unidades</th>
                            <th>Bonif. presentacion</th>
                            <th>Bonif. unidades</th>
                            <th>Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ventasPorPresentacion as $fila)
                            <tr>
                                <td>{{ $fila->presentacion ?: 'UND' }}</td>
                                <td>{{ number_format((int) $fila->lineas) }}</td>
                                <td>{{ number_format((float) $fila->cantidad_presentacion_total, 4) }}</td>
                                <td>{{ number_format((float) $fila->cantidad_unidades_total, 4) }}</td>
                                <td>{{ number_format((float) $fila->bonificacion_presentacion_total, 4) }}</td>
                                <td>{{ number_format((float) $fila->bonificacion_unidades_total, 4) }}</td>
                                <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">Sin ventas confirmadas por presentacion en ese rango.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <details class="card collapse-card">
        <summary>
            <strong>Cumplimiento de metas</strong>
            <span class="help">Avance del periodo {{ \Illuminate\Support\Carbon::createFromFormat('Y-m', $periodoMeta)->translatedFormat('F Y') }}.</span>
        </summary>
        <div class="table-wrap" style="margin-top:12px;">
            <table>
                <thead>
                    <tr>
                        <th>Alcance</th>
                        <th>Meta ventas</th>
                        <th>Real ventas</th>
                        <th>Meta cobranzas</th>
                        <th>Real cobranzas</th>
                        <th>Meta visitas</th>
                        <th>Real visitas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($cumplimientoMetas as $fila)
                        <tr>
                            <td>
                                <strong>{{ $fila['meta']->scope_type === 'vendedor' ? 'Vendedor: ' . ($fila['meta']->vendedor?->display_name ?? 'Sin asignar') : 'Ruta: ' . ($fila['meta']->ruta?->nombre ?? 'Sin asignar') }}</strong>
                                @if($fila['meta']->observacion)
                                    <div class="help">{{ $fila['meta']->observacion }}</div>
                                @endif
                            </td>
                            <td>Bs {{ number_format((float) $fila['meta']->meta_monto_ventas, 2) }}</td>
                            <td>
                                Bs {{ number_format((float) $fila['monto_ventas_real'], 2) }}
                                <div class="help"><span class="meta-chip {{ $fila['status_ventas']['class'] }}">{{ $fila['status_ventas']['label'] }}</span> {{ is_null($fila['avance_ventas']) ? 'Sin meta' : $fila['avance_ventas'] . '%' }}</div>
                            </td>
                            <td>Bs {{ number_format((float) $fila['meta']->meta_monto_cobranzas, 2) }}</td>
                            <td>
                                Bs {{ number_format((float) $fila['monto_cobranzas_real'], 2) }}
                                <div class="help"><span class="meta-chip {{ $fila['status_cobranzas']['class'] }}">{{ $fila['status_cobranzas']['label'] }}</span> {{ is_null($fila['avance_cobranzas']) ? 'Sin meta' : $fila['avance_cobranzas'] . '%' }}</div>
                            </td>
                            <td>{{ number_format((int) $fila['meta']->meta_clientes_visitados) }}</td>
                            <td>
                                {{ number_format((int) $fila['clientes_visitados_real']) }}
                                <div class="help"><span class="meta-chip {{ $fila['status_visitas']['class'] }}">{{ $fila['status_visitas']['label'] }}</span> {{ is_null($fila['avance_visitas']) ? 'Sin meta' : $fila['avance_visitas'] . '%' }}</div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">No hay metas cargadas para ese periodo.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </details>

    <details class="card collapse-card">
        <summary>
            <strong>Ultimas ventas del rango</strong>
            <span class="help">Referencia rapida para seguimiento comercial.</span>
        </summary>
        <div class="table-wrap" style="margin-top:12px;">
            <table>
                <thead>
                    <tr>
                        <th>Numero</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Ruta</th>
                        <th>Vendedor</th>
                        <th>Tipo</th>
                        <th>Total</th>
                        <th>Bonif.</th>
                        <th>Saldo</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ventasRecientes as $venta)
                        <tr>
                            <td>{{ $venta->numero }}</td>
                            <td>{{ optional($venta->fecha)->format('d/m/Y') }}</td>
                            <td>{{ $venta->cliente?->nombre ?? '-' }}</td>
                            <td>{{ $venta->cliente?->rutaVenta?->nombre ?? '-' }}</td>
                            <td>{{ $venta->vendedor?->display_name ?? '-' }}</td>
                            <td>{{ strtoupper((string) $venta->tipo) }}</td>
                            <td>Bs {{ number_format((float) $venta->total, 2) }}</td>
                            <td>{{ number_format((float) $venta->detalles->where('es_bonificacion', true)->sum('cantidad'), 4) }}</td>
                            <td>Bs {{ number_format((float) $venta->saldo, 2) }}</td>
                            <td>{{ ucfirst((string) $venta->estado) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">No hay ventas para mostrar.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </details>
    @else
    <div class="card" style="border:1px dashed #c7d2fe;">
        <div class="help">Selecciona <strong>fecha desde</strong> y <strong>fecha hasta</strong>, luego presiona <strong>Aplicar</strong> para mostrar la informacion del tablero.</div>
    </div>
    @endif
</div>

<style>
    .sales-report-page .sales-kpis {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    .sales-report-page .sales-health {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    .sales-report-page .sales-board {
        grid-template-columns: 1.15fr .85fr;
    }
    .sales-report-page .summary-card {
        min-height: 118px;
        display: grid;
        gap: 6px;
        align-content: start;
    }
    .sales-report-page .comparison-card {
        min-height: 138px;
        display: grid;
        gap: 8px;
    }
    .sales-report-page .comparison-values {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        font-size: 13px;
        color: var(--muted);
    }
    .sales-report-page .comparison-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: fit-content;
        padding: 4px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }
    .sales-report-page .comparison-up {
        background: #dcfce7;
        color: #166534;
    }
    .sales-report-page .comparison-down {
        background: #fee2e2;
        color: #991b1b;
    }
    .sales-report-page .comparison-flat {
        background: #e2e8f0;
        color: #334155;
    }
    .sales-report-page .summary-card strong {
        font-size: 1.8rem;
        line-height: 1;
    }
    .sales-report-page .summary-card small {
        color: var(--muted);
        font-size: 12px;
    }
    .sales-report-page .compact-ops {
        display: grid;
        gap: 10px;
    }
    .sales-report-page .compact-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .sales-report-page .compact-inline {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .sales-report-page .pill {
        border: 1px solid var(--line);
        border-radius: 999px;
        padding: 6px 10px;
        font-size: 12px;
        background: rgba(148, 163, 184, .08);
    }
    .sales-report-page .filter-actions {
        align-self: end;
    }
    .sales-report-page .sales-chart {
        display: flex;
        align-items: flex-end;
        gap: 10px;
        min-height: 220px;
        padding: 12px 4px 18px;
        overflow-x: auto;
        margin-bottom: 12px;
    }
    .sales-report-page .sales-chart-col {
        min-width: 72px;
        display: grid;
        gap: 6px;
        justify-items: center;
    }
    .sales-report-page .sales-chart-value,
    .sales-report-page .sales-chart-meta {
        font-size: 11px;
        color: var(--muted);
        white-space: nowrap;
    }
    .sales-report-page .sales-chart-bar-wrap {
        width: 100%;
        height: 168px;
        display: flex;
        align-items: flex-end;
    }
    .sales-report-page .sales-chart-bar {
        width: 100%;
        border-radius: 12px 12px 6px 6px;
        background: linear-gradient(180deg, #0ea5a4, #2563eb);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.25);
    }
    .sales-report-page .sales-chart-label {
        font-size: 12px;
        font-weight: 700;
    }
    .sales-report-page .ranking-block {
        display: grid;
        gap: 10px;
    }
    .sales-report-page .ranking-title {
        font-weight: 700;
        color: var(--muted);
        text-transform: uppercase;
        letter-spacing: .08em;
        font-size: 12px;
    }
    .sales-report-page .ranking-card {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 12px;
        display: grid;
        gap: 4px;
    }
    .sales-report-page .ranking-card span {
        color: var(--muted);
        font-size: 12px;
    }
    .sales-report-page .ranking-top {
        background: linear-gradient(180deg, rgba(34,197,94,.10), rgba(15,23,42,.03));
    }
    .sales-report-page .ranking-bottom {
        background: linear-gradient(180deg, rgba(239,68,68,.10), rgba(15,23,42,.03));
    }
    .sales-report-page .meta-chip {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 700;
        margin-right: 6px;
    }
    .sales-report-page .meta-ok {
        background: #dcfce7;
        color: #166534;
    }
    .sales-report-page .meta-warn {
        background: #fef3c7;
        color: #92400e;
    }
    .sales-report-page .meta-danger {
        background: #fee2e2;
        color: #991b1b;
    }
    .sales-report-page .meta-neutral {
        background: #e2e8f0;
        color: #334155;
    }
    .sales-report-page .collapse-card summary {
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        list-style: none;
    }
    .sales-report-page .collapse-card summary::-webkit-details-marker {
        display: none;
    }
    .sales-report-page .collapse-card summary::after {
        content: '+';
        font-weight: 700;
        color: var(--muted);
    }
    .sales-report-page .collapse-card[open] summary::after {
        content: '-';
    }
    @media (max-width: 1100px) {
        .sales-report-page .sales-board,
        .sales-report-page .sales-kpis,
        .sales-report-page .sales-health {
            grid-template-columns: 1fr 1fr;
        }
        .sales-report-page .grid.grid-3 {
            grid-template-columns: 1fr;
        }
    }
    @media (max-width: 768px) {
        .sales-report-page .sales-board,
        .sales-report-page .sales-kpis,
        .sales-report-page .sales-health {
            grid-template-columns: 1fr;
        }
        .sales-report-page .comparison-card,
        .sales-report-page .summary-card {
            min-height: auto;
        }
        .sales-report-page .comparison-values {
            flex-direction: column;
            gap: 6px;
        }
        .sales-report-page .sales-chart {
            min-height: 180px;
            padding: 10px 0 14px;
        }
        .sales-report-page .sales-chart-col {
            min-width: 64px;
        }
        .sales-report-page .ranking-card {
            padding: 10px;
        }
        .sales-report-page .table-wrap table {
            min-width: 720px;
        }
    }
</style>

<script>
    (function () {
        const scope = document.getElementById('scope_type_meta');
        const vendedorBox = document.querySelector('.js-meta-scope-vendedor');
        const rutaBox = document.querySelector('.js-meta-scope-ruta');

        function syncScope() {
            const mode = scope ? scope.value : 'vendedor';
            if (vendedorBox) vendedorBox.style.display = mode === 'vendedor' ? '' : 'none';
            if (rutaBox) rutaBox.style.display = mode === 'ruta' ? '' : 'none';
        }

        if (scope) {
            scope.addEventListener('change', syncScope);
            syncScope();
        }
    })();
</script>
@endsection
