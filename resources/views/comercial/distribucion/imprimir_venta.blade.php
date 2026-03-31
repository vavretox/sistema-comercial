<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Hoja de Venta {{ $venta->numero }}</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_sales'])
    <style>
        body { font-family: Arial, sans-serif; color:#0f172a; margin:24px; font-size:12px; }
        h1 { margin:0 0 4px; font-size:22px; }
        .meta { color:#475569; margin-bottom:14px; line-height:1.6; }
        .grid { display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:12px; margin-bottom:14px; }
        .box { border:1px solid #cbd5e1; border-radius:10px; padding:10px 12px; }
        .box strong { display:block; margin-bottom:6px; }
        table { width:100%; border-collapse:collapse; margin-top:10px; }
        th, td { border:1px solid #cbd5e1; padding:6px 8px; text-align:left; vertical-align:top; }
        th { background:#e2e8f0; font-size:11px; }
        .totals { margin-top:14px; display:flex; justify-content:flex-end; }
        .signatures { margin-top:26px; display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap:18px; }
        .signature-line { padding-top:42px; border-top:1px solid #94a3b8; text-align:center; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Hoja de Venta / Despacho'])
    <div class="meta">
        Numero: {{ $venta->numero }}<br>
        Fecha: {{ optional($venta->fecha)->format('d/m/Y') }}<br>
        Vendedor: {{ $venta->vendedor?->display_name ?? $venta->vendedor?->name ?? '-' }}<br>
        Ruta: {{ $venta->cliente?->rutaVenta?->nombre ?? '-' }}<br>
        Almacen: {{ $venta->almacen?->nombre ?? '-' }}
    </div>

    <div class="grid">
        <div class="box">
            <strong>Datos del cliente</strong>
            Cliente: {{ $venta->cliente?->nombre ?? '-' }}<br>
            Empresa: {{ $venta->cliente?->company_name ?: '-' }}<br>
            Telefono: {{ $venta->cliente?->telefono ?: '-' }}
        </div>
        <div class="box">
            <strong>Entrega</strong>
            Direccion: {{ $venta->cliente?->direccion ?: '-' }}<br>
            Referencia: {{ $venta->cliente?->gps_referencia ?: '-' }}<br>
            Tipo venta: {{ strtoupper((string) $venta->tipo) }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Producto</th>
                <th>Codigo</th>
                <th>Cantidad</th>
                <th>Precio unitario</th>
                <th>Subtotal</th>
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
        </tbody>
    </table>

    <div class="totals">
        <div class="box" style="min-width:220px;">
            <strong>Total</strong>
            Bs {{ number_format((float) $venta->total, 2) }}
        </div>
    </div>

    <div class="signatures">
        <div class="signature-line">Preparado por almacen</div>
        <div class="signature-line">Distribuidor / Entrega</div>
        <div class="signature-line">Recibido por cliente</div>
    </div>

    @include('configuracion.pdf_footer')
</body>
</html>
