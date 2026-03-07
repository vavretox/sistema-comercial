<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte Ventas en Ruta</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_sales'])
    <style>
        body { font-family: Arial, sans-serif; color:#0f172a; margin:24px; font-size:12px; }
        h1 { margin:0 0 4px; font-size:22px; }
        .meta { color:#475569; margin-bottom:14px; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cbd5e1; padding:6px 8px; text-align:left; vertical-align:top; }
        th { background:#e2e8f0; font-size:11px; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Ventas en Ruta'])
    <div class="meta">
        periodo={{ ($desde ?: 'sin fecha') . ' a ' . ($hasta ?: 'sin fecha') }},
        busqueda={{ $q !== '' ? $q : 'todas' }},
        estado={{ $estado !== '' ? $estado : 'todos' }},
        tipo={{ $tipo !== '' ? $tipo : 'todos' }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Numero</th>
                <th>Fecha</th>
                <th>Cliente</th>
                <th>Empresa</th>
                <th>Almacen</th>
                <th>Tipo</th>
                <th>Estado</th>
                <th>Total</th>
                <th>Cobrado</th>
                <th>Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ventas as $venta)
                <tr>
                    <td>{{ $venta->numero }}</td>
                    <td>{{ optional($venta->fecha)->format('Y-m-d') }}</td>
                    <td>{{ $venta->cliente?->nombre ?? '' }}</td>
                    <td>{{ $venta->cliente?->company_name ?? '' }}</td>
                    <td>{{ $venta->almacen?->nombre ?? '' }}</td>
                    <td>{{ strtoupper((string) $venta->tipo) }}</td>
                    <td>{{ strtoupper((string) $venta->estado) }}</td>
                    <td>{{ number_format((float) $venta->total, 2, '.', '') }}</td>
                    <td>{{ number_format((float) $venta->monto_pagado, 2, '.', '') }}</td>
                    <td>{{ number_format((float) $venta->saldo, 2, '.', '') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">Sin registros.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
