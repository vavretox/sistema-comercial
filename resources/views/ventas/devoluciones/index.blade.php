@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1>Cambios y devoluciones</h1>
            <div class="page-subtitle">Registro de devoluciones parciales y cambios de productos</div>
        </div>
        <div class="actions">
            <a class="btn btn-primary" href="{{ route('ventas.devoluciones.create') }}">+ Nuevo registro</a>
        </div>
    </div>

    <form method="GET" class="searchbar" style="margin:12px 0">
        <input name="q" value="{{ $q }}" placeholder="Nro devolucion, venta o cliente">
        <input type="date" name="fecha_desde" value="{{ $fechaDesde }}">
        <input type="date" name="fecha_hasta" value="{{ $fechaHasta }}">
        <select name="tipo">
            <option value="">Todos los tipos</option>
            <option value="devolucion" @selected($tipo === 'devolucion')>Devolucion</option>
            <option value="cambio" @selected($tipo === 'cambio')>Cambio</option>
        </select>
        <select name="estado">
            <option value="activa" @selected(($estado ?? 'activa') === 'activa')>Activas</option>
            <option value="anulada" @selected(($estado ?? '') === 'anulada')>Anuladas</option>
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('ventas.devoluciones.index') }}">Limpiar</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Numero</th>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Venta</th>
                    <th>Cliente</th>
                    <th>Almacen</th>
                    <th>Devuelto</th>
                    <th>Entregado</th>
                    <th>Saldo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($devoluciones as $devolucion)
                    <tr>
                        <td>{{ $devolucion->numero ?: ('#' . $devolucion->id) }}</td>
                        <td>{{ optional($devolucion->fecha)->format('Y-m-d') }}</td>
                        <td>{{ ucfirst($devolucion->tipo ?? 'devolucion') }}</td>
                        <td>{{ $devolucion->venta?->numero ?? '-' }}</td>
                        <td>{{ $devolucion->venta?->cliente?->nombre ?? '-' }}</td>
                        <td>{{ $devolucion->almacen?->nombre ?? '-' }}</td>
                        <td>{{ number_format((float) ($devolucion->total_devuelto ?? 0), 2) }}</td>
                        <td>{{ number_format((float) ($devolucion->total_entregado ?? 0), 2) }}</td>
                        <td>{{ number_format((float) ($devolucion->saldo ?? 0), 2) }}</td>
                        <td>{{ ucfirst((string) ($devolucion->estado ?? 'activa')) }}</td>
                        <td>
                            <a class="btn" href="{{ route('ventas.devoluciones.show', $devolucion) }}">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11">Sin registros</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px">{{ $devoluciones->links() }}</div>
</div>
@endsection
