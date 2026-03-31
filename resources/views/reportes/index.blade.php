@extends('layouts.app')

@section('content')
<div class="stack-14 reportes-hub">
    <div class="card reportes-hero">
        <div class="page-header">
            <div>
                <h1 style="margin:0;">Centro de Reportes</h1>
                <div class="page-subtitle">Panel unificado para direccion y operacion: ventas, cartera, inventario, caja y abastecimiento.</div>
            </div>
            <div class="reportes-hero-badges">
                <span class="reportes-pill">{{ count($reportCards) }} tableros</span>
                <span class="reportes-pill">{{ count($tipos) }} datasets exportables</span>
            </div>
        </div>

        <div class="grid grid-3 report-card-grid">
            @foreach($reportCards as $card)
                <a class="report-card" href="{{ $card['route'] }}">
                    <div class="report-card-kpi">{{ $card['kpi'] }}</div>
                    <h3>{{ $card['title'] }}</h3>
                    <p>{{ $card['subtitle'] }}</p>
                    <span class="report-card-link">Abrir tablero</span>
                </a>
            @endforeach
        </div>
    </div>

    <div class="grid grid-3 reportes-mini-grid">
        <div class="card reportes-mini-card">
            <strong>Favoritos sugeridos</strong>
            <div class="help">Si necesitas una lectura rapida del negocio, empieza por `Gerencial`, `Ventas` y `Caja`.</div>
            <div class="actions" style="margin-top:10px;">
                <a class="btn" href="{{ route('reportes.gerencial') }}">Gerencial</a>
                <a class="btn" href="{{ route('reportes.ventas') }}">Ventas</a>
                <a class="btn" href="{{ route('reportes.caja') }}">Caja</a>
            </div>
        </div>
        <div class="card reportes-mini-card">
            <strong>Cuando usar cada vista</strong>
            <div class="help">`Tableros` para gestion diaria. `Exportacion rapida` para enviar o analizar fuera del sistema. `Reporte asistido` cuando no quieres buscar dataset manualmente.</div>
        </div>
        <div class="card reportes-mini-card">
            <strong>Flujo recomendado</strong>
            <div class="help">1. Entra al tablero correcto. 2. Filtra por fecha o responsable. 3. Revisa KPI. 4. Exporta solo si realmente necesitas compartir o trabajar fuera.</div>
        </div>
    </div>

    <div class="card">
        <div class="page-header">
            <div>
                <h2 style="margin:0;">Reporte Asistido</h2>
                <div class="page-subtitle">Interpreta una solicitud en texto y prepara exportacion inmediata.</div>
            </div>
        </div>

        <div class="grid grid-2 reportes-grid">
            <div class="card report-inner-card">
                <form method="GET" action="{{ route('reportes.index') }}" class="stack-14">
                    <input type="hidden" name="tipo" value="{{ $tipo }}">
                    <div class="field">
                        <label>Solicitud</label>
                        <textarea name="ai_prompt" rows="4" placeholder="Ej. ventas hoy por cliente mostrar total, saldo top 20">{{ $aiPrompt }}</textarea>
                    </div>
                    <div class="help">
                        Usa frases simples: <br>
                        1) <code>ventas hoy por cliente mostrar total, saldo top 20</code><br>
                        2) <code>cobranzas semana por metodo mostrar monto</code><br>
                        3) <code>compras mes proveedor:acme mostrar fecha, total</code><br>
                        4) <code>inventario mostrar producto, stock, precio</code><br>
                        5) <code>global modulo:contabilidad top 50</code><br>
                        6) <code>pedidos mes por estado mostrar total, cantidad</code>
                    </div>
                    <div class="actions">
                        <button type="submit" class="btn btn-primary">Interpretar</button>
                    </div>
                </form>
            </div>

            <div class="card report-inner-card">
                @if($aiSpec)
                    @if(!empty($aiError))
                        <div class="help" style="margin-bottom:10px;color:#fca5a5;">{{ $aiError }}</div>
                    @endif
                    <div class="help" style="margin-bottom:10px;">{{ $aiSpec['explicacion'] ?? '' }}</div>
                    @if(!empty($aiSpec['criterios']) && is_array($aiSpec['criterios']))
                        <div class="help" style="margin-bottom:10px;">
                            <strong>Filtros aplicados:</strong> {{ implode(' | ', $aiSpec['criterios']) }}
                        </div>
                    @endif
                    <div class="actions" style="margin-bottom:10px;">
                        <a class="btn" target="_blank" href="{{ route('reportes.exportar', ['tipo' => $aiSpec['tipo'], 'formato' => 'pdf']) }}?ai_prompt={{ urlencode($aiPrompt) }}">Exportar PDF</a>
                        <a class="btn" href="{{ route('reportes.exportar', ['tipo' => $aiSpec['tipo'], 'formato' => 'xlsx']) }}?ai_prompt={{ urlencode($aiPrompt) }}">Exportar Excel</a>
                    </div>
                    <div class="table-wrap report-preview-table">
                        <table>
                            <thead>
                                <tr>
                                    @foreach($aiHeaders as $h)
                                        <th>{{ $h }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($aiPreviewRows as $row)
                                    <tr>
                                        @foreach($row as $value)
                                            <td>{{ $value }}</td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ max(1, count($aiHeaders)) }}">No hay datos para mostrar.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="help">Escribe una solicitud y el sistema interpretara el dataset mas cercano.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="grid grid-2 reportes-grid">
        <div class="card">
            <h3 class="section-title">Exportacion Rapida</h3>
            <div class="help" style="margin-bottom:10px;">Pensado para sacar un dataset plano sin entrar a un tablero completo.</div>
            <form method="GET" action="{{ route('reportes.index') }}" class="stack-14">
                <div class="field">
                    <label>Tipo de reporte</label>
                    <select name="tipo" required>
                        @foreach($tipos as $key => $label)
                            <option value="{{ $key }}" @selected($tipo === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="actions">
                    <button type="submit" class="btn btn-primary">Vista previa</button>
                    <a class="btn" target="_blank" href="{{ route('reportes.exportar', ['tipo' => $tipo, 'formato' => 'pdf']) }}">PDF</a>
                    <a class="btn" href="{{ route('reportes.exportar', ['tipo' => $tipo, 'formato' => 'xlsx']) }}">Excel</a>
                </div>
            </form>
            <div class="help">Salida plana para analisis externo. Para gestion diaria usa los tableros de arriba.</div>
        </div>

        <div class="card">
            <h3 class="section-title">Vista Previa</h3>
            @if(!empty($datasetError))
                <div class="help" style="margin-bottom:10px;color:#fca5a5;">{{ $datasetError }}</div>
            @endif
            <div class="help report-meta">
                Reporte: <strong>{{ $title }}</strong> | Registros encontrados: <strong>{{ $totalRows }}</strong>
            </div>
            <div class="table-wrap report-preview-table">
                <table>
                    <thead>
                        <tr>
                            @foreach($headers as $h)
                                <th>{{ $h }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($previewRows as $row)
                            <tr>
                                @foreach($row as $value)
                                    <td>{{ $value }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ max(1, count($headers)) }}">No hay datos para mostrar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
    .reportes-hub .section-title {
        margin: 0 0 10px;
    }
    .reportes-hero {
        display: grid;
        gap: 12px;
    }
    .reportes-hero-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
    }
    .reportes-pill {
        border: 1px solid var(--line);
        border-radius: 999px;
        padding: 6px 10px;
        font-size: 12px;
        background: rgba(56, 189, 248, .08);
        color: var(--text);
        font-weight: 700;
    }
    .reportes-grid {
        align-items: stretch;
    }
    .reportes-mini-grid {
        align-items: stretch;
    }
    .report-card-grid {
        align-items: stretch;
    }
    .report-card {
        display: grid;
        gap: 10px;
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 16px;
        background: linear-gradient(180deg, rgba(14,24,43,.95), rgba(9,16,29,.95));
        color: var(--text);
        box-shadow: var(--shadow);
    }
    html[data-theme="light"] .report-card {
        background: linear-gradient(180deg, rgba(255,255,255,.98), rgba(246,250,255,.98));
    }
    .report-card h3 {
        margin: 0;
        font-size: 20px;
    }
    .report-card p {
        margin: 0;
        color: var(--muted);
        line-height: 1.5;
    }
    .report-card-kpi {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: .08em;
        color: #7dd3fc;
        font-weight: 800;
    }
    .report-card-link {
        font-weight: 700;
        color: #34d399;
    }
    .report-inner-card {
        background: linear-gradient(180deg, rgba(255,255,255,.02), rgba(255,255,255,.01));
    }
    .reportes-mini-card {
        display:grid;
        gap:8px;
        align-content:start;
    }
    .report-meta {
        margin-bottom: 10px;
    }
    .report-preview-table {
        max-height: 340px;
        overflow: auto;
    }
    @media (max-width: 1100px) {
        .report-card-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }
    @media (max-width: 720px) {
        .report-card-grid,
        .reportes-grid,
        .reportes-mini-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endsection
