<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Hoja General de Distribucion</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_sales'])
    <style>
        body { font-family: Arial, sans-serif; color:#0f172a; margin:24px; font-size:12px; }
        h1 { margin:0 0 4px; font-size:22px; }
        h2 { margin:18px 0 8px; font-size:16px; }
        .meta { color:#475569; margin-bottom:14px; line-height:1.6; }
        .summary { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
        .summary-box { border:1px solid #cbd5e1; border-radius:10px; padding:10px 12px; min-width:180px; }
        .summary-box strong { display:block; margin-top:4px; font-size:16px; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cbd5e1; padding:6px 8px; text-align:left; vertical-align:top; }
        th { background:#e2e8f0; font-size:11px; }
        .group { page-break-inside: avoid; margin-bottom:20px; }
        .vendor-meta { margin-bottom:8px; color:#475569; }
        .sale-block { margin-top:10px; page-break-inside: avoid; }
        .sale-head td { background:#f8fafc; }
        .sale-total td { background:#f8fafc; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Hoja General de Distribucion'])
    @php
        $allVentas = $ventasPorVendedor->flatten(1);
    @endphp
    <div class="meta">
        Fecha: {{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}<br>
        Filtro vendedor: {{ $vendedorId > 0 ? ($allVentas->first()?->vendedor?->display_name ?? $allVentas->first()?->vendedor?->name ?? 'Aplicado') : 'Todos' }}<br>
        Filtro ruta: {{ $rutaId > 0 ? 'Aplicado' : 'Todas' }}<br>
        Busqueda: {{ $q !== '' ? $q : 'todas' }}
    </div>

    <div class="summary">
        <div class="summary-box"><span>Vendedores</span><strong>{{ number_format((int) $ventasPorVendedor->count()) }}</strong></div>
        <div class="summary-box"><span>Ventas</span><strong>{{ number_format((int) $allVentas->count()) }}</strong></div>
        <div class="summary-box"><span>Clientes</span><strong>{{ number_format((int) $allVentas->pluck('cliente_id')->filter()->unique()->count()) }}</strong></div>
        <div class="summary-box"><span>Monto</span><strong>Bs {{ number_format((float) $allVentas->sum('total'), 2) }}</strong></div>
    </div>

    @forelse($ventasPorVendedor as $nombreVendedor => $ventas)
        <div class="group">
            <h2>{{ $nombreVendedor }}</h2>
            <div class="vendor-meta">
                Ventas: {{ number_format((int) $ventas->count()) }}
                | Clientes: {{ number_format((int) $ventas->pluck('cliente_id')->filter()->unique()->count()) }}
                | Unidades: {{ number_format((float) $ventas->flatMap->detalles->sum('cantidad'), 2) }}
                | Total: Bs {{ number_format((float) $ventas->sum('total'), 2) }}
            </div>

            @foreach($ventas as $venta)
                <table class="sale-block">
                    <thead>
                        <tr>
                            <th colspan="6">Venta {{ $venta->numero }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="sale-head">
                            <td><strong>Fecha</strong><br>{{ optional($venta->fecha)->format('d/m/Y') }}</td>
                            <td><strong>Tipo</strong><br>{{ strtoupper((string) $venta->tipo) }}</td>
                            <td><strong>Ruta</strong><br>{{ $venta->cliente?->rutaVenta?->nombre ?? '-' }}</td>
                            <td><strong>Cliente</strong><br>{{ $venta->cliente?->nombre ?? '-' }}</td>
                            <td><strong>Telefono</strong><br>{{ $venta->cliente?->telefono ?: '-' }}</td>
                            <td><strong>Direccion</strong><br>{{ $venta->cliente?->direccion ?: '-' }}</td>
                        </tr>
                        <tr>
                            <th>Producto</th>
                            <th>Codigo</th>
                            <th>Cantidad</th>
                            <th>Precio</th>
                            <th>Subtotal</th>
                            <th>Referencia</th>
                        </tr>
                        @foreach($venta->detalles as $detalle)
                            <tr>
                                <td>{{ $detalle->producto?->nombre ?? 'Producto eliminado' }}</td>
                                <td>{{ $detalle->producto?->codigo ?: '-' }}</td>
                                <td>{{ number_format((float) $detalle->cantidad, 2) }}</td>
                                <td>Bs {{ number_format((float) $detalle->precio_unitario, 2) }}</td>
                                <td>Bs {{ number_format((float) $detalle->subtotal, 2) }}</td>
                                <td>{{ $venta->cliente?->gps_referencia ?: '-' }}</td>
                            </tr>
                        @endforeach
                        <tr class="sale-total">
                            <td colspan="2" style="text-align:right;"><strong>Total venta</strong></td>
                            <td><strong>{{ number_format((float) $venta->detalles->sum('cantidad'), 2) }}</strong></td>
                            <td colspan="2"><strong>Bs {{ number_format((float) $venta->total, 2) }}</strong></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            @endforeach
        </div>
    @empty
        <table><tbody><tr><td>No hay ventas para imprimir.</td></tr></tbody></table>
    @endforelse
    @include('configuracion.pdf_footer')
</body>
</html>
