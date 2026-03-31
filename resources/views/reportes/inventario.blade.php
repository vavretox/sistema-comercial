@extends('layouts.app')

@section('content')
<div class="stack-14">
    <div class="card">
        <div class="page-header">
            <div>
                <h1 style="margin:0;">Tablero de Inventario</h1>
                <div class="page-subtitle">Reposicion, inmovilizado, vencimientos y valorizacion por almacen.</div>
            </div>
        </div>

        <form method="GET" class="searchbar">
            <div class="field">
                <label>Almacen</label>
                <select name="almacen_id">
                    <option value="">Todos</option>
                    @foreach($almacenes as $almacen)
                        <option value="{{ $almacen->id }}" @selected($almacenId === (int) $almacen->id)>{{ $almacen->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label>Dias sin movimiento</label>
                <input type="number" name="dias_sin_movimiento" min="15" step="1" value="{{ $diasSinMovimiento }}">
            </div>
            <div class="field">
                <label>Dias por vencer</label>
                <input type="number" name="dias_vencimiento" min="7" step="1" value="{{ $diasVencimiento }}">
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary">Aplicar</button>
                <a class="btn" href="{{ route('reportes.inventario') }}">Limpiar</a>
            </div>
        </form>
    </div>

    <div class="grid grid-4">
        <div class="card summary-card"><span class="help">Codigos con stock</span><strong>{{ number_format((int) $resumen['skus_con_stock']) }}</strong></div>
        <div class="card summary-card"><span class="help">Unidades</span><strong>{{ number_format((float) $resumen['unidades'], 2) }}</strong></div>
        <div class="card summary-card"><span class="help">Valor a costo</span><strong>Bs {{ number_format((float) $resumen['valor_costo'], 2) }}</strong></div>
        <div class="card summary-card"><span class="help">Bajo minimo / Sobre maximo</span><strong>{{ number_format((int) $resumen['bajo_minimo']) }} / {{ number_format((int) $resumen['sobre_maximo']) }}</strong></div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Productos criticos</h2><div class="page-subtitle">Necesitan reposicion o traslado.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Producto</th><th>Almacen</th><th>Stock</th><th>Min</th><th>Max</th></tr></thead>
                    <tbody>
                        @forelse($productosCriticos as $fila)
                            <tr>
                                <td>{{ $fila->producto }}<div class="help">{{ $fila->codigo ?? '-' }}</div></td>
                                <td>{{ $fila->almacen ?: '-' }}</td>
                                <td>{{ number_format((float) $fila->stock_actual, 2) }}</td>
                                <td>{{ number_format((float) $fila->stock_minimo, 2) }}</td>
                                <td>{{ number_format((float) $fila->stock_maximo, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">Sin productos criticos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Proximos a vencer</h2><div class="page-subtitle">Lotes a {{ $diasVencimiento }} dias.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Producto</th><th>Lote</th><th>Almacen</th><th>Vence</th></tr></thead>
                    <tbody>
                        @forelse($proximosVencer as $lote)
                            <tr>
                                <td>{{ $lote->producto?->nombre ?? '-' }}<div class="help">{{ $lote->producto?->codigo ?? '-' }}</div></td>
                                <td>{{ $lote->codigo ?: $lote->id }}</td>
                                <td>{{ $lote->almacen?->nombre ?? '-' }}</td>
                                <td>{{ optional($lote->fecha_vencimiento)->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4">Sin lotes proximos a vencer.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Sin movimiento</h2><div class="page-subtitle">Stock inmovilizado por mas de {{ $diasSinMovimiento }} dias.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Producto</th><th>Stock</th><th>Ultimo movimiento</th></tr></thead>
                    <tbody>
                        @forelse($sinMovimiento as $fila)
                            <tr>
                                <td>{{ $fila->nombre }}<div class="help">{{ $fila->codigo ?? '-' }}</div></td>
                                <td>{{ number_format((float) $fila->stock_total, 2) }}</td>
                                <td>{{ $fila->ultima_fecha ? \Illuminate\Support\Carbon::parse($fila->ultima_fecha)->format('d/m/Y') : 'Sin movimiento' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin productos inmovilizados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="page-header"><div><h2 style="margin:0;">Valor por almacen</h2><div class="page-subtitle">Capital inmovilizado estimado al costo.</div></div></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Almacen</th><th>Unidades</th><th>Valor</th></tr></thead>
                    <tbody>
                        @forelse($valorPorAlmacen as $fila)
                            <tr>
                                <td>{{ $fila->almacen }}</td>
                                <td>{{ number_format((float) $fila->unidades, 2) }}</td>
                                <td>Bs {{ number_format((float) $fila->valor_total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">Sin datos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
