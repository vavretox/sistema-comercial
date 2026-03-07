@extends('layouts.app')

@section('content')
<div class="stack-14">
    <div class="card">
        <div class="page-header">
            <div>
                <h1 style="margin:0;">Tablero de Clientes y Cartera</h1>
                <div class="page-subtitle">Riesgo comercial, antiguedad de deuda y actividad de clientes por ruta.</div>
            </div>
        </div>

        <form method="GET" class="searchbar">
            <div class="field">
                <label>Desde</label>
                <input type="date" name="fecha_desde" value="{{ $fechaDesde }}">
            </div>
            <div class="field">
                <label>Hasta</label>
                <input type="date" name="fecha_hasta" value="{{ $fechaHasta }}">
            </div>
            <div class="field">
                <label>Ruta</label>
                <select name="ruta_id">
                    <option value="">Todas</option>
                    @foreach($rutas as $ruta)
                        <option value="{{ $ruta->id }}" @selected($rutaId === (int) $ruta->id)>{{ $ruta->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Vendedor</label>
                <select name="vendedor_id">
                    <option value="">Todos</option>
                    @foreach($vendedores as $vendedor)
                        <option value="{{ $vendedor->id }}" @selected($vendedorId === (int) $vendedor->id)>{{ $vendedor->display_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary">Aplicar</button>
                <a class="btn" href="{{ route('reportes.clientes') }}">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="grid grid-4">
        <div class="card summary-card"><span class="help">Clientes activos</span><strong>{{ number_format((int) $resumen['clientes_activos']) }}</strong></div>
        <div class="card summary-card"><span class="help">Clientes con deuda</span><strong>{{ number_format((int) $resumen['clientes_con_deuda']) }}</strong></div>
        <div class="card summary-card"><span class="help">Cartera total</span><strong>Bs {{ number_format((float) $resumen['cartera_total'], 2) }}</strong></div>
        <div class="card summary-card"><span class="help">Efectividad de cobro</span><strong>{{ number_format((float) $resumen['efectividad_cobro'], 2) }}%</strong></div>
    </div>

    <div class="grid grid-4">
        <div class="card aging-card"><span class="help">0 a 7 dias</span><strong>Bs {{ number_format((float) $aging['0_7'], 2) }}</strong></div>
        <div class="card aging-card"><span class="help">8 a 15 dias</span><strong>Bs {{ number_format((float) $aging['8_15'], 2) }}</strong></div>
        <div class="card aging-card"><span class="help">16 a 30 dias</span><strong>Bs {{ number_format((float) $aging['16_30'], 2) }}</strong></div>
        <div class="card aging-card"><span class="help">31+ dias</span><strong>Bs {{ number_format((float) $aging['31_plus'], 2) }}</strong></div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Top deudores</h2><div class="page-subtitle">Clientes que requieren seguimiento comercial y cobranza.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Cliente</th><th>Ruta</th><th>Ventas pend.</th><th>Saldo</th><th>Ult. venta</th></tr></thead>
                    <tbody>
                        @forelse($topDeudores as $fila)
                            <tr>
                                <td>{{ $fila->nombre }}<div class="help">{{ $fila->company_name ?: '-' }}</div></td>
                                <td>{{ $fila->ruta ?: 'Sin ruta' }}</td>
                                <td>{{ number_format((int) $fila->ventas_pendientes) }}</td>
                                <td>Bs {{ number_format((float) $fila->saldo_total, 2) }}</td>
                                <td>{{ $fila->ultima_venta ? \Illuminate\Support\Carbon::parse($fila->ultima_venta)->format('d/m/Y') : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Sin cartera pendiente.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Clientes inactivos</h2><div class="page-subtitle">Activos sin compra reciente.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Cliente</th><th>Ruta</th><th>Ultima venta</th></tr></thead>
                    <tbody>
                        @forelse($clientesInactivos as $fila)
                            <tr>
                                <td>{{ $fila->nombre }}<div class="help">{{ $fila->company_name ?: '-' }}</div></td>
                                <td>{{ $fila->ruta ?: 'Sin ruta' }}</td>
                                <td>{{ $fila->ultima_venta ? \Illuminate\Support\Carbon::parse($fila->ultima_venta)->format('d/m/Y') : 'Sin compras' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin clientes inactivos relevantes.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="page-header"><div><h2 style="margin:0;">Resumen por ruta</h2><div class="page-subtitle">Concentracion comercial y cartera por territorio.</div></div></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ruta</th><th>Clientes</th><th>Venta</th><th>Saldo</th></tr></thead>
                <tbody>
                    @forelse($rutaResumen as $fila)
                        <tr>
                            <td>{{ $fila->ruta ?: 'Sin ruta' }}</td>
                            <td>{{ number_format((int) $fila->clientes) }}</td>
                            <td>Bs {{ number_format((float) $fila->monto_total, 2) }}</td>
                            <td>Bs {{ number_format((float) $fila->saldo_total, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Sin datos para rutas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
