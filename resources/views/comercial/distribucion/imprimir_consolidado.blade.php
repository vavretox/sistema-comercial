<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Hoja Consolidada de Ventas</title>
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
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Hoja Consolidada de Ventas'])
    <div class="meta">
        Fecha: {{ \Illuminate\Support\Carbon::parse($fecha)->format('d/m/Y') }}<br>
        Filtro vendedor: {{ $vendedorId > 0 ? ($ventas->first()?->vendedor?->display_name ?? $ventas->first()?->vendedor?->name ?? 'Aplicado') : 'Todos' }}<br>
        Filtro ruta: {{ $rutaId > 0 ? 'Aplicado' : 'Todas' }}<br>
        Busqueda: {{ $q !== '' ? $q : 'todas' }}
    </div>

    <div class="summary">
        <div class="summary-box"><span>Ventas</span><strong>{{ number_format((int) $ventas->count()) }}</strong></div>
        <div class="summary-box"><span>Clientes</span><strong>{{ number_format((int) $ventas->pluck('cliente_id')->filter()->unique()->count()) }}</strong></div>
        <div class="summary-box"><span>Unidades</span><strong>{{ number_format((float) $ventas->flatMap->detalles->sum('cantidad'), 2) }}</strong></div>
        <div class="summary-box"><span>Monto</span><strong>Bs {{ number_format((float) $ventas->sum('total'), 2) }}</strong></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Venta</th>
                <th>Fecha</th>
                <th>Tipo</th>
                <th>Cliente</th>
                <th>Vendedor</th>
                <th>Ruta</th>
                <th>Direccion</th>
                <th>Telefono</th>
                <th>Unidades</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ventas as $venta)
                <tr>
                    <td>{{ $venta->numero }}</td>
                    <td>{{ optional($venta->fecha)->format('d/m/Y') }}</td>
                    <td>{{ strtoupper((string) $venta->tipo) }}</td>
                    <td>{{ $venta->cliente?->nombre ?? '-' }}<div>{{ $venta->cliente?->company_name ?: '' }}</div></td>
                    <td>{{ $venta->vendedor?->display_name ?? $venta->vendedor?->name ?? '-' }}</td>
                    <td>{{ $venta->cliente?->rutaVenta?->nombre ?? '-' }}</td>
                    <td>{{ $venta->cliente?->direccion ?: '-' }}</td>
                    <td>{{ $venta->cliente?->telefono ?: '-' }}</td>
                    <td>{{ number_format((float) $venta->detalles->sum('cantidad'), 2) }}</td>
                    <td>Bs {{ number_format((float) $venta->total, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">No hay ventas para imprimir.</td>
                </tr>
            @endforelse
            @if($ventas->isNotEmpty())
                <tr>
                    <td colspan="8" style="text-align:right;"><strong>Total general</strong></td>
                    <td><strong>{{ number_format((float) $ventas->flatMap->detalles->sum('cantidad'), 2) }}</strong></td>
                    <td><strong>Bs {{ number_format((float) $ventas->sum('total'), 2) }}</strong></td>
                </tr>
            @endif
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
