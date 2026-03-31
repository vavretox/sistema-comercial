@extends('layouts.app')

@section('content')
@php
    $kpis = $kpis ?? [];
    $ventasSemanaPorcentaje = $ventasSemanaPorcentaje ?? [8, 8, 8, 8, 8, 8, 8];
    $dias = $dias ?? ['L', 'M', 'X', 'J', 'V', 'S', 'D'];
    $stockCritico = $stockCritico ?? [];
    $vencer = $proximosVencer ?? [];
    $categoriasGrafico = $categoriasGrafico ?? [];
    $topProductos = $topProductos ?? collect();

    $segments = [];
    $start = 0;
    foreach ($categoriasGrafico as $seg) {
        $end = min(100, $start + (float) $seg['porcentaje']);
        $segments[] = "{$seg['color']} {$start}% {$end}%";
        $start = $end;
    }
    if (empty($segments)) {
        $segments = ['#7c8ca8 0 100%'];
    }

    $shouldShowLoginModal = (bool) session('show_login_alert', false);
    $loginNotice = (string) session('login_notice', 'Bienvenido al sistema.');
    $shouldShowVencimientoModal = count($vencer) > 0;
    $isAdminUser = $isAdminUser ?? false;
    $rutaVendedor = $rutaVendedor ?? null;
@endphp

