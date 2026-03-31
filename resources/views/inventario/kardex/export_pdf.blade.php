<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Kardex</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_inventory'])
    <style>
        body { font-family: Arial, sans-serif; color: #111827; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #4b5563; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-size: 11px; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Kardex'])
    <div class="meta">
        Codigo: {{ ($codigo ?? '') !== '' ? $codigo : 'Todos' }} |
        Producto: {{ $producto !== '' ? $producto : 'Todos' }} |
        Almacen: {{ $almacen?->nombre ?? 'Todos' }}
    </div>

    <table>
        <thead>
            <tr>
                @foreach($columns as $col)
                    <th>{{ $columnasExport[$col] ?? strtoupper($col) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($movimientos as $m)
                @php
                    $documento = ($m->documento_tipo ?: '-') . ($m->documento_id ? ' #' . $m->documento_id : '');
                    if ($m->documento_tipo === 'compra' && !empty($m->compra_numero)) {
                        $documento = 'Compra #' . $m->compra_numero;
                    }
                    $val = [
                        'fecha' => optional($m->fecha)->format('Y-m-d H:i'),
                        'almacen' => $m->almacen?->nombre ?? '-',
                        'codigo' => $m->producto?->codigo ?? '-',
                        'producto' => $m->producto?->nombre ?? '-',
                        'tipo' => $m->tipo,
                        'documento_tipo' => $m->documento_tipo ?? '',
                        'documento_id' => $m->documento_id ?? '',
                        'documento' => $documento,
                        'cantidad' => number_format((float) $m->cantidad, 4),
                        'costo_unitario' => number_format((float) $m->costo_unitario, 4),
                        'costo_total' => number_format((float) $m->costo_total, 4),
                        'stock_anterior' => number_format((float) $m->stock_anterior, 4),
                        'stock_nuevo' => number_format((float) $m->stock_nuevo, 4),
                        'proveedor' => $m->proveedor_nombre ?? '-',
                        'usuario' => $m->usuario_nombre ?? '-',
                        'observacion' => $m->observacion ?? '',
                    ];
                @endphp
                <tr>
                    @foreach($columns as $col)
                        <td>{{ $val[$col] ?? '' }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ max(1, count($columns)) }}">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>

