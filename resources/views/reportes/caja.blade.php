@extends('layouts.app')

@section('content')
<style>
    @media (max-width: 900px) {
        .reporte-caja-table table {
            min-width: 620px;
        }
    }
</style>
<div class="stack-14">
    <div class="card">
        <div class="page-header">
            <div>
                <h1 style="margin:0;">Tablero de Caja</h1>
                <div class="page-subtitle">Liquidez operativa, arqueos, movimientos y medios de cobro.</div>
            </div>
        </div>

        <form method="GET" class="searchbar">
            <div class="field">
                <label>Caja</label>
                <select name="caja_id">
                    <option value="">Todas las cajas</option>
                    @foreach($cajas as $caja)
                        <option value="{{ $caja->id }}" @selected($cajaId === (int) $caja->id)>{{ $caja->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field"><label>Desde</label><input type="date" name="fecha_desde" value="{{ $fechaDesde }}"></div>
            <div class="field"><label>Hasta</label><input type="date" name="fecha_hasta" value="{{ $fechaHasta }}"></div>
            <div class="filter-actions">
                <button class="btn btn-primary">Aplicar</button>
                <a class="btn" href="{{ route('reportes.caja') }}">Limpiar</a>
            </div>
        </form>
        <div class="help" style="margin-top:10px;">
            Este tablero resume movimientos y cobros por metodo. Incluye cobranzas normales, cobranzas de deuda manual y ventas al contado cuando el metodo fue registrado en la venta.
        </div>
    </div>

    <div class="grid grid-4">
        <div class="card summary-card"><span class="help">Cajas abiertas</span><strong>{{ number_format((int) $resumen['cajas_abiertas']) }}</strong></div>
        <div class="card summary-card"><span class="help">Saldo cajas abiertas</span><strong>Bs {{ number_format((float) $resumen['saldo_cajas_abiertas'], 2) }}</strong></div>
        <div class="card summary-card"><span class="help">Ingresos / Egresos</span><strong>Bs {{ number_format((float) $resumen['ingresos'], 2) }} / Bs {{ number_format((float) $resumen['egresos'], 2) }}</strong></div>
        <div class="card summary-card"><span class="help">Cobrado / Dif. arqueos</span><strong>Bs {{ number_format((float) $resumen['cobrado'], 2) }} / Bs {{ number_format((float) $resumen['diferencia_absoluta'], 2) }}</strong></div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Movimientos por tipo</h2><div class="page-subtitle">Control de entradas y salidas manuales.</div></div></div>
            <div class="table-wrap reporte-caja-table">
                <table>
                    <thead><tr><th>Tipo</th><th>Cantidad</th><th>Monto</th></tr></thead>
                    <tbody>
                        @forelse($movimientosPorTipo as $fila)
                            <tr>
                                <td>{{ strtoupper((string) $fila->tipo) }}</td>
                                <td>{{ number_format((int) $fila->cantidad) }}</td>
                                <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin movimientos en el rango.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Cobros por metodo</h2><div class="page-subtitle">Sirve para conciliacion y decisiones de liquidez.</div></div></div>
            <div class="table-wrap reporte-caja-table">
                <table>
                    <thead><tr><th>Metodo</th><th>Cantidad</th><th>Monto</th></tr></thead>
                    <tbody>
                        @forelse($cobrosPorMetodo as $fila)
                            <tr>
                                <td>{{ $fila->metodo }}</td>
                                <td>{{ number_format((int) $fila->cantidad) }}</td>
                                <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin cobranzas en el rango.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Arqueos recientes</h2><div class="page-subtitle">Diferencias entre sistema y fisico.</div></div></div>
            <div class="table-wrap reporte-caja-table">
                <table>
                    <thead><tr><th>Fecha</th><th>Caja</th><th>Usuario</th><th>Diferencia</th></tr></thead>
                    <tbody>
                        @forelse($arqueosRecientes as $fila)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($fila->fecha)->format('d/m/Y') }}</td>
                                <td>{{ $fila->caja }}</td>
                                <td>{{ $fila->usuario }}</td>
                                <td>Bs {{ number_format((float) $fila->diferencia, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Sin arqueos en el rango.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Movimientos recientes</h2><div class="page-subtitle">Seguimiento de operaciones de caja.</div></div></div>
            <div class="table-wrap reporte-caja-table">
                <table>
                    <thead><tr><th>Fecha</th><th>Caja</th><th>Tipo</th><th>Monto</th><th>Concepto</th></tr></thead>
                    <tbody>
                        @forelse($movimientosRecientes as $fila)
                            <tr>
                                <td>{{ \Illuminate\Support\Carbon::parse($fila->created_at)->format('d/m/Y H:i') }}</td>
                                <td>{{ $fila->caja }}</td>
                                <td>{{ strtoupper((string) $fila->tipo) }}</td>
                                <td>Bs {{ number_format((float) $fila->monto, 2) }}</td>
                                <td>{{ $fila->concepto }}<div class="help">{{ $fila->usuario }}</div></td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Sin movimientos en el rango.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