<style>
    .dash-shell {
        display: grid;
        gap: 16px;
    }
    .dash-hero {
        position: relative;
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 18px;
        padding: 20px 22px;
        background:
            radial-gradient(1200px 280px at -5% -120%, rgba(34, 197, 94, .22), transparent 55%),
            radial-gradient(800px 220px at 105% -110%, rgba(59, 130, 246, .22), transparent 60%),
            linear-gradient(135deg, rgba(8, 18, 40, .95), rgba(14, 34, 60, .92));
        box-shadow: var(--shadow);
        animation: dashFade .45s ease-out both;
    }
    html[data-theme="light"] .dash-hero {
        background:
            radial-gradient(900px 220px at -5% -120%, rgba(16, 185, 129, .20), transparent 55%),
            radial-gradient(700px 220px at 105% -110%, rgba(59, 130, 246, .16), transparent 60%),
            linear-gradient(135deg, #ffffff, #f7fbff);
    }
    .dash-title {
        margin: 0;
        font-size: clamp(1.55rem, 2.2vw, 2.2rem);
        font-weight: 900;
        letter-spacing: -.02em;
    }
    .dash-sub {
        margin-top: 6px;
        color: var(--muted);
        font-size: 14px;
    }
    .dash-kpi {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 14px;
    }
    .dash-priorities {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 14px;
    }
    .dash-priority {
        border-radius: 16px;
        border: 1px solid var(--line);
        background: linear-gradient(180deg, var(--card-1), var(--card-2));
        padding: 16px;
        box-shadow: var(--shadow);
    }
    .dash-priority-top {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }
    .dash-priority h3 {
        margin: 0;
        font-size: 1rem;
        font-weight: 800;
    }
    .dash-priority p {
        margin: 0;
        color: var(--muted);
        font-size: 14px;
        line-height: 1.45;
    }
    .dash-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 12px;
    }
    .dash-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 800;
    }
    .kpi-card {
        position: relative;
        overflow: hidden;
        border-radius: 16px;
        padding: 16px;
        border: 1px solid var(--line);
        background: linear-gradient(165deg, rgba(10, 25, 47, .94), rgba(11, 20, 38, .94));
        animation: dashRise .4s ease-out both;
    }
    .kpi-card:nth-child(2) { animation-delay: .06s; }
    .kpi-card:nth-child(3) { animation-delay: .12s; }
    .kpi-card:nth-child(4) { animation-delay: .18s; }
    html[data-theme="light"] .kpi-card {
        background: linear-gradient(165deg, #ffffff, #f8fbff);
    }
    .kpi-card::before {
        content: "";
        position: absolute;
        left: 0;
        right: 0;
        top: 0;
        height: 3px;
        background: var(--kpi-color);
    }
    .kpi-label {
        color: var(--muted);
        font-size: 13px;
    }
    .kpi-value {
        margin-top: 8px;
        font-size: clamp(1.4rem, 2.6vw, 2.15rem);
        font-weight: 900;
        letter-spacing: -.02em;
    }
    .kpi-value small {
        font-size: 13px;
        font-weight: 700;
        color: var(--muted);
    }
    .kpi-trend {
        margin-top: 8px;
        font-size: 12px;
        font-weight: 700;
    }
    .trend-up { color: #22c55e; }
    .trend-down { color: #ef4444; }

    .dash-panels {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 14px;
    }
    .dash-card {
        border-radius: 16px;
        border: 1px solid var(--line);
        background: linear-gradient(180deg, var(--card-1), var(--card-2));
        padding: 16px;
        box-shadow: var(--shadow);
        animation: dashFade .45s ease-out both;
    }
    .dash-card h3 {
        margin: 0 0 12px;
        font-size: 1rem;
        font-weight: 800;
    }

    .bar-row {
        height: 170px;
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 10px;
        align-items: end;
    }
    .bar {
        min-height: 10px;
        border-radius: 11px 11px 6px 6px;
        border: 1px solid rgba(59, 130, 246, .35);
        background: linear-gradient(180deg, rgba(59, 130, 246, .95), rgba(59, 130, 246, .25));
        box-shadow: 0 6px 18px rgba(59, 130, 246, .20);
        transition: transform .2s ease;
    }
    .bar:hover { transform: translateY(-3px); }
    .bar-labels {
        margin-top: 10px;
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 10px;
        text-align: center;
        color: var(--muted);
        font-size: 12px;
        font-weight: 700;
    }

    .donut-wrap {
        display: flex;
        align-items: center;
        gap: 18px;
        min-height: 210px;
    }
    .donut {
        width: 132px;
        height: 132px;
        border-radius: 50%;
        flex: 0 0 auto;
        position: relative;
        box-shadow: 0 8px 28px rgba(15, 23, 42, .32);
    }
    .donut::after {
        content: "";
        position: absolute;
        inset: 24px;
        border-radius: 50%;
        border: 1px solid var(--line);
        background: rgba(8, 15, 28, .98);
    }
    html[data-theme="light"] .donut::after {
        background: #f9fbff;
    }
    .legend {
        display: grid;
        gap: 9px;
        font-size: 14px;
    }
    .legend-row {
        display: flex;
        align-items: center;
        gap: 8px;
        color: var(--muted);
    }
    .dot {
        width: 10px;
        height: 10px;
        border-radius: 999px;
        display: inline-block;
    }

    .dash-lists {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }
    .list {
        list-style: none;
        margin: 0;
        padding: 0;
    }
    .list li {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 11px 0;
        border-bottom: 1px solid var(--line-soft);
    }
    .list li:last-child { border-bottom: 0; }
    .pill {
        font-size: 12px;
        font-weight: 800;
        border-radius: 999px;
        padding: 5px 10px;
    }
    .pill-danger { color: #991b1b; background: #fee2e2; border: 1px solid #fca5a5; }
    .pill-warn { color: #78350f; background: #fef3c7; border: 1px solid #f59e0b; }
    .pill-info { color: #1e3a8a; background: #dbeafe; border: 1px solid #93c5fd; }
    html[data-theme="light"] .pill-danger { color: #991b1b; background: #fee2e2; border-color: #fca5a5; }
    html[data-theme="light"] .pill-warn { color: #78350f; background: #fef3c7; border-color: #f59e0b; }
    html[data-theme="light"] .pill-info { color: #1e3a8a; background: #dbeafe; border-color: #93c5fd; }

    .dash-alert-inline {
        margin-top: 10px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        border: 1px solid rgba(245, 158, 11, .35);
        border-radius: 12px;
        padding: 10px 12px;
        background: #fef3c7;
        color: #7a2e00;
        font-size: 14px;
        font-weight: 800;
    }

    .dash-modal {
        position: fixed;
        inset: 0;
        z-index: 1300;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .dash-modal.is-open { display: flex; }
    .dash-modal-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(3, 8, 20, .62);
        backdrop-filter: blur(2px);
    }
    .dash-modal-card {
        position: relative;
        width: min(560px, 95vw);
        border-radius: 16px;
        border: 1px solid var(--line);
        background: linear-gradient(180deg, var(--card-1), var(--card-2));
        box-shadow: 0 25px 60px rgba(2, 8, 23, .48);
        padding: 18px;
        animation: dashRise .22s ease-out both;
    }
    .dash-modal-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        margin-bottom: 10px;
    }
    .dash-modal-title {
        margin: 0;
        font-size: 1.1rem;
        font-weight: 900;
    }
    .dash-modal-body {
        color: var(--text);
        font-size: 14px;
        line-height: 1.55;
    }
    .dash-modal-list {
        margin: 10px 0 0;
        padding-left: 18px;
        display: grid;
        gap: 5px;
    }

    @keyframes dashFade {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes dashRise {
        from { opacity: 0; transform: translateY(10px) scale(.98); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }

    @media (max-width: 1100px) {
        .dash-kpi { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .dash-priorities,
        .dash-panels,
        .dash-lists { grid-template-columns: 1fr; }
    }
    @media (max-width: 680px) {
        .dash-hero,
        .dash-card,
        .kpi-card {
            padding: 14px;
            border-radius: 14px;
        }
        .dash-kpi { grid-template-columns: 1fr; }
        .dash-priorities { grid-template-columns: 1fr; }
        .bar-row {
            gap: 6px;
            height: 150px;
        }
        .bar-labels {
            gap: 6px;
            font-size: 11px;
        }
        .donut-wrap { flex-direction: column; align-items: flex-start; }
        .donut {
            width: 116px;
            height: 116px;
        }
        .legend {
            width: 100%;
        }
        .dash-alert-inline .btn {
            width: 100%;
            justify-content: center;
        }
    }
</style>

<div class="dash-shell">
    <section class="dash-hero">
        <h1 class="dash-title">Panel de Control</h1>
        <div class="dash-sub">
            {{ now()->translatedFormat('l d \\d\\e F, Y') }} |
            {{ $isAdminUser ? 'Operacion global' : 'Tus estadisticas' }}
            @if(! $isAdminUser && $rutaVendedor?->nombre)
                | {{ $rutaVendedor->nombre }}
            @endif
        </div>

        @if(($stockCriticoTotal ?? 0) > 0)
            <div class="dash-alert-inline">
                <div>Alerta: {{ $stockCriticoTotal }} producto(s) por debajo del stock minimo.</div>
                <a class="btn" href="{{ route('inventario.stock.index', ['solo_con_stock' => 1]) }}">Ir a inventario</a>
            </div>
        @endif
    </section>

    <section class="dash-priorities">
        @foreach(($prioridades ?? []) as $prioridad)
            @php
                $nivelClass = match ($prioridad['nivel'] ?? 'info') {
                    'danger' => 'pill-danger',
                    'warn' => 'pill-warn',
                    'ok' => 'pill-info',
                    default => 'pill-info',
                };
                $nivelLabel = match ($prioridad['nivel'] ?? 'info') {
                    'danger' => 'Urgente',
                    'warn' => 'Atencion',
                    'ok' => 'En orden',
                    default => 'Seguimiento',
                };
            @endphp
            <article class="dash-priority">
                <div class="dash-priority-top">
                    <h3>{{ $prioridad['titulo'] }}</h3>
                    <span class="dash-chip {{ $nivelClass }}">{{ $nivelLabel }}</span>
                </div>
                <p>{{ $prioridad['detalle'] }}</p>
                <div class="dash-actions">
                    <a class="btn" href="{{ $prioridad['ruta'] }}">{{ $prioridad['cta'] }}</a>
                </div>
            </article>
        @endforeach
    </section>

    <article class="dash-card">
        <h3>Accesos rapidos</h3>
        <div class="dash-actions">
            @foreach(($accesosRapidos ?? []) as $acceso)
                <a class="btn" href="{{ $acceso['ruta'] }}">{{ $acceso['label'] }}</a>
            @endforeach
        </div>
    </article>

    <section class="dash-kpi">
        @foreach($kpis as $kpi)
            @php
                $trend = (string) ($kpi['trend'] ?? '');
                $isDown = str_contains($trend, '▼') || str_contains(mb_strtolower($trend), 'bajo');
            @endphp
            <article class="kpi-card" style="--kpi-color: {{ $kpi['color'] ?? '#3b82f6' }};">
                <div class="kpi-label">{{ $kpi['label'] ?? '-' }}</div>
                <div class="kpi-value">{{ $kpi['value'] ?? '0.00' }} <small>{{ $kpi['suffix'] ?? 'Bs' }}</small></div>
                <div class="kpi-trend {{ $isDown ? 'trend-down' : 'trend-up' }}">{{ $trend !== '' ? $trend : 'Sin movimiento' }}</div>
            </article>
        @endforeach
    </section>

    <section class="dash-panels">
        <article class="dash-card">
            <h3>Ventas ultimos 7 dias (Bs)</h3>
            <div class="bar-row">
                @foreach($ventasSemanaPorcentaje as $v)
                    <div class="bar" style="height: {{ max(10, (int) $v) }}%;"></div>
                @endforeach
            </div>
            <div class="bar-labels">
                @foreach($dias as $d)
                    <div>{{ $d }}</div>
                @endforeach
            </div>
        </article>

        <article class="dash-card">
            <h3>Ventas por categoria</h3>
            <div class="donut-wrap">
                <div class="donut" aria-hidden="true" style="background: conic-gradient({{ implode(', ', $segments) }});"></div>
                <div class="legend">
                    @forelse($categoriasGrafico as $cat)
                        <div class="legend-row">
                            <span class="dot" style="background: {{ $cat['color'] }}"></span>
                            <span>{{ $cat['nombre'] }} {{ rtrim(rtrim(number_format($cat['porcentaje'], 1), '0'), '.') }}%</span>
                        </div>
                    @empty
                        <div class="legend-row"><span class="dot" style="background: #7c8ca8;"></span><span>Sin datos</span></div>
                    @endforelse
                </div>
            </div>
        </article>
    </section>

    <article class="dash-card">
        <h3>Productos Top (cantidad vendida)</h3>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Producto</th>
                    <th>Cantidad vendida</th>
                </tr>
                </thead>
                <tbody>
                @forelse($topProductos as $item)
                    <tr>
                        <td>{{ $item->nombre }}</td>
                        <td>{{ number_format((float) $item->total_cantidad, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2">Sin ventas confirmadas aun.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <section class="dash-lists">
        <article class="dash-card">
            <h3>Stock Critico</h3>
            <ul class="list">
                @forelse($stockCritico as $item)
                    <li>
                        <span>{{ $item['nombre'] }}</span>
                        <span class="pill {{ $item['nivel'] === 'danger' ? 'pill-danger' : 'pill-warn' }}">{{ $item['stock'] }}</span>
                    </li>
                @empty
                    <li><span>No hay productos bajo stock minimo.</span></li>
                @endforelse
            </ul>
        </article>

        <article class="dash-card">
            <h3>Proximos a Vencer (30 dias)</h3>
            <ul class="list">
                @forelse($vencer as $item)
                    <li>
                        <span>{{ $item['nombre'] }}</span>
                        <span class="pill {{ $item['nivel'] === 'danger' ? 'pill-danger' : ($item['nivel'] === 'warn' ? 'pill-warn' : 'pill-info') }}">{{ $item['dias'] }}</span>
                    </li>
                @empty
                    <li><span>No hay lotes proximos a vencer.</span></li>
                @endforelse
            </ul>
        </article>
    </section>
</div>

@if($shouldShowLoginModal)
    <div class="dash-modal is-open" id="login-alert-modal" role="dialog" aria-modal="true" aria-labelledby="login-alert-title">
        <div class="dash-modal-backdrop" data-close-modal="1"></div>
        <div class="dash-modal-card">
            <div class="dash-modal-head">
                <h3 class="dash-modal-title" id="login-alert-title">Bienvenido</h3>
                <button class="btn" type="button" data-close-modal="1">Cerrar</button>
            </div>
            <div class="dash-modal-body">
                {{ $loginNotice }}
                <ul class="dash-modal-list">
                    <li>Fecha: {{ now()->format('d/m/Y H:i') }}</li>
                    <li>Stock critico detectado: {{ (int) ($stockCriticoTotal ?? 0) }} producto(s).</li>
                    <li>Revisa el panel para priorizar acciones.</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('login-alert-modal');
            if (!modal) return;

            function closeModal() {
                modal.classList.remove('is-open');
            }

            modal.querySelectorAll('[data-close-modal="1"]').forEach(function (el) {
                el.addEventListener('click', closeModal);
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeModal();
            });
        })();
    </script>
@endif

@if($shouldShowVencimientoModal)
    <div class="dash-modal is-open" id="expiry-alert-modal" role="dialog" aria-modal="true" aria-labelledby="expiry-alert-title">
        <div class="dash-modal-backdrop" data-close-expiry-modal="1"></div>
        <div class="dash-modal-card">
            <div class="dash-modal-head">
                <h3 class="dash-modal-title" id="expiry-alert-title">Advertencia de Vencimiento</h3>
                <button class="btn" type="button" data-close-expiry-modal="1">Cerrar</button>
            </div>
            <div class="dash-modal-body">
                Se detectaron {{ count($vencer) }} lote(s) proximos a vencer en los siguientes 30 dias.
                <ul class="dash-modal-list">
                    @foreach($vencer as $item)
                        <li>{{ $item['nombre'] }} | {{ $item['dias'] }}</li>
                    @endforeach
                </ul>
                <div class="actions" style="margin-top:12px;">
                    <a class="btn btn-primary" href="{{ route('inventario.stock.index', ['solo_con_stock' => 1]) }}">Revisar inventario</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('expiry-alert-modal');
            if (!modal) return;

            function closeModal() {
                modal.classList.remove('is-open');
            }

            modal.querySelectorAll('[data-close-expiry-modal="1"]').forEach(function (el) {
                el.addEventListener('click', closeModal);
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeModal();
            });
        })();
    </script>
@endif
@endsection
