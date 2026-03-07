@extends('layouts.app')

@section('content')
<div class="card">
    <div class="row-between" style="margin-bottom: 12px;">
        <h1>Editar almacén</h1>
        <a class="btn" href="{{ route('inventario.almacenes.show', $almacen) }}">Ver</a>
    </div>

    <form method="POST" action="{{ route('inventario.almacenes.update', $almacen) }}">
        @csrf
        @method('PUT')
        @include('inventario.almacenes._form')
    </form>
</div>
@endsection
