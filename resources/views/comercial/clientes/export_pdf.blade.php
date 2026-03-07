<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte de clientes</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_sales'])
    <style>
        body { font-family: Arial, sans-serif; font-size: 12px; color: #111; }
        h1 { font-size: 18px; margin: 0 0 6px; }
        .meta { margin-bottom: 10px; color: #444; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #f5f5f5; font-size: 11px; }
        .muted { color: #666; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Reporte de Clientes'])
    <div class="meta">
        <div>Generado: {{ now()->format('d/m/Y H:i') }}</div>
        <div>Filtro busqueda: {{ $q !== '' ? $q : 'Sin filtro' }}</div>
        <div>Tipo de cliente: {{ $tipo !== '' ? $tipo : 'Todos' }}</div>
        <div>Estado: {{ $estado !== '' ? $estado : 'Todos' }}</div>
        <div>Total registros: {{ $clientes->count() }}</div>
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
            @forelse($clientes as $c)
                <tr>
                    @foreach($columns as $col)
                        @php
                            $value = match($col) {
                                'id' => (string) $c->id,
                                'nombre' => (string) ($c->nombre ?? ''),
                                'first_name' => (string) ($c->first_name ?? ''),
                                'last_name' => (string) ($c->last_name ?? ''),
                                'tipo_cliente' => (string) ($c->tipo_cliente ?? ''),
                                'ruta_venta_id' => (string) ($c->ruta_venta_id ?? ''),
                                'ci' => (string) ($c->ci ?? ''),
                                'nit' => (string) ($c->nit ?? ''),
                                'nit_ci' => (string) ($c->nit_ci ?? ''),
                                'company_name' => (string) ($c->company_name ?? ''),
                                'ruta_codigo' => (string) ($c->rutaVenta?->codigo ?? ''),
                                'telefono' => (string) ($c->telefono ?? ''),
                                'email' => (string) ($c->email ?? ''),
                                'direccion' => (string) ($c->direccion ?? ''),
                                'gps_lat' => is_null($c->gps_lat) ? '' : number_format((float) $c->gps_lat, 7, '.', ''),
                                'gps_lng' => is_null($c->gps_lng) ? '' : number_format((float) $c->gps_lng, 7, '.', ''),
                                'gps_referencia' => (string) ($c->gps_referencia ?? ''),
                                'limite_credito' => number_format((float) ($c->limite_credito ?? 0), 2, '.', ''),
                                'deuda_total' => number_format((float) ($c->deuda_total ?? 0), 2, '.', ''),
                                'dias_mora' => (string) ($c->dias_mora ?? 0),
                                'riesgo_cobranza' => (string) ($c->riesgo_cobranza ?? 'BAJO'),
                                'estado' => (string) ($c->estado ?? ''),
                                default => '',
                            };
                        @endphp
                        <td>{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}" class="muted">Sin datos para exportar.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @include('configuracion.pdf_footer')
</body>
</html>
