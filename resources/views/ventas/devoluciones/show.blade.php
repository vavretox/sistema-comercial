@extends('layouts.app')

@section('content')
@php
    $estadoUi = ($devolucion->estado ?? 'activa') === 'anulada'
        ? ['class' => 'badge-danger', 'label' => 'Anulada', 'hint' => 'La reversa de stock, caja y contabilidad ya fue aplicada']
        : ['class' => 'badge-ok', 'label' => 'Activa', 'hint' => 'El impacto operativo y financiero sigue vigente'];
    $tipoUi = ($devolucion->tipo ?? 'devolucion') === 'cambio'
        ? ['class' => 'badge-warn', 'label' => 'Cambio', 'hint' => 'Hubo producto entregado al cliente']
        : ['class' => 'badge-ok-soft', 'label' => 'Devolucion', 'hint' => 'Solo hubo retorno de producto'];
    $devueltos = $devolucion->lineas->where('tipo_linea', 'devuelto')->values();
    $cambios = $devolucion->lineas->where('tipo_linea', 'cambio')->values();
@endphp

<style>
    .devolucion-show-status {
        display:grid;
        grid-template-columns:minmax(220px, 320px) 1fr;
        gap:14px;
        margin-top:12px;
    }
    .devolucion-show-hero {
        padding:16px;
        border:1px solid var(--line);
        border-radius:18px;
        background:linear-gradient(180deg, var(--card-1), var(--card-2));
    }
    .devolucion-show-badge {
        display:inline-flex;
        align-items:center;
        gap:8px;
        padding:8px 12px;
        border-radius:999px;
        font-weight:800;
    }
    .devolucion-show-dot {
        width:10px;
        height:10px;
        border-radius:999px;
        background:currentColor;
        opacity:.85;
    }
    @media (max-width: 900px) {
        .devolucion-show-status {
            grid-template-columns:1fr;
        }
    }
</style>

<div class="card">
    <div class="page-header">
        <div>
            <h1>{{ $devolucion->numero ?: ('Devolucion #' . $devolucion->id) }}</h1>
            <div class="page-subtitle">Operacion asociada a la venta {{ $devolucion->venta?->numero ?? '-' }} con lectura mas clara del impacto.</div>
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

    <div class="devolucion-show-status">
        <div class="devolucion-show-hero">
            <div class="help">Estado actual</div>
            <div style="margin-top:10px;">
                <span class="devolucion-show-badge badge {{ $estadoUi['class'] }}">
                    <span class="devolucion-show-dot"></span>
                    <span>{{ $estadoUi['label'] }}</span>
                </span>
            </div>
            <div class="help" style="margin-top:10px;">{{ $estadoUi['hint'] }}</div>
        </div>
        <div class="grid grid-3">
            <div class="card">
                <div class="help">Tipo de operacion</div>
                <div style="margin-top:6px;"><span class="badge {{ $tipoUi['class'] }}">{{ $tipoUi['label'] }}</span></div>
                <div class="help" style="margin-top:6px;">{{ $tipoUi['hint'] }}</div>
            </div>
            <div class="card">
                <div class="help">Fecha</div>
                <div>{{ optional($devolucion->fecha)->format('Y-m-d') ?: '-' }}</div>
                <div class="help" style="margin-top:6px;">Venta {{ $devolucion->venta?->numero ?? '-' }}</div>
            </div>
            <div class="card">
                <div class="help">Saldo neto</div>
                <div>{{ number_format((float) ($devolucion->saldo ?? 0), 2) }}</div>
                <div class="help" style="margin-top:6px;">Devuelto menos entregado</div>
            </div>
        </div>
    </div>

    @if(($devolucion->estado ?? 'activa') !== 'anulada')
        <div class="flash flash-warning" style="margin-top:12px;">
            Este registro sigue impactando stock, venta, caja y contabilidad. Si lo anulas, el sistema hara la reversa automatica.
        </div>
    @endif

    <div class="grid grid-4" style="margin-top:12px;">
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
        <div class="card">
            <div class="help">Lineas</div>
            <div>{{ $devueltos->count() + $cambios->count() }}</div>
            <div class="help">{{ $devueltos->count() }} devueltas / {{ $cambios->count() }} de cambio</div>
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
