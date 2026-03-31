<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Tablero Comercial de Ventas</title>
    @include('configuracion.pdf_style', ['paperSettingKey' => 'paper_reports'])
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; }
        h1, h2 { margin: 0 0 8px; }
        .meta { color: #4b5563; margin-bottom: 14px; }
        .grid { display: table; width: 100%; margin-bottom: 16px; }
        .card {
            display: table-cell;
            width: 12.5%;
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
    @include('configuracion.pdf_branding', ['documentTitle' => 'Tablero Comercial de Ventas'])
    <div class="meta">
        Rango: {{ $fechaDesde ?: '-' }} a {{ $fechaHasta ?: '-' }}<br>
        Tipo: {{ $tipoVenta ?: 'Todos' }}<br>
        Estado: {{ $estadoVenta ?: 'Todos' }}<br>
        Periodo metas: {{ $periodoMeta }}
    </div>

    <div class="grid">
        <div class="card">
            <span class="muted">Monto confirmado</span>
            <strong>Bs {{ number_format((float) ($kpis['monto_confirmado'] ?? 0), 2) }}</strong>
        </div>
        <div class="card">
            <span class="muted">Costo vendido</span>
            <strong>Bs {{ number_format((float) ($kpis['monto_costo_vendido'] ?? 0), 2) }}</strong>
        </div>
        <div class="card">
            <span class="muted">Utilidad bruta</span>
            <strong>Bs {{ number_format((float) ($kpis['utilidad_bruta'] ?? $kpis['ganancia_estimada'] ?? 0), 2) }}</strong>
        </div>
        <div class="card">
            <span class="muted">Cobrado</span>
            <strong>Bs {{ number_format((float) ($kpis['monto_cobrado'] ?? 0), 2) }}</strong>
        </div>
        <div class="card">
            <span class="muted">Saldo pendiente</span>
            <strong>Bs {{ number_format((float) ($kpis['saldo_pendiente'] ?? 0), 2) }}</strong>
        </div>
        <div class="card">
            <span class="muted">Efectividad</span>
            <strong>{{ number_format((float) ($kpis['efectividad_cobro'] ?? 0), 2) }}%</strong>
        </div>
        <div class="card">
            <span class="muted">Ventas con bonif.</span>
            <strong>{{ number_format((int) ($kpis['ventas_con_bonificacion'] ?? 0)) }}</strong>
        </div>
        <div class="card">
            <span class="muted">Unid. bonificadas</span>
            <strong>{{ number_format((float) ($kpis['unidades_bonificadas'] ?? 0), 4) }}</strong>
        </div>
    </div>

    <div class="section">
        <h2>Alertas</h2>
        <table>
            <thead>
                <tr>
                    <th>Borradores antiguos</th>
                    <th>Creditos sin abono</th>
                    <th>Clientes sobre limite</th>
                    <th>Visitas atrasadas</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ number_format((int) ($alertas['borradores_antiguos'] ?? 0)) }}</td>
                    <td>{{ number_format((int) ($alertas['creditos_sin_abono'] ?? 0)) }}</td>
                    <td>{{ number_format((int) ($alertas['clientes_sobre_limite'] ?? 0)) }}</td>
                    <td>{{ number_format((int) ($alertas['visitas_atrasadas'] ?? 0)) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Rendimiento por vendedor</h2>
        <table>
            <thead>
                <tr>
                    <th>Vendedor</th>
                    <th>Ventas</th>
                    <th>Monto</th>
                    <th>Saldo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rendimientoVendedores as $fila)
                    <tr>
                        <td>{{ $fila->vendedor?->display_name ?? 'Sin vendedor' }}</td>
                        <td>{{ number_format((int) $fila->ventas_count) }}</td>
                        <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                        <td>Bs {{ number_format((float) $fila->saldo_total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Sin datos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Rendimiento por ruta</h2>
        <table>
            <thead>
                <tr>
                    <th>Ruta</th>
                    <th>Ventas</th>
                    <th>Monto</th>
                    <th>Saldo</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rendimientoRutas as $fila)
                    <tr>
                        <td>{{ $fila->ruta_nombre ?: 'Sin ruta' }}</td>
                        <td>{{ number_format((int) $fila->ventas_count) }}</td>
                        <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                        <td>Bs {{ number_format((float) $fila->saldo_total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Sin datos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Utilidad por producto vendido</h2>
        <table>
            <thead>
                <tr>
                    <th>Codigo</th>
                    <th>Producto</th>
                    <th>Unidades</th>
                    <th>Vendido</th>
                    <th>Costo prom. hist.</th>
                    <th>Costo total</th>
                    <th>Utilidad</th>
                </tr>
            </thead>
            <tbody>
                @forelse($utilidadPorProducto as $fila)
                    <tr>
                        <td>{{ $fila->codigo ?? '-' }}</td>
                        <td>{{ $fila->nombre ?? '-' }}</td>
                        <td>{{ number_format((float) $fila->cantidad_unidades, 4) }}</td>
                        <td>Bs {{ number_format((float) $fila->monto_vendido, 2) }}</td>
                        <td>Bs {{ number_format((float) $fila->costo_unitario_promedio, 4) }}</td>
                        <td>Bs {{ number_format((float) $fila->costo_total, 2) }}</td>
                        <td>Bs {{ number_format((float) $fila->utilidad_total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Sin datos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Ventas por presentacion</h2>
        <table>
            <thead>
                <tr>
                    <th>Presentacion</th>
                    <th>Lineas</th>
                    <th>Cant. presentacion</th>
                    <th>Cant. unidades</th>
                    <th>Bonif. presentacion</th>
                    <th>Bonif. unidades</th>
                    <th>Monto</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ventasPorPresentacion as $fila)
                    <tr>
                        <td>{{ $fila->presentacion ?: 'UND' }}</td>
                        <td>{{ number_format((int) $fila->lineas) }}</td>
                        <td>{{ number_format((float) $fila->cantidad_presentacion_total, 4) }}</td>
                        <td>{{ number_format((float) $fila->cantidad_unidades_total, 4) }}</td>
                        <td>{{ number_format((float) $fila->bonificacion_presentacion_total, 4) }}</td>
                        <td>{{ number_format((float) $fila->bonificacion_unidades_total, 4) }}</td>
                        <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Sin datos.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Cumplimiento de metas</h2>
        <table>
            <thead>
                <tr>
                    <th>Alcance</th>
                    <th>Real ventas</th>
                    <th>Avance ventas</th>
                    <th>Real cobranzas</th>
                    <th>Avance cobranzas</th>
                    <th>Real visitas</th>
                    <th>Avance visitas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cumplimientoMetas as $fila)
                    @php
                        $meta = $fila['meta'];
                        $titulo = $meta->scope_type === 'vendedor'
                            ? 'Vendedor: ' . ($meta->vendedor?->display_name ?? 'Sin asignar')
                            : 'Ruta: ' . ($meta->ruta?->nombre ?? 'Sin asignar');
                    @endphp
                    <tr>
                        <td>{{ $titulo }}</td>
                        <td>Bs {{ number_format((float) $fila['monto_ventas_real'], 2) }}</td>
                        <td>{{ is_null($fila['avance_ventas']) ? 'Sin meta' : $fila['avance_ventas'] . '%' }}</td>
                        <td>Bs {{ number_format((float) $fila['monto_cobranzas_real'], 2) }}</td>
                        <td>{{ is_null($fila['avance_cobranzas']) ? 'Sin meta' : $fila['avance_cobranzas'] . '%' }}</td>
                        <td>{{ number_format((int) $fila['clientes_visitados_real']) }}</td>
                        <td>{{ is_null($fila['avance_visitas']) ? 'Sin meta' : $fila['avance_visitas'] . '%' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7">Sin metas cargadas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="section">
        <h2>Detalle de ventas recientes</h2>
        <table>
            <thead>
                <tr>
                    <th>Numero</th>
                    <th>Fecha</th>
                    <th>Cliente</th>
                    <th>Ruta</th>
                    <th>Vendedor</th>
                    <th>Tipo</th>
                    <th>Total</th>
                    <th>Bonif.</th>
                    <th>Saldo</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse($ventasRecientes as $venta)
                    <tr>
                        <td>{{ $venta->numero }}</td>
                        <td>{{ optional($venta->fecha)->format('d/m/Y') }}</td>
                        <td>{{ $venta->cliente?->nombre ?? '-' }}</td>
                        <td>{{ $venta->cliente?->rutaVenta?->nombre ?? '-' }}</td>
                        <td>{{ $venta->vendedor?->display_name ?? '-' }}</td>
                        <td>{{ strtoupper((string) $venta->tipo) }}</td>
                        <td>Bs {{ number_format((float) $venta->total, 2) }}</td>
                        <td>{{ number_format((float) $venta->detalles->where('es_bonificacion', true)->sum('cantidad'), 4) }}</td>
                        <td>Bs {{ number_format((float) $venta->saldo, 2) }}</td>
                        <td>{{ ucfirst((string) $venta->estado) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10">Sin ventas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @include('configuracion.pdf_footer')
</body>
</html>
