@extends('layouts.app')

@section('content')
<div class="stack-14">
    <div class="card">
        <div class="page-header">
            <div>
                <h1 style="margin:0;">Tablero de Proveedores y Compras</h1>
                <div class="page-subtitle">Abastecimiento, concentración de compra, pagos y saldo pendiente.</div>
            </div>
        </div>

        <form method="GET" class="searchbar">
            <div class="field"><label>Desde</label><input type="date" name="fecha_desde" value="{{ $fechaDesde }}"></div>
            <div class="field"><label>Hasta</label><input type="date" name="fecha_hasta" value="{{ $fechaHasta }}"></div>
            <div class="filter-actions">
                <button class="btn btn-primary">Aplicar</button>
                <a class="btn" href="{{ route('reportes.proveedores') }}">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="grid grid-4">
        <div class="card summary-card"><span class="help">Comprado</span><strong>Bs {{ number_format((float) $resumen['comprado'], 2) }}</strong></div>
        <div class="card summary-card"><span class="help">Pagado</span><strong>Bs {{ number_format((float) $resumen['pagado'], 2) }}</strong></div>
        <div class="card summary-card"><span class="help">Pendiente</span><strong>Bs {{ number_format((float) $resumen['pendiente'], 2) }}</strong></div>
        <div class="card summary-card"><span class="help">Proveedores / Ticket</span><strong>{{ number_format((int) $resumen['proveedores_con_compra']) }} / Bs {{ number_format((float) $resumen['ticket_promedio'], 2) }}</strong></div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Top proveedores</h2><div class="page-subtitle">Concentracion de compras y exposición.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Proveedor</th><th>Compras</th><th>Total</th><th>Pendiente</th></tr></thead>
                    <tbody>
                        @forelse($topProveedores as $fila)
                            <tr>
                                <td>{{ $fila->nombre }}</td>
                                <td>{{ number_format((int) $fila->compras) }}</td>
                                <td>Bs {{ number_format((float) $fila->total_comprado, 2) }}</td>
                                <td>Bs {{ number_format((float) $fila->saldo_pendiente, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Sin compras confirmadas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Pagos por metodo</h2><div class="page-subtitle">Sirve para conciliacion y negociación financiera.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Metodo</th><th>Cantidad</th><th>Monto</th></tr></thead>
                    <tbody>
                        @forelse($pagosPorMetodo as $fila)
                            <tr>
                                <td>{{ $fila->metodo }}</td>
                                <td>{{ number_format((int) $fila->cantidad) }}</td>
                                <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin pagos registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Proveedores con saldo pendiente</h2><div class="page-subtitle">Prioridad de negociación y pagos.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Proveedor</th><th>Pendiente</th><th>Ultima compra</th></tr></thead>
                    <tbody>
                        @forelse($proveedoresPendientes as $fila)
                            <tr>
                                <td>{{ $fila->nombre }}</td>
                                <td>Bs {{ number_format((float) $fila->saldo_pendiente, 2) }}</td>
                                <td>{{ $fila->ultima_compra ? \Illuminate\Support\Carbon::parse($fila->ultima_compra)->format('d/m/Y') : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin saldos pendientes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Proveedores inactivos</h2><div class="page-subtitle">Sin compras recientes para revisar dependencia o reactivación.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Proveedor</th><th>Ultima compra</th></tr></thead>
                    <tbody>
                        @forelse($proveedoresInactivos as $fila)
                            <tr>
                                <td>{{ $fila->nombre }}</td>
                                <td>{{ $fila->ultima_compra ? \Illuminate\Support\Carbon::parse($fila->ultima_compra)->format('d/m/Y') : 'Sin compras' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2">Sin proveedores inactivos relevantes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
