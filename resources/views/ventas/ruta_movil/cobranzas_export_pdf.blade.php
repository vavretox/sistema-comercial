<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte Cobranzas en Ruta</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_collections'])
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
    @include('configuracion.pdf_branding', ['documentTitle' => 'Cobranzas en Ruta'])
    <div class="meta">
        busqueda={{ $q !== '' ? $q : 'todas' }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Cliente</th>
                <th>Ruta</th>
                <th>Empresa</th>
                <th>Telefono</th>
                <th>Venta</th>
                <th>Fecha</th>
                <th>Almacen</th>
                <th>Total</th>
                <th>Cobrado</th>
                <th>Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ventas as $venta)
                <tr>
                    <td>{{ $venta->cliente?->nombre ?? '' }}</td>
                    <td>{{ $venta->cliente?->ruta_codigo ?? '' }}</td>
                    <td>{{ $venta->cliente?->company_name ?? '' }}</td>
                    <td>{{ $venta->cliente?->telefono ?? '' }}</td>
                    <td>{{ $venta->numero }}</td>
                    <td>{{ optional($venta->fecha)->format('Y-m-d') }}</td>
                    <td>{{ $venta->almacen?->nombre ?? '' }}</td>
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
