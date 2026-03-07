<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de Clientes con Deuda</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_collections'])
    <style>
        body { font-family: Arial, sans-serif; color:#0f172a; margin:24px; font-size:12px; }
        h1 { margin:0 0 4px; font-size:22px; }
        .meta { color:#475569; margin-bottom:14px; line-height:1.5; }
        .summary { display:flex; gap:12px; flex-wrap:wrap; margin-bottom:14px; }
        .summary-box { border:1px solid #cbd5e1; border-radius:10px; padding:10px 12px; min-width:180px; }
        .summary-box strong { display:block; margin-top:4px; font-size:16px; }
        table { width:100%; border-collapse:collapse; }
        th, td { border:1px solid #cbd5e1; padding:6px 8px; text-align:left; vertical-align:top; }
        th { background:#e2e8f0; font-size:11px; }
        .muted { color:#64748b; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Reporte de Clientes con Deuda'])
    <div class="meta">
        Generado: {{ $fechaGeneracion->format('d/m/Y H:i') }}<br>
        Busqueda: {{ $q !== '' ? $q : 'todas' }}<br>
        Vendedor: {{ $vendedorNombre !== '' ? $vendedorNombre : 'todos' }}<br>
        Ruta: {{ $rutaNombre !== '' ? $rutaNombre : 'todas' }}<br>
        Clientes seleccionados: {{ $clienteIds !== [] ? count($clienteIds) : 'todos los filtrados' }}
    </div>

    <div class="summary">
        <div class="summary-box">
            <span class="muted">Clientes con deuda</span>
            <strong>{{ number_format((int) $rows->count()) }}</strong>
        </div>
        <div class="summary-box">
            <span class="muted">Saldo total</span>
            <strong>Bs {{ number_format((float) $rows->sum('saldo_total'), 2) }}</strong>
        </div>
        <div class="summary-box">
            <span class="muted">Ventas credito pendientes</span>
            <strong>{{ number_format((int) $rows->sum('ventas_pendientes')) }}</strong>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Cliente</th>
                <th>Empresa</th>
                <th>Telefono</th>
                <th>Ruta</th>
                <th>Vendedor</th>
                <th>Fecha credito</th>
                <th>Ult. venta</th>
                <th>Ventas pend.</th>
                <th>Saldo</th>
                <th>Documentos</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                @php
                    $vendedor = trim((string) ($row->vendedor_nombre_compuesto ?: $row->vendedor_nombre_base ?: 'Sin vendedor'));
                    $dias = $row->fecha_credito ? now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($row->fecha_credito)->startOfDay(), false) * -1 : null;
                @endphp
                <tr>
                    <td>{{ $row->cliente_nombre }}</td>
                    <td>{{ $row->cliente_empresa ?: '-' }}</td>
                    <td>{{ $row->cliente_telefono ?: '-' }}</td>
                    <td>{{ $row->ruta_nombre ?: 'Sin ruta' }}</td>
                    <td>{{ $vendedor }}</td>
                    <td>
                        {{ $row->fecha_credito ? \Illuminate\Support\Carbon::parse($row->fecha_credito)->format('d/m/Y') : '-' }}
                        @if(!is_null($dias))
                            <div class="muted">{{ $dias }} dias</div>
                        @endif
                    </td>
                    <td>{{ $row->ultima_venta ? \Illuminate\Support\Carbon::parse($row->ultima_venta)->format('d/m/Y') : '-' }}</td>
                    <td>{{ number_format((int) $row->ventas_pendientes) }}</td>
                    <td>Bs {{ number_format((float) $row->saldo_total, 2) }}</td>
                    <td>{{ $row->ventas_numeros ?: '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10">No hay clientes con deuda para este filtro.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
