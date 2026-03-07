@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <h1>Editar producto #{{ $producto->id }}</h1>
        <a href="{{ route('inventario.productos.show', $producto) }}" class="btn">Ver detalle</a>
    </div>

    <form method="POST" action="{{ route('inventario.productos.update', $producto) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('inventario.productos._form')
    </form>
</div>
@endsection
