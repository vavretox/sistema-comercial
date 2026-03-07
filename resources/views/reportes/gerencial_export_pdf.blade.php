<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Tablero Gerencial</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_reports'])
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; }
        h1, h2 { margin: 0 0 8px; }
        .meta { color: #4b5563; margin-bottom: 14px; }
        .grid { display: table; width: 100%; margin-bottom: 16px; }
        .card {
            display: table-cell;
            width: 25%;
            border: 1px solid #d1d5db;
            padding: 10px;
            vertical-align: top;
        }
        .card strong { display: block; font-size: 16px; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; }
        .section { margin-top: 18px; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    @include('configuracion.pdf_branding', ['documentTitle' => 'Tablero Gerencial'])
    <div class="meta">
        Rango: {{ $fechaDesde ?: '-' }} a {{ $fechaHasta ?: '-' }}<br>
        Comparativo anterior: {{ $periodoAnteriorDesde ?: '-' }} a {{ $periodoAnteriorHasta ?: '-' }}
    </div>

    <div class="grid">
        <div class="card">
            <span class="muted">Ventas netas</span>
            <strong>Bs {{ number_format((float) ($kpis['ventas'] ?? 0), 2) }}</strong>
        </div>
        <div class="card">
            <span class="muted">Margen bruto</span>
            <strong>Bs {{ number_format((float) ($kpis['margen_bruto'] ?? 0), 2) }}</strong>
        </div>
        <div class="card">
            <span class="muted">Utilidad op. est.</span>
            <strong>Bs {{ number_format((float) ($kpis['utilidad_operativa'] ?? 0), 2) }}</strong>
        </div>
        <div class="card">
            <span class="muted">Flujo caja neto</span>
            <strong>Bs {{ number_format((float) ($kpis['flujo_caja_neto'] ?? 0), 2) }}</strong>
        </div>
    </div>

    <div class="section">
        <h2>Cartera por antiguedad</h2>
        <table>
            <thead>
                <tr>
                    <th>0-30</th>
                    <th>31-60</th>
                    <th>61-90</th>
                    <th>90+</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Bs {{ number_format((float) ($cartera['b_0_30'] ?? 0), 2) }}</td>
                    <td>Bs {{ number_format((float) ($cartera['b_31_60'] ?? 0), 2) }}</td>
                    <td>Bs {{ number_format((float) ($cartera['b_61_90'] ?? 0), 2) }}</td>
                    <td>Bs {{ number_format((float) ($cartera['b_90_plus'] ?? 0), 2) }}</td>
                    <td>Bs {{ number_format((float) ($cartera['total'] ?? 0), 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Top deudores</h2>
        <table>
            <thead>
                <tr>
                    <th>Cliente</th>
                    <th>Facturas</th>
                    <th>Deuda</th>
                </tr>
            </thead>
            <tbody>
                @forelse($topDeudores as $d)
                    <tr>
                        <td>{{ $d->nombre ?: ($d->company_name ?: 'Sin nombre') }}</td>
                        <td>{{ number_format((int) $d->facturas) }}</td>
                        <td>Bs {{ number_format((float) $d->deuda_total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Sin datos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Ventas por categoria</h2>
        <table>
            <thead>
                <tr>
                    <th>Categoria</th>
                    <th>Unidades</th>
                    <th>Monto</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ventasPorCategoria as $row)
                    <tr>
                        <td>{{ $row->categoria }}</td>
                        <td>{{ number_format((float) $row->unidades, 4) }}</td>
                        <td>Bs {{ number_format((float) $row->monto, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3">Sin datos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Alertas ejecutivas</h2>
        <table>
            <thead>
                <tr>
                    <th>Nivel</th>
                    <th>Mensaje</th>
                </tr>
            </thead>
            <tbody>
                @foreach($alertas as $a)
                    <tr>
                        <td>{{ strtoupper((string) $a['nivel']) }}</td>
                        <td>{{ $a['mensaje'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @include('configuracion.pdf_footer')
</body>
</html>
