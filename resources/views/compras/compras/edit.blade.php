@extends('layouts.app')
@php
  $itemsInicialesCompra = old('items', $compra->detalles->map(function ($d) {
    return [
      'producto_id' => $d->producto_id,
      'presentacion_id' => $d->presentacion_id,
      'cantidad' => (float) ($d->cantidad_presentacion ?? $d->cantidad),
      'costo_unitario' => (float) $d->costo_unitario,
      'fecha_vencimiento' => $d->fecha_vencimiento?->format('Y-m-d'),
    ];
  })->values()->all());
@endphp
@section('content')
<div class="card">
  @include('compras.compras._form', [
    'pageTitle' => 'Editar compra ' . $compra->numero,
    'formAction' => route('compras.compras.update', $compra),
    'httpMethod' => 'PUT',
    'cancelRoute' => route('compras.compras.show', $compra),
    'draftLabel' => 'Guardar cambios',
    'confirmLabel' => 'Guardar y confirmar',
  ])
</div>
@endsection
