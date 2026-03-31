@extends('layouts.app')

@section('content')
@php
    $estadoUi = match ($venta->estado) {
        'confirmada' => ['class' => 'badge-ok', 'label' => 'Confirmada', 'hint' => 'Stock y contabilidad ya aplicados'],
        'anulada' => ['class' => 'badge-danger', 'label' => 'Anulada', 'hint' => 'Operacion cerrada y fuera de flujo'],
        default => ['class' => 'badge-warn', 'label' => 'Borrador', 'hint' => 'Todavia puedes revisarla antes de confirmar'],
    };
    $tipoUi = $venta->tipo === 'credito'
        ? ['class' => 'badge-warn', 'label' => 'Credito']
        : ['class' => 'badge-ok-soft', 'label' => 'Contado'];
@endphp

<style>
    .venta-show-status {
        display:grid;
        grid-template-columns:minmax(220px, 320px) 1fr;
        gap:14px;
        margin-top:12px;
    }
    .venta-show-hero {
        padding:16px;
        border:1px solid var(--line);
        border-radius:18px;
        background:linear-gradient(180deg, var(--card-1), var(--card-2));
    }
    .venta-show-badge {
        display:inline-flex;
        align-items:center;
        gap:8px;
        padding:8px 12px;
        border-radius:999px;
        font-weight:800;
    }
    .venta-show-dot {
        width:10px;
        height:10px;
        border-radius:999px;
        background:currentColor;
        opacity:.85;
    }
    @media (max-width: 900px) {
        .venta-show-status {
            grid-template-columns:1fr;
        }
    }
</style>

<div class="card">
    <div class="page-header">
        <div>
            <h1>Venta {{ $venta->numero }}</h1>
            <div class="page-subtitle">Estado operativo claro para editar, confirmar o anular sin dudas.</div>
        </div>
        <div class="actions">
            @if($venta->estado !== 'anulada')
                <a class="btn" target="_blank" href="{{ route('ventas.ventas.nota', $venta) }}">Nota de venta</a>
                <a class="btn" href="{{ route('ventas.ventas.edit', $venta) }}">Editar</a>
            @endif
            @if($venta->estado === 'borrador')
                <form method="POST" action="{{ route('ventas.ventas.confirmar', $venta) }}">
                    @csrf
                    <button class="btn btn-primary">Confirmar</button>
                </form>
                <form method="POST" action="{{ route('ventas.ventas.destroy', $venta) }}" onsubmit="return confirm('Eliminar venta borrador?');">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-danger" type="submit">Eliminar</button>
                </form>
            @elseif($venta->estado === 'confirmada')
                <a class="btn" href="{{ route('ventas.devoluciones.create', ['venta_id' => $venta->id]) }}">Cambio/Devolucion</a>
                <form method="POST" action="{{ route('ventas.ventas.anular', $venta) }}" onsubmit="return confirm('Anular venta confirmada? Esto revertira stock y contabilidad.');">
                    @csrf
                    <button class="btn btn-danger">Anular</button>
                </form>
            @endif
            <a class="btn" href="{{ route('ventas.ventas.index') }}">Volver</a>
        </div>
    </div>

    <div class="venta-show-status">
        <div class="venta-show-hero">
            <div class="help">Estado actual</div>
            <div style="margin-top:10px;">
                <span class="venta-show-badge badge {{ $estadoUi['class'] }}">
                    <span class="venta-show-dot"></span>
                    <span>{{ $estadoUi['label'] }}</span>
                </span>
            </div>
            <div class="help" style="margin-top:10px;">{{ $estadoUi['hint'] }}</div>
        </div>
        <div class="grid grid-3">
            <div class="card">
                <div class="help">Tipo de venta</div>
                <div style="margin-top:6px;"><span class="badge {{ $tipoUi['class'] }}">{{ $tipoUi['label'] }}</span></div>
                <div class="help" style="margin-top:6px;">{{ $venta->tipo === 'credito' ? 'Mantiene saldo pendiente por cobrar' : 'Cierra cobro en la misma operacion' }}</div>
            </div>
            <div class="card">
                <div class="help">Fecha</div>
                <div>{{ optional($venta->fecha)->format('Y-m-d') ?: '-' }}</div>
                <div class="help" style="margin-top:6px;">Numero {{ $venta->numero }}</div>
            </div>
            <div class="card">
                <div class="help">Total</div>
                <div>Bs {{ number_format((float) $venta->total, 2) }}</div>
                <div class="help" style="margin-top:6px;">Saldo: Bs {{ number_format((float) $venta->saldo, 2) }}</div>
            </div>
        </div>
    </div>

    @if($venta->estado === 'confirmada')
        <div class="flash flash-warning" style="margin-top:12px;">
            Si editas esta venta confirmada, el sistema revertira stock y contabilidad antes de guardar cambios y la dejara en borrador.
        </div>
    @elseif($venta->estado === 'borrador')
        <div class="flash flash-warning" style="margin-top:12px;">
            Esta venta aun no impacta stock ni contabilidad. Revisa detalles y confirma solo cuando este lista.
        </div>
    @endif

    <div class="grid grid-4" style="margin-top:12px;">
        <div class="card">
            <div class="help">Cliente</div>
            <div>{{ $venta->cliente->nombre ?? '-' }}</div>
        </div>
        <div class="card">
            <div class="help">Vendedor</div>
            <div>{{ $venta->vendedor?->display_name ?? $venta->vendedor?->name ?? '-' }}</div>
            <div class="help">Ruta: {{ $venta->cliente?->rutaVenta?->nombre ?? $venta->cliente?->ruta_codigo ?? '-' }}</div>
        </div>
        <div class="card">
            <div class="help">Almacen</div>
            <div>{{ $venta->almacen->nombre ?? '-' }}</div>
        </div>
        <div class="card">
            <div class="help">Observacion</div>
            <div>{{ $venta->observacion ?: 'Sin observacion' }}</div>
        </div>
    </div>

    <div class="card" style="margin-top:12px;">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Presentacion</th>
                        <th>Cantidad</th>
                        <th>Precio</th>
                        <th>Desc.</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($venta->detalles as $d)
                        <tr>
                            <td>
                                {{ $d->producto->nombre ?? '#' . $d->producto_id }}
                                @if($d->es_bonificacion)
                                    <span class="badge badge-ok-soft">Bonificacion</span>
                                @endif
                            </td>
                            <td>{{ $d->presentacion_nombre ?? $d->presentacion?->nombre ?? ($d->producto?->unidadMedida?->abreviatura ?? 'UND') }}</td>
                            <td>{{ $d->cantidad_presentacion ?? $d->cantidad }}</td>
                            <td>{{ number_format((float) ($d->precio_unitario_presentacion ?? $d->precio_unitario), 4) }}</td>
                            <td>{{ number_format((float) $d->descuento, 2) }}</td>
                            <td>{{ number_format((float) $d->subtotal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid" style="grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-top:12px;">
        <div class="card">
            <div class="help">Subtotal</div>
            <div>{{ number_format((float) $venta->subtotal, 2) }}</div>
        </div>
        <div class="card">
            <div class="help">Descuento</div>
            <div>{{ number_format((float) $venta->descuento, 2) }}</div>
        </div>
        <div class="card">
            <div class="help">Impuesto</div>
            <div>{{ number_format((float) $venta->impuesto, 2) }}</div>
        </div>
        <div class="card">
            <div class="help">Total</div>
            <div>{{ number_format((float) $venta->total, 2) }}</div>
        </div>
    </div>
</div>
@endsection
