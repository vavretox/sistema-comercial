<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Hoja del Dia por Vendedor</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_sales'])
    <style>
        body { font-family: Arial, sans-serif; color:#0f172a; margin:24px; font-size:12px; }
        h1 { margin:0 0 4px; font-size:22px; }
        .meta { color:#475569; margin-bottom:14px; line-height:1.6; }
        .summary { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
        .summary-box { border:1px solid #cbd5e1; border-radius:10px; padding:10px 12px; min-width:180px; }
        .summary-box strong { display:block; margin-top:4px; font-size:16px; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cbd5e1; padding:6px 8px; text-align:left; vertical-align:top; }
        th { background:#e2e8f0; font-size:11px; }
        .detail-table { margin-top:10px; }
        .venta-block { margin-bottom:18px; page-break-inside: avoid; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Hoja del Dia por Vendedor'])
    <div class="meta">
        Fecha: {{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}<br>
        Vendedor: {{ $vendedor?->display_name ?? $vendedor?->name ?? 'Sin vendedor' }}<br>
        Ruta: {{ $rutaId > 0 ? 'Filtrada' : 'Todas' }}<br>
        Busqueda: {{ $q !== '' ? $q : 'todas' }}
    </div>

    <div class="summary">
        <div class="summary-box"><span>Ventas</span><strong>{{ number_format((int) $ventas->count()) }}</strong></div>
        <div class="summary-box"><span>Clientes</span><strong>{{ number_format((int) $ventas->pluck('cliente_id')->filter()->unique()->count()) }}</strong></div>
        <div class="summary-box"><span>Unidades</span><strong>{{ number_format((float) $ventas->flatMap->detalles->sum('cantidad'), 2) }}</strong></div>
        <div class="summary-box"><span>Monto</span><strong>Bs {{ number_format((float) $ventas->sum('total'), 2) }}</strong></div>
    </div>

    @forelse($ventas as $venta)
        <div class="venta-block">
            <table>
                <thead>
                    <tr>
                        <th colspan="6">
                            Venta {{ $venta->numero }} | Cliente: {{ $venta->cliente?->nombre ?? '-' }} | Ruta: {{ $venta->cliente?->rutaVenta?->nombre ?? '-' }}
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Empresa</strong><br>{{ $venta->cliente?->company_name ?: '-' }}</td>
                        <td><strong>Telefono</strong><br>{{ $venta->cliente?->telefono ?: '-' }}</td>
                        <td colspan="2"><strong>Direccion</strong><br>{{ $venta->cliente?->direccion ?: '-' }}</td>
                        <td colspan="2"><strong>Referencia</strong><br>{{ $venta->cliente?->gps_referencia ?: '-' }}</td>
                    </tr>
                </tbody>
            </table>
            <table class="detail-table">
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Codigo</th>
                        <th>Cantidad</th>
                        <th>Precio</th>
                        <th>Importe</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($venta->detalles as $detalle)
                        <tr>
                            <td>{{ $detalle->producto?->nombre ?? 'Producto eliminado' }}</td>
                            <td>{{ $detalle->producto?->codigo ?: '-' }}</td>
                            <td>{{ number_format((float) $detalle->cantidad, 2) }}</td>
                            <td>Bs {{ number_format((float) $detalle->precio_unitario, 2) }}</td>
                            <td>Bs {{ number_format((float) $detalle->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td colspan="4" style="text-align:right;"><strong>Total venta</strong></td>
                        <td><strong>Bs {{ number_format((float) $venta->total, 2) }}</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    @empty
        <table><tbody><tr><td>No hay ventas para imprimir.</td></tr></tbody></table>
    @endforelse
    @include('configuracion.pdf_footer')
</body>
</html>
