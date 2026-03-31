<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Exportacion Productos</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_inventory'])
    <style>
        body { font-family: Arial, sans-serif; margin: 18px; color:#111; }
        h1 { margin:0 0 6px; font-size:20px; }
        .meta { font-size:12px; color:#444; margin-bottom:10px; }
        .actions { margin-bottom:12px; }
        table { width:100%; border-collapse: collapse; font-size:12px; }
        th, td { border:1px solid #cfcfcf; padding:6px 8px; vertical-align:top; text-align:left; }
        th { background:#f3f4f6; }
        .muted { color:#666; font-size:11px; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Reporte de Productos'])
    <div class="meta">
        Generado: {{ now()->format('Y-m-d H:i') }}
        | Filtro q: {{ $q ?: 'TODOS' }}
        | Estado: {{ $estado ?: 'TODOS' }}
        | Registros: {{ $productos->count() }}
    </div>
    <div class="actions">
        <button onclick="window.print()">Imprimir / Guardar PDF</button>
    </div>

    <table>
        <thead>
            <tr>
                @foreach($columns as $c)
                    <th>{{ $columnasExport[$c] ?? strtoupper($c) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($productos as $p)
                <tr>
                    @foreach($columns as $c)
                        @php
                            $val = match($c) {
                                'id' => (string) $p->id,
                                'codigo' => (string) ($p->codigo ?? ''),
                                'nombre' => (string) $p->nombre,
                                'codigo_barras' => (string) ($p->codigo_barras ?? ''),
                                'categoria' => (string) ($p->categoria->nombre ?? ''),
                                'marca' => (string) ($p->marca->nombre ?? ''),
                                'unidad' => (string) ($p->unidadMedida->abreviatura ?? ''),
                                'precio_compra' => number_format((float) $p->precio_compra, 2, '.', ''),
                                'precio_venta_minorista' => number_format((float) $p->precio_venta_minorista, 2, '.', ''),
                                'precio_venta_mayorista' => number_format((float) $p->precio_venta_mayorista, 2, '.', ''),
                                'stock' => number_format((float) ($p->stock_almacenes_sum_stock_actual ?? 0), 4, '.', ''),
                                'estado' => (string) $p->estado,
                                'descripcion' => (string) ($p->descripcion ?? ''),
                                default => '',
                            };
                        @endphp
                        <td>{{ $val }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}" class="muted">Sin datos para exportar.</td></tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>




