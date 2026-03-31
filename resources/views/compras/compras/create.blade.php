@extends('layouts.app')
@php
  $itemsInicialesCompra = old('items', []);
  $compra = $compra ?? null;
@endphp
@section('content')
<div class="card">
  @include('compras.compras._form', [
    'pageTitle' => 'Nueva compra',
    'formAction' => route('compras.compras.store'),
    'cancelRoute' => route('compras.compras.index'),
    'draftLabel' => 'Guardar borrador',
    'confirmLabel' => 'Guardar y confirmar',
  ])
</div>
@endsection
