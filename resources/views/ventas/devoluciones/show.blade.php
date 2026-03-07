@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1>{{ $devolucion->numero ?: ('Devolucion #' . $devolucion->id) }}</h1>
            <div class="page-subtitle">
                {{ ucfirst($devolucion->tipo ?? 'devolucion') }} | Venta {{ $devolucion->venta?->numero ?? '-' }}
            </div>
        </div>
        <div class="actions">
            @if(($devolucion->estado ?? 'activa') !== 'anulada')
                <form method="POST" action="{{ route('ventas.devoluciones.destroy', $devolucion) }}" onsubmit="return confirm('Anular este cambio/devolucion? Se revertiran stock, caja y contabilidad.');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger" type="submit">Anular</button>
                </form>
            @endif
            <a class="btn" href="{{ route('ventas.devoluciones.index') }}">Volver</a>
        </div>
    </div>

    <div class="grid grid-4" style="margin-top:12px;">
        <div class="card">
            <div class="help">Fecha</div>
            <div>{{ optional($devolucion->fecha)->format('Y-m-d') }}</div>
        </div>
        <div class="card">
            <div class="help">Estado</div>
            <div>{{ ucfirst((string) ($devolucion->estado ?? 'activa')) }}</div>
        </div>
        <div class="card">
            <div class="help">Cliente</div>
            <div>{{ $devolucion->venta?->cliente?->nombre ?? '-' }}</div>
        </div>
        <div class="card">
            <div class="help">Almacen</div>
            <div>{{ $devolucion->almacen?->nombre ?? '-' }}</div>
        </div>
        <div class="card">
            <div class="help">Registrado por</div>
            <div>{{ $devolucion->usuario?->display_name ?? $devolucion->usuario?->name ?? '-' }}</div>
        </div>
    </div>

    <div class="card" style="margin-top:12px;">
        <div class="help">Motivo / observacion</div>
        <div>{{ $devolucion->motivo ?: '-' }}</div>
    </div>

    <div class="card" style="margin-top:12px;">
        <strong>Productos devueltos</strong>
        <div class="table-wrap" style="margin-top:10px;">
            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio ref.</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @php($devueltos = $devolucion->lineas->where('tipo_linea', 'devuelto')->values())
                    @forelse($devueltos as $linea)
                        <tr>
                            <td>{{ $linea->producto?->nombre ?? ('#' . $linea->producto_id) }}</td>
                            <td>{{ number_format((float) $linea->cantidad, 4) }}</td>
                            <td>{{ number_format((float) $linea->precio_unitario, 4) }}</td>
                            <td>{{ number_format((float) $linea->subtotal, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Sin lineas de devolucion.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="margin-top:12px;">
        <strong>Productos entregados en cambio</strong>
        <div class="table-wrap" style="margin-top:10px;">
            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio ref.</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @php($cambios = $devolucion->lineas->where('tipo_linea', 'cambio')->values())
                    @forelse($cambios as $linea)
                        <tr>
                            <td>{{ $linea->producto?->nombre ?? ('#' . $linea->producto_id) }}</td>
                            <td>{{ number_format((float) $linea->cantidad, 4) }}</td>
                            <td>{{ number_format((float) $linea->precio_unitario, 4) }}</td>
                            <td>{{ number_format((float) $linea->subtotal, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4">Sin lineas de cambio.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-3" style="margin-top:12px;">
        <div class="card">
            <div class="help">Total devuelto</div>
            <div>{{ number_format((float) ($devolucion->total_devuelto ?? 0), 2) }}</div>
        </div>
        <div class="card">
            <div class="help">Total entregado</div>
            <div>{{ number_format((float) ($devolucion->total_entregado ?? 0), 2) }}</div>
        </div>
        <div class="card">
            <div class="help">Saldo (devuelto - entregado)</div>
            <div>{{ number_format((float) ($devolucion->saldo ?? 0), 2) }}</div>
        </div>
    </div>
</div>
@endsection
