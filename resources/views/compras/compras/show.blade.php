@extends('layouts.app')
@section('content')
<div class="card">
  <div class="page-header">
    <div><h1>Compra {{ $compra->numero }}</h1><div class="page-subtitle">Estado: {{ ucfirst($compra->estado) }}</div></div>
    <div class="actions">
      <a class="btn" href="{{ route('compras.compras.edit', $compra) }}">Editar</a>
      @if($compra->estado === 'borrador')
      <form method="POST" action="{{ route('compras.compras.confirmar', $compra) }}">@csrf <button class="btn btn-primary">Confirmar</button></form>
      <form method="POST" action="{{ route('compras.compras.anular', $compra) }}">@csrf <button class="btn btn-danger">Anular</button></form>
      @elseif($compra->estado === 'confirmada')
      <div class="help">Si editas una compra confirmada, el sistema revertirá stock y contabilidad antes de guardar cambios.</div>
      @endif
      <a class="btn" href="{{ route('compras.compras.index') }}">Volver</a>
    </div>
  </div>
  <div class="grid grid-3" style="margin-top:12px;">
    <div class="card"><div class="help">Proveedor</div><div>{{ $compra->proveedor->nombre ?? '-' }}</div></div>
    <div class="card"><div class="help">Almacén</div><div>{{ $compra->almacen->nombre ?? '-' }}</div></div>
    <div class="card"><div class="help">Fecha</div><div>{{ optional($compra->fecha)->format('Y-m-d') }}</div></div>
  </div>
  @if(($detallesProximosVencer->count() ?? 0) > 0)
  <div class="flash flash-warning" style="margin-top:12px;">
    Hay {{ $detallesProximosVencer->count() }} item(s) con vencimiento dentro de los proximos {{ $diasAlertaVencimiento }} dias.
  </div>
  @endif
  <div class="card" style="margin-top:12px;">
    <div class="table-wrap">
    <table><thead><tr><th>Producto</th><th>Presentacion</th><th>Cant. presentacion</th><th>Factor</th><th>Unid. base</th><th>Costo unit. presentacion</th><th>Costo unit. base</th><th>Vencimiento</th><th>Subtotal</th></tr></thead><tbody>@foreach($compra->detalles as $d)@php $diasVenc = $d->fecha_vencimiento ? now()->startOfDay()->diffInDays($d->fecha_vencimiento->startOfDay(), false) : null; @endphp<tr><td>{{ $d->producto->nombre ?? '#' . $d->producto_id }}</td><td>{{ $d->presentacion_nombre ?? $d->presentacion?->nombre ?? ($d->producto?->unidadMedida?->abreviatura ?? 'UND') }}</td><td>{{ number_format((float) ($d->cantidad_presentacion ?? $d->cantidad), 4) }}</td><td>{{ number_format((float) ($d->factor_presentacion ?? 1), 4) }}</td><td>{{ number_format((float) $d->cantidad, 4) }}</td><td>{{ number_format((float) ($d->costo_unitario_presentacion ?? $d->costo_unitario),4) }}</td><td>{{ number_format((float) $d->costo_unitario,4) }}</td><td>@if($d->fecha_vencimiento)<div>{{ $d->fecha_vencimiento->format('Y-m-d') }}</div><div class="help">@if($diasVenc !== null && $diasVenc < 0)<span class="badge badge-danger">Vencido</span>@elseif($diasVenc !== null && $diasVenc <= $diasAlertaVencimiento)<span class="badge badge-warn">Pronto a vencer</span>@else<span class="badge badge-ok-soft">Controlado</span>@endif</div>@else<span class="help">Sin dato</span>@endif</td><td>{{ number_format((float)$d->subtotal,2) }}</td></tr>@endforeach</tbody></table>
    </div>
  </div>
  <div class="grid grid-2" style="margin-top:12px;"><div class="card"><div class="help">Subtotal</div><div>{{ number_format((float)$compra->subtotal,2) }}</div></div><div class="card"><div class="help">Total</div><div>{{ number_format((float)$compra->total,2) }}</div></div></div>
</div>
@endsection
