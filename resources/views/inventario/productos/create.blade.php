@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <h1>Nuevo producto</h1>
        <a href="{{ route('inventario.productos.index') }}" class="btn">Volver</a>
    </div>

    <form method="POST" action="{{ route('inventario.productos.store') }}" enctype="multipart/form-data">
        @csrf
        @include('inventario.productos._form')
    </form>
</div>
@endsection
