@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .transferencias-index-table table { min-width: 1160px; }
}
</style>

<div class="card">
    <div class="page-header">
        <div>
            <h1>Transferencias</h1>
            <div class="page-subtitle">Movimientos de productos entre almacenes</div>
        </div>
        <a class="btn btn-primary" href="{{ route('inventario.transferencias.create') }}">+ Nueva transferencia</a>
    </div>

    <form method="GET" class="searchbar" style="margin-bottom:14px;">
        <input type="text" name="q" value="{{ $q }}" placeholder="Buscar por numero u observacion">
        <select name="almacen_id">
            <option value="0">Todos los almacenes</option>
            @foreach($almacenes as $almacen)
                <option value="{{ $almacen->id }}" @selected((string) $almacenId === (string) $almacen->id)>{{ $almacen->nombre }}</option>
            @endforeach
        </select>
        <select name="estado">
            <option value="">Todos los estados</option>
            <option value="borrador" @selected($estado === 'borrador')>Borrador</option>
            <option value="confirmada" @selected($estado === 'confirmada')>Confirmada</option>
            <option value="anulada" @selected($estado === 'anulada')>Anulada</option>
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('inventario.transferencias.index') }}">Limpiar</a>
    </form>

    <div class="table-wrap transferencias-index-table">
        <table>
            <thead>
                <tr>
                    <th>Numero</th>
                    <th>Fecha</th>
                    <th>Origen</th>
                    <th>Destino</th>
                    <th>Estado</th>
                    <th>Descripcion</th>
                    <th>Detalle de movimiento</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transferencias as $t)
                    @php $rows = $movs[$t->id] ?? collect(); @endphp
                    <tr>
                        <td>{{ $t->numero }}</td>
                        <td>{{ optional($t->fecha)->format('Y-m-d') }}</td>
                        <td>{{ $t->almacenOrigen?->nombre ?? '-' }}</td>
                        <td>{{ $t->almacenDestino?->nombre ?? '-' }}</td>
                        <td>{{ ucfirst($t->estado) }}</td>
                        <td>{{ $t->observacion ?: '-' }}</td>
                        <td>
                            @if($rows->isEmpty())
                                <span class="help">Sin kardex</span>
                            @else
                                @foreach($rows as $m)
                                    <div>
                                        {{ $m->producto?->sku ?? '-' }} - {{ $m->producto?->nombre ?? '-' }}
                                        | {{ $m->almacen?->nombre ?? '-' }}
                                        | {{ (float) $m->cantidad < 0 ? 'Descuento' : 'Ingreso' }}
                                        {{ number_format(abs((float) $m->cantidad), 4) }}
                                    </div>
                                @endforeach
                            @endif
                        </td>
                        <td><a class="btn" href="{{ route('inventario.transferencias.show', $t) }}">Ver</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8">No hay transferencias registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px;">{{ $transferencias->links() }}</div>
</div>
@endsection
