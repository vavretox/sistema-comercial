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
<div class="stack-14 gerencial-page">
    <div class="card">
        <div class="page-header">
            <div>
                <h1>Tablero Gerencial</h1>
                <div class="page-subtitle">Resultado, flujo de caja, cartera, inventario y alertas ejecutivas.</div>
            </div>
            <div class="page-actions-toolbar">
                <div class="page-actions-main"></div>
                <details class="page-actions-more">
                    <summary class="btn">Mas acciones</summary>
                    <div class="page-actions-panel">
                        <a class="btn" href="{{ route('reportes.gerencial.exportar.xlsx', ['fecha_desde' => $fechaDesde, 'fecha_hasta' => $fechaHasta]) }}">Exportar Excel</a>
                        <a class="btn" target="_blank" href="{{ route('reportes.gerencial.exportar.pdf', ['fecha_desde' => $fechaDesde, 'fecha_hasta' => $fechaHasta]) }}">Exportar PDF</a>
                    </div>
                </details>
            </div>
        </div>

        <form method="GET" action="{{ route('reportes.gerencial') }}" class="searchbar">
            <div class="field">
                <label>Desde</label>
                <input type="date" name="fecha_desde" value="{{ $fechaDesde }}">
            </div>
            <div class="field">
                <label>Hasta</label>
                <input type="date" name="fecha_hasta" value="{{ $fechaHasta }}">
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit">Aplicar</button>
                <a class="btn" href="{{ route('reportes.gerencial') }}">Mes actual</a>
            </div>
        </form>
        <div class="quick-filters">
            <a class="btn" href="{{ route('reportes.gerencial', ['fecha_desde' => now()->toDateString(), 'fecha_hasta' => now()->toDateString()]) }}">Hoy</a>
            <a class="btn" href="{{ route('reportes.gerencial', ['fecha_desde' => now()->startOfMonth()->toDateString(), 'fecha_hasta' => now()->toDateString()]) }}">Mes actual</a>
            <a class="btn" href="{{ route('reportes.gerencial', ['fecha_desde' => now()->subDays(29)->toDateString(), 'fecha_hasta' => now()->toDateString()]) }}">Ultimos 30 dias</a>
        </div>
        <div class="help" style="margin-top:8px;">Comparativo contra periodo anterior: {{ $periodoAnteriorDesde }} a {{ $periodoAnteriorHasta }}.</div>
    </div>

    <div class="card">
        <strong>Guia rapida</strong>
        <div class="help" style="margin-top:6px;">Este tablero sirve para direccion. Mira primero ventas netas, flujo de caja y cartera; luego entra a concentracion comercial o alertas solo si necesitas explicar la causa.</div>
    </div>

    <div class="card">
        <div class="compact-inline">
            <span class="pill">Variacion ventas: {{ is_null($variaciones['ventas'] ?? null) ? 'N/A' : number_format((float) $variaciones['ventas'], 2) . '%' }}</span>
            <span class="pill">Variacion cobranzas: {{ is_null($variaciones['cobranzas'] ?? null) ? 'N/A' : number_format((float) $variaciones['cobranzas'], 2) . '%' }}</span>
            <span class="pill">Variacion flujo caja: {{ is_null($variaciones['flujo_caja_neto'] ?? null) ? 'N/A' : number_format((float) $variaciones['flujo_caja_neto'], 2) . '%' }}</span>
            <span class="pill">Ticket promedio: Bs {{ number_format((float) ($kpis['ticket_promedio'] ?? 0), 2) }}</span>
        </div>
    </div>

    <div class="gerencial-section-title">Resultado y Liquidez</div>
    <div class="grid gerencial-kpis">
        <div class="card summary-card">
            <span class="help">Ventas netas</span>
            <strong>Bs {{ number_format((float) ($kpis['ventas'] ?? 0), 2) }}</strong>
            <small>Variacion: {{ is_null($variaciones['ventas'] ?? null) ? 'N/A' : number_format((float) $variaciones['ventas'], 2) . '%' }}</small>
        </div>
        <div class="card summary-card">
            <span class="help">Margen bruto</span>
            <strong>Bs {{ number_format((float) ($kpis['margen_bruto'] ?? 0), 2) }}</strong>
            <small>{{ number_format((float) ($kpis['margen_bruto_pct'] ?? 0), 2) }}%</small>
        </div>
        <div class="card summary-card">
            <span class="help">Utilidad operativa est.</span>
            <strong>Bs {{ number_format((float) ($kpis['utilidad_operativa'] ?? 0), 2) }}</strong>
            <small>Costo: Bs {{ number_format((float) ($kpis['costo'] ?? 0), 2) }}</small>
        </div>
        <div class="card summary-card">
            <span class="help">Flujo de caja neto</span>
            <strong>Bs {{ number_format((float) ($kpis['flujo_caja_neto'] ?? 0), 2) }}</strong>
            <small>Variacion: {{ is_null($variaciones['flujo_caja_neto'] ?? null) ? 'N/A' : number_format((float) $variaciones['flujo_caja_neto'], 2) . '%' }}</small>
        </div>
    </div>

    <div class="gerencial-section-title">Cobranzas e Inventario</div>
    <div class="grid gerencial-kpis">
        <div class="card summary-card">
            <span class="help">Cobranzas</span>
            <strong>Bs {{ number_format((float) ($kpis['cobranzas'] ?? 0), 2) }}</strong>
            <small>Variacion: {{ is_null($variaciones['cobranzas'] ?? null) ? 'N/A' : number_format((float) $variaciones['cobranzas'], 2) . '%' }}</small>
        </div>
        <div class="card summary-card">
            <span class="help">Pagos a proveedores</span>
            <strong>Bs {{ number_format((float) ($kpis['pagos_proveedores'] ?? 0), 2) }}</strong>
            <small>Flujo comercial: Bs {{ number_format((float) ($kpis['flujo_comercial_neto'] ?? 0), 2) }}</small>
        </div>
        <div class="card summary-card">
            <span class="help">Valor inventario</span>
            <strong>Bs {{ number_format((float) ($kpis['valor_inventario'] ?? 0), 2) }}</strong>
            <small>Stock critico: {{ number_format((int) ($kpis['stock_critico'] ?? 0)) }}</small>
        </div>
        <div class="card summary-card">
            <span class="help">Rotacion inventario</span>
            <strong>{{ number_format((float) ($kpis['rotacion_inventario'] ?? 0), 3) }}x</strong>
            <small>Dias inventario: {{ is_null($kpis['dias_inventario'] ?? null) ? 'N/A' : number_format((float) $kpis['dias_inventario'], 1) }}</small>
        </div>
    </div>

    <div class="gerencial-section-title">Riesgo de Cartera y Proyeccion</div>
    <div class="grid grid-2">
        <div class="card">
            <h2 style="margin:0;">Cartera por antiguedad</h2>
            <div class="table-wrap" style="margin-top:10px;">
                <table>
                    <thead>
                        <tr>
                            <th>Rango</th>
                            <th>Monto</th>
                            <th>% del total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($totalCartera = max(0.01, (float) ($cartera['total'] ?? 0)))
                        <tr>
                            <td>0-30 dias</td>
                            <td>Bs {{ number_format((float) ($cartera['b_0_30'] ?? 0), 2) }}</td>
                            <td>{{ number_format(((float) ($cartera['b_0_30'] ?? 0) / $totalCartera) * 100, 2) }}%</td>
                        </tr>
                        <tr>
                            <td>31-60 dias</td>
                            <td>Bs {{ number_format((float) ($cartera['b_31_60'] ?? 0), 2) }}</td>
                            <td>{{ number_format(((float) ($cartera['b_31_60'] ?? 0) / $totalCartera) * 100, 2) }}%</td>
                        </tr>
                        <tr>
                            <td>61-90 dias</td>
                            <td>Bs {{ number_format((float) ($cartera['b_61_90'] ?? 0), 2) }}</td>
                            <td>{{ number_format(((float) ($cartera['b_61_90'] ?? 0) / $totalCartera) * 100, 2) }}%</td>
                        </tr>
                        <tr>
                            <td>90+ dias</td>
                            <td>Bs {{ number_format((float) ($cartera['b_90_plus'] ?? 0), 2) }}</td>
                            <td>{{ number_format(((float) ($cartera['b_90_plus'] ?? 0) / $totalCartera) * 100, 2) }}%</td>
                        </tr>
                        <tr>
                            <td><strong>Total</strong></td>
                            <td><strong>Bs {{ number_format((float) ($cartera['total'] ?? 0), 2) }}</strong></td>
                            <td><strong>100%</strong></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2 style="margin:0;">Proyeccion 30 dias</h2>
            <div class="table-wrap" style="margin-top:10px;">
                <table>
                    <thead>
                        <tr>
                            <th>Indicador</th>
                            <th>Proyectado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td>Ventas</td><td>Bs {{ number_format((float) ($proyeccion30['ventas'] ?? 0), 2) }}</td></tr>
                        <tr><td>Cobranzas</td><td>Bs {{ number_format((float) ($proyeccion30['cobranzas'] ?? 0), 2) }}</td></tr>
                        <tr><td>Flujo caja neto</td><td>Bs {{ number_format((float) ($proyeccion30['flujo_caja'] ?? 0), 2) }}</td></tr>
                        <tr><td>Utilidad operativa est.</td><td>Bs {{ number_format((float) ($proyeccion30['utilidad_operativa'] ?? 0), 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="gerencial-section-title">Concentracion Comercial</div>
    <div class="grid grid-2">
        <div class="card">
            <h2 style="margin:0;">Top deudores</h2>
            <div class="table-wrap" style="margin-top:10px;">
                <table>
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Facturas</th>
                            <th>Deuda</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topDeudores as $d)
                            <tr>
                                <td>{{ $d->nombre ?: ($d->company_name ?: 'Sin nombre') }}</td>
                                <td>{{ number_format((int) $d->facturas) }}</td>
                                <td>Bs {{ number_format((float) $d->deuda_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin cartera pendiente.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2 style="margin:0;">Ventas por categoria</h2>
            <div class="table-wrap" style="margin-top:10px;">
                <table>
                    <thead>
                        <tr>
                            <th>Categoria</th>
                            <th>Unidades</th>
                            <th>Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($ventasPorCategoria as $row)
                            <tr>
                                <td>{{ $row->categoria }}</td>
                                <td>{{ number_format((float) $row->unidades, 4) }}</td>
                                <td>Bs {{ number_format((float) $row->monto, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin ventas en el periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <h2 style="margin:0;">Alertas ejecutivas</h2>
        <div class="stack-12" style="margin-top:10px;">
            @foreach($alertas as $alerta)
                <div class="alert-item alert-{{ $alerta['nivel'] }}">
                    {{ $alerta['mensaje'] }}
                </div>
            @endforeach
        </div>
    </div>
</div>

<style>
    .gerencial-page .gerencial-kpis {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    .gerencial-page .gerencial-section-title {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .08em;
        color: var(--muted);
        font-weight: 800;
        margin: 2px 2px -4px;
    }
    .gerencial-page .summary-card {
        min-height: 118px;
        display: grid;
        gap: 6px;
        align-content: start;
    }
    .gerencial-page .summary-card strong {
        font-size: 1.6rem;
        line-height: 1;
    }
    .gerencial-page .summary-card small {
        color: var(--muted);
        font-size: 12px;
    }
    .gerencial-page .compact-inline {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .gerencial-page .pill {
        border: 1px solid var(--line);
        border-radius: 999px;
        padding: 6px 10px;
        font-size: 12px;
        background: rgba(148, 163, 184, .08);
    }
    .gerencial-page .alert-item {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 10px 12px;
    }
    .gerencial-page .alert-alto {
        background: #fee2e2;
        color: #7f1d1d;
        border-color: #fecaca;
    }
    .gerencial-page .alert-medio {
        background: #fef3c7;
        color: #78350f;
        border-color: #fde68a;
    }
    .gerencial-page .alert-ok {
        background: #dcfce7;
        color: #14532d;
        border-color: #bbf7d0;
    }
    @media (max-width: 1200px) {
        .gerencial-page .gerencial-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 720px) {
        .gerencial-page .gerencial-kpis,
        .gerencial-page .grid-2 {
            grid-template-columns: 1fr;
        }
    }
</style>
@endsection
