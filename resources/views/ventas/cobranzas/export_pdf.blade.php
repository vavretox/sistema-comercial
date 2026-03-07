<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Cobranzas</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_collections'])
    <style>
        body { font-family: Arial, sans-serif; color:#0f172a; margin:24px; font-size:12px; }
        h1 { margin:0 0 4px; font-size:22px; }
        .meta { color:#475569; margin-bottom:14px; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cbd5e1; padding:6px 8px; text-align:left; vertical-align:top; }
        th { background:#e2e8f0; font-size:11px; }
        .muted { color:#64748b; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Reporte de Cobranzas'])
    <div class="meta">
        Filtros:
        busqueda={{ $q !== '' ? $q : 'todos' }},
        estado={{ $estado !== '' ? $estado : 'todos' }},
        tipo={{ $tipo !== '' ? $tipo : 'todos' }},
        situacion={{ $situacion !== '' ? $situacion : 'todas' }},
        venta={{ ($fechaVentaDesde !== '' || $fechaVentaHasta !== '') ? (($fechaVentaDesde ?: '...') . ' a ' . ($fechaVentaHasta ?: '...')) : 'todas' }},
        pago={{ ($fechaPagoDesde !== '' || $fechaPagoHasta !== '') ? (($fechaPagoDesde ?: '...') . ' a ' . ($fechaPagoHasta ?: '...')) : 'todos' }}
    </div>

    <table>
        <thead>
            <tr>
                @foreach($columns as $col)
                    <th>{{ $columnasExport[$col] ?? $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($ventas as $venta)
                @php
                    $ultima = $venta->cobranzas->first();
                    $map = [
                        'numero' => (string) $venta->numero,
                        'fecha' => (string) optional($venta->fecha)->format('Y-m-d'),
                        'cliente' => (string) ($venta->cliente?->nombre ?? ''),
                        'empresa' => (string) ($venta->cliente?->company_name ?? ''),
                        'telefono' => (string) ($venta->cliente?->telefono ?? ''),
                        'vendedor' => (string) ($venta->vendedor?->display_name ?? $venta->vendedor?->name ?? ''),
                        'tipo' => (string) strtoupper((string) $venta->tipo),
                        'estado' => (string) $venta->estado,
                        'total' => number_format((float) $venta->total, 2, '.', ''),
                        'monto_pagado' => number_format((float) $venta->monto_pagado, 2, '.', ''),
                        'saldo' => number_format((float) $venta->saldo, 2, '.', ''),
                        'ultima_cobranza_fecha' => (string) optional($ultima?->fecha)->format('Y-m-d'),
                        'ultima_cobranza_monto' => number_format((float) ($ultima?->monto ?? 0), 2, '.', ''),
                    ];
                @endphp
                <tr>
                    @foreach($columns as $col)
                        <td>{{ $map[$col] ?? '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}">Sin registros.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
