<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte Historial Cobranzas Ruta</title>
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
    @include('configuracion.pdf_branding', ['documentTitle' => 'Historial de Cobranzas en Ruta'])
    <div class="meta">
        periodo={{ ($desde ?: 'sin fecha') . ' a ' . ($hasta ?: 'sin fecha') }}
    </div>

    <table>
        <thead>
            <tr>
                <th>Fecha cobranza</th>
                <th>Cliente</th>
                <th>Ruta</th>
                <th>Empresa</th>
                <th>Telefono</th>
                <th>Tipo</th>
                <th>Venta</th>
                <th>Almacen</th>
                <th>Metodo</th>
                <th>Monto</th>
                <th>Observacion</th>
            </tr>
        </thead>
        <tbody>
            @forelse($cobranzas as $cobranza)
                <tr>
                    <td>{{ optional($cobranza->fecha)->format('Y-m-d') }}</td>
                    <td>{{ $cobranza->cliente_nombre ?? '' }}</td>
                    <td>{{ $cobranza->ruta_codigo ?? '' }}</td>
                    <td>{{ $cobranza->empresa ?? '' }}</td>
                    <td>{{ $cobranza->telefono ?? '' }}</td>
                    <td>{{ $cobranza->tipo_label ?? '' }}</td>
                    <td>{{ $cobranza->venta_numero ?? '' }}</td>
                    <td>{{ $cobranza->almacen_nombre ?? '' }}</td>
                    <td>{{ $cobranza->metodo ?? '' }}</td>
                    <td>{{ number_format((float) $cobranza->monto, 2, '.', '') }}</td>
                    <td>{{ $cobranza->observacion ?? '' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11">Sin registros.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
