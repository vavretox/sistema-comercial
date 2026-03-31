<!doctype html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inventario</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_inventory'])
    <style>
        body { font-family: Arial, sans-serif; color: #111827; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #4b5563; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; }
        th { background: #f3f4f6; font-size: 11px; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Inventario'])
    <div class="meta">
        Almacen: {{ $almacenSeleccionado?->nombre ?? 'Todos' }} |
        Filtro: {{ $q !== '' ? $q : 'Sin filtro' }} |
        Solo con stock: {{ $soloConStock ? 'Si' : 'No' }}
    </div>

    <table>
        <thead>
            <tr>
                @if(in_array('almacen', $columns, true))<th>Almacen</th>@endif
                @if(in_array('codigo', $columns, true))<th>CODIGO</th>@endif
                @if(in_array('nombre', $columns, true))<th>Producto</th>@endif
                @if(in_array('categoria', $columns, true))<th>Categoria</th>@endif
                @if(in_array('unidad', $columns, true))<th>Unidad</th>@endif
                @if(in_array('stock_actual', $columns, true))<th>Stock actual</th>@endif
                @if(in_array('stock_reservado', $columns, true))<th>Stock reservado</th>@endif
                @if(in_array('disponible', $columns, true))<th>Disponible</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($productos as $row)
                @php
                    $disponible = (float) $row->stock_actual - (float) $row->stock_reservado;
                @endphp
                <tr>
                    @if(in_array('almacen', $columns, true))<td>{{ $almacenSeleccionado?->nombre ?? '-' }}</td>@endif
                    @if(in_array('codigo', $columns, true))<td>{{ $row->codigo ?? '-' }}</td>@endif
                    @if(in_array('nombre', $columns, true))<td>{{ $row->nombre }}</td>@endif
                    @if(in_array('categoria', $columns, true))<td>{{ $row->categoria?->nombre ?? '-' }}</td>@endif
                    @if(in_array('unidad', $columns, true))<td>{{ $row->unidadMedida?->abreviatura ?? '-' }}</td>@endif
                    @if(in_array('stock_actual', $columns, true))<td>{{ number_format((float) $row->stock_actual, 4) }}</td>@endif
                    @if(in_array('stock_reservado', $columns, true))<td>{{ number_format((float) $row->stock_reservado, 4) }}</td>@endif
                    @if(in_array('disponible', $columns, true))<td>{{ number_format($disponible, 4) }}</td>@endif
                </tr>
            @empty
                <tr><td colspan="{{ max(1, count($columns ?? [])) }}">Sin datos.</td></tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
