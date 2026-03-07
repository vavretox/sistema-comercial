@extends('layouts.app')

@section('content')
<div class="card">
    <div class="row-between" style="margin-bottom: 12px;">
        <h1>{{ $almacen->nombre }}</h1>
        <div class="actions">
            <a class="btn" href="{{ route('inventario.almacenes.edit', $almacen) }}">Editar</a>
            <a class="btn" href="{{ route('inventario.almacenes.index') }}">Volver</a>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card">
            <div class="help">Codigo</div>
            <div>{{ $almacen->codigo }}</div>
        </div>
        <div class="card">
            <div class="help">Estado</div>
            <div>{{ ($almacen->activo ?? true) ? 'ACTIVO' : 'INACTIVO' }}</div>
        </div>
    </div>

    <div class="card" style="margin-top: 12px;">
        <div class="help">Direccion</div>
        <div>{{ $almacen->direccion ?: '-' }}</div>
    </div>
</div>
@endsection
