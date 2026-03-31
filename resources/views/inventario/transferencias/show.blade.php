@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1>Transferencia {{ $transferencia->numero }}</h1>
            <div class="page-subtitle">Detalle del movimiento entre almacenes</div>
        </div>
        <a class="btn" href="{{ route('inventario.transferencias.index') }}">Volver</a>
    </div>

    <div class="grid grid-3" style="margin-bottom:12px;">
        <div class="card"><strong>Fecha</strong><div>{{ optional($transferencia->fecha)->format('Y-m-d') }}</div></div>
        <div class="card"><strong>Origen</strong><div>{{ $transferencia->almacenOrigen?->nombre ?? '-' }}</div></div>
        <div class="card"><strong>Destino</strong><div>{{ $transferencia->almacenDestino?->nombre ?? '-' }}</div></div>
    </div>
    <div class="card" style="margin-bottom:12px;">
        <strong>Descripcion</strong>
        <div>{{ $transferencia->observacion ?: '-' }}</div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Fecha</th>
                    <th>Almacen</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th>Cantidad</th>
                    <th>Stock antes</th>
                    <th>Stock nuevo</th>
                    <th>Observacion</th>
                </tr>
            </thead>
            <tbody>
                @forelse($movimientos as $m)
                    <tr>
                        <td>{{ optional($m->fecha)->format('Y-m-d H:i') }}</td>
                        <td>{{ $m->almacen?->nombre ?? '-' }}</td>
                        <td>{{ $m->producto?->codigo ?? '-' }} - {{ $m->producto?->nombre ?? '-' }}</td>
                        <td>{{ (float) $m->cantidad < 0 ? 'Descuento en origen' : 'Ingreso en destino' }}</td>
                        <td>{{ number_format((float) $m->cantidad, 4) }}</td>
                        <td>{{ number_format((float) $m->stock_anterior, 4) }}</td>
                        <td>{{ number_format((float) $m->stock_nuevo, 4) }}</td>
                        <td>{{ $m->observacion ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8">No hay movimientos kardex para esta transferencia.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

