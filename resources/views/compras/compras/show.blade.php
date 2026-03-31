@extends('layouts.app')

@section('content')
@php
  $estadoUi = match ($compra->estado) {
    'confirmada' => ['class' => 'badge-ok', 'label' => 'Confirmada', 'hint' => 'Stock y contabilidad ya aplicados'],
    'anulada' => ['class' => 'badge-danger', 'label' => 'Anulada', 'hint' => 'Operacion cerrada y fuera de flujo'],
    default => ['class' => 'badge-warn', 'label' => 'Borrador', 'hint' => 'Todavia puedes revisar y confirmar'],
  };
@endphp

<style>
  .compra-show-status {
    display:grid;
    grid-template-columns:minmax(220px, 320px) 1fr;
    gap:14px;
    margin-top:12px;
  }
  .compra-show-hero {
    padding:16px;
    border:1px solid var(--line);
    border-radius:18px;
    background:linear-gradient(180deg, var(--card-1), var(--card-2));
  }
  .compra-show-badge {
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:8px 12px;
    border-radius:999px;
    font-weight:800;
  }
  .compra-show-dot {
    width:10px;
    height:10px;
    border-radius:999px;
    background:currentColor;
    opacity:.85;
  }
  @media (max-width: 900px) {
    .compra-show-status {
      grid-template-columns:1fr;
    }
  }
</style>

<div class="card">
  <div class="page-header">
    <div>
      <h1>Compra {{ $compra->numero }}</h1>
      <div class="page-subtitle">Contexto operativo claro para confirmar, editar o anular.</div>
    </div>
    <div class="actions">
      <a class="btn" href="{{ route('compras.compras.edit', $compra) }}">Editar</a>
      @if($compra->estado === 'borrador')
        <form method="POST" action="{{ route('compras.compras.confirmar', $compra) }}">
          @csrf
          <button class="btn btn-primary">Confirmar</button>
        </form>
        <form method="POST" action="{{ route('compras.compras.anular', $compra) }}" onsubmit="return confirm('¿Anular compra borrador?');">
          @csrf
          <button class="btn btn-danger">Anular</button>
        </form>
      @elseif($compra->estado === 'confirmada')
        <form method="POST" action="{{ route('compras.compras.anular', $compra) }}" onsubmit="return confirm('¿Anular compra confirmada? Esto revertira stock y contabilidad.');">
          @csrf
          <button class="btn btn-danger">Anular</button>
        </form>
      @endif
      <a class="btn" href="{{ route('compras.compras.index') }}">Volver</a>
    </div>
  </div>

  <div class="compra-show-status">
    <div class="compra-show-hero">
      <div class="help">Estado actual</div>
      <div style="margin-top:10px;">
        <span class="compra-show-badge badge {{ $estadoUi['class'] }}">
          <span class="compra-show-dot"></span>
          <span>{{ $estadoUi['label'] }}</span>
        </span>
      </div>
      <div class="help" style="margin-top:10px;">{{ $estadoUi['hint'] }}</div>
    </div>
    <div class="grid grid-3">
      <div class="card">
        <div class="help">Fecha</div>
        <div>{{ optional($compra->fecha)->format('Y-m-d') ?: '-' }}</div>
        <div class="help" style="margin-top:6px;">Numero {{ $compra->numero }}</div>
      </div>
      <div class="card">
        <div class="help">Total</div>
        <div>Bs {{ number_format((float) $compra->total, 2) }}</div>
        <div class="help" style="margin-top:6px;">Subtotal: Bs {{ number_format((float) $compra->subtotal, 2) }}</div>
      </div>
      <div class="card">
        <div class="help">Observacion</div>
        <div>{{ $compra->observacion ?: 'Sin observacion' }}</div>
      </div>
    </div>
  </div>

  @if($compra->estado === 'confirmada')
    <div class="flash flash-warning" style="margin-top:12px;">
      Si editas esta compra confirmada, el sistema revertira stock y contabilidad antes de guardar cambios.
    </div>
  @elseif($compra->estado === 'borrador')
    <div class="flash flash-warning" style="margin-top:12px;">
      Esta compra aun no ha ingresado stock. Revisa cantidades, costos y vencimientos antes de confirmar.
    </div>
  @endif

  <div class="grid grid-3" style="margin-top:12px;">
    <div class="card">
      <div class="help">Proveedor</div>
      <div>{{ $compra->proveedor->nombre ?? '-' }}</div>
    </div>
    <div class="card">
      <div class="help">Almacen</div>
      <div>{{ $compra->almacen->nombre ?? '-' }}</div>
    </div>
    <div class="card">
      <div class="help">Vencimientos proximos</div>
      <div>{{ (int) ($detallesProximosVencer->count() ?? 0) }}</div>
      <div class="help">Dentro de {{ $diasAlertaVencimiento }} dias</div>
    </div>
  </div>

  @if(($detallesProximosVencer->count() ?? 0) > 0)
    <div class="flash flash-warning" style="margin-top:12px;">
      Hay {{ $detallesProximosVencer->count() }} item(s) con vencimiento dentro de los proximos {{ $diasAlertaVencimiento }} dias.
    </div>
  @endif

  <div class="card" style="margin-top:12px;">
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Producto</th>
            <th>Presentacion</th>
            <th>Cant. presentacion</th>
            <th>Factor</th>
            <th>Unid. base</th>
            <th>Costo unitario</th>
            <th>Vencimiento</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody>
          @foreach($compra->detalles as $d)
            @php $diasVenc = $d->fecha_vencimiento ? now()->startOfDay()->diffInDays($d->fecha_vencimiento->startOfDay(), false) : null; @endphp
            <tr>
              <td>{{ $d->producto->nombre ?? '#' . $d->producto_id }}</td>
              <td>{{ $d->presentacion_nombre ?? $d->presentacion?->nombre ?? ($d->producto?->unidadMedida?->abreviatura ?? 'UND') }}</td>
              <td>{{ number_format((float) ($d->cantidad_presentacion ?? $d->cantidad), 4) }}</td>
              <td>{{ number_format((float) ($d->factor_presentacion ?? 1), 4) }}</td>
              <td>{{ number_format((float) $d->cantidad, 4) }}</td>
              <td>{{ number_format((float) $d->costo_unitario, 4) }}</td>
              <td>
                @if($d->fecha_vencimiento)
                  <div>{{ $d->fecha_vencimiento->format('Y-m-d') }}</div>
                  <div class="help">
                    @if($diasVenc !== null && $diasVenc < 0)
                      <span class="badge badge-danger">Vencido</span>
                    @elseif($diasVenc !== null && $diasVenc <= $diasAlertaVencimiento)
                      <span class="badge badge-warn">Pronto a vencer</span>
                    @else
                      <span class="badge badge-ok-soft">En rango</span>
                    @endif
                  </div>
                @else
                  <span class="help">Sin dato</span>
                @endif
              </td>
              <td>{{ number_format((float) $d->subtotal, 2) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>

  <div class="grid grid-2" style="margin-top:12px;">
    <div class="card">
      <div class="help">Subtotal</div>
      <div>{{ number_format((float) $compra->subtotal, 2) }}</div>
    </div>
    <div class="card">
      <div class="help">Total</div>
      <div>{{ number_format((float) $compra->total, 2) }}</div>
    </div>
  </div>
</div>
@endsection
