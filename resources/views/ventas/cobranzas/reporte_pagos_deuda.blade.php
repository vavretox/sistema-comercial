<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Pagos de Deuda</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_collections'])
    <style>
        body { font-family: Arial, sans-serif; color:#0f172a; margin:24px; font-size:12px; }
        .meta { color:#475569; margin-bottom:14px; line-height:1.5; }
        .summary { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
        .summary-box { border:1px solid #cbd5e1; border-radius:10px; padding:10px 12px; min-width:180px; }
        .summary-box strong { display:block; margin-top:4px; font-size:16px; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cbd5e1; padding:6px 8px; text-align:left; vertical-align:top; }
        th { background:#e2e8f0; font-size:11px; }
        .muted { color:#64748b; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Reporte de Pagos de Deuda'])
    <div class="meta">
        Generado: {{ $fechaGeneracion->format('d/m/Y H:i') }}<br>
        Fecha venta:
        @if($fechaVentaDesde !== '' || $fechaVentaHasta !== '')
            {{ $fechaVentaDesde !== '' ? \Illuminate\Support\Carbon::parse($fechaVentaDesde)->format('d/m/Y') : '...' }}
            a
            {{ $fechaVentaHasta !== '' ? \Illuminate\Support\Carbon::parse($fechaVentaHasta)->format('d/m/Y') : '...' }}
        @else
            todas
        @endif
        <br>
        Fecha pago:
        @if($fechaPagoDesde !== '' || $fechaPagoHasta !== '')
            {{ $fechaPagoDesde !== '' ? \Illuminate\Support\Carbon::parse($fechaPagoDesde)->format('d/m/Y') : '...' }}
            a
            {{ $fechaPagoHasta !== '' ? \Illuminate\Support\Carbon::parse($fechaPagoHasta)->format('d/m/Y') : '...' }}
        @else
            todas
        @endif
        <br>
        Busqueda: {{ $q !== '' ? $q : 'todas' }}<br>
        Estado: {{ $estado !== '' ? $estado : 'confirmadas' }}<br>
        Ruta: {{ $rutaId > 0 ? $rutaId : 'todas' }} | Vendedor: {{ $vendedorId > 0 ? $vendedorId : 'todos' }}
    </div>

    <div class="summary">
        <div class="summary-box">
            <span class="muted">Pagos de deuda</span>
            <strong>{{ number_format((int) $pagos->count()) }}</strong>
        </div>
        <div class="summary-box">
            <span class="muted">Monto cobrado por deuda</span>
            <strong>Bs {{ number_format((float) $pagos->sum('monto_cobrado'), 2) }}</strong>
        </div>
        <div class="summary-box">
            <span class="muted">Clientes con pagos</span>
            <strong>{{ number_format((int) $pagos->pluck('cliente_nombre')->filter()->unique()->count()) }}</strong>
        </div>
        <div class="summary-box">
            <span class="muted">Ventas ya canceladas</span>
            <strong>{{ number_format((int) $pagosPorVenta->where('saldo_actual', '<=', 0)->count()) }}</strong>
        </div>
    </div>

    <table style="margin-bottom:16px;">
        <thead>
            <tr>
                <th>Venta</th>
                <th>Cliente</th>
                <th>Pagos</th>
                <th>Total cobrado</th>
                <th>Saldo actual</th>
                <th>Estado</th>
                <th>Historial</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pagosPorVenta as $ventaPago)
                <tr>
                    <td>{{ $ventaPago['venta_numero'] }}</td>
                    <td>
                        {{ $ventaPago['cliente_nombre'] }}
                        <div class="muted">{{ $ventaPago['cliente_empresa'] ?: '-' }}</div>
                    </td>
                    <td>{{ number_format((int) $ventaPago['pagos_count']) }}</td>
                    <td>Bs {{ number_format((float) $ventaPago['monto_pagado'], 2) }}</td>
                    <td>Bs {{ number_format((float) $ventaPago['saldo_actual'], 2) }}</td>
                    <td>{{ (float) $ventaPago['saldo_actual'] <= 0 ? 'Cancelada' : 'Con saldo' }}</td>
                    <td>{{ $ventaPago['pagos_historial'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7">No hay ventas con pagos de deuda para este filtro.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table>
        <thead>
            <tr>
                <th>Fecha cobro</th>
                <th>Cliente</th>
                <th>Venta</th>
                <th>Vendedor</th>
                <th>Ruta</th>
                <th>Monto cobrado</th>
                <th>Saldo despues del pago</th>
                <th>Metodo</th>
                <th>Observacion</th>
            </tr>
        </thead>
        <tbody>
            @forelse($pagos as $pago)
                @php
                    $vendedor = trim((string) ($pago->vendedor_nombre_compuesto ?: $pago->vendedor_nombre_base ?: 'Sin vendedor'));
                @endphp
                <tr>
                    <td>{{ $pago->fecha_cobro ? \Illuminate\Support\Carbon::parse($pago->fecha_cobro)->format('d/m/Y') : '-' }}</td>
                    <td>
                        {{ $pago->cliente_nombre }}
                        <div class="muted">{{ $pago->cliente_empresa ?: '-' }}</div>
                    </td>
                    <td>
                        {{ $pago->venta_numero }}
                        <div class="muted">{{ $pago->venta_fecha ? \Illuminate\Support\Carbon::parse($pago->venta_fecha)->format('d/m/Y') : '-' }}</div>
                    </td>
                    <td>{{ $vendedor }}</td>
                    <td>{{ $pago->ruta_nombre ?: 'Sin ruta' }}</td>
                    <td>Bs {{ number_format((float) $pago->monto_cobrado, 2) }}</td>
                    <td>Bs {{ number_format((float) $pago->venta_saldo, 2) }}</td>
                    <td>{{ $pago->metodo ?: '-' }}</td>
                    <td>{{ $pago->observacion ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9">No hay pagos de deuda para este filtro.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
