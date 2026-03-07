@extends('layouts.app')

@section('content')
<div class="card">
    <div class="row-between">
        <h1>{{ $proveedor->nombre }}</h1>
        <div class="actions">
            <a class="btn" href="{{ route('compras.proveedores.edit', $proveedor) }}">Editar</a>
            <a class="btn" href="{{ route('compras.proveedores.index') }}">Volver</a>
        </div>
    </div>

    <div class="grid grid-2" style="margin-top: 14px;">
        <div><strong>NIT:</strong> {{ $proveedor->nit ?: '-' }}</div>
        <div><strong>Telefono:</strong> {{ $proveedor->telefono ?: '-' }}</div>
        <div><strong>Email:</strong> {{ $proveedor->email ?: '-' }}</div>
        <div><strong>Estado:</strong> {{ ucfirst((string) $proveedor->estado) }}</div>
    </div>

    <div style="margin-top: 14px;">
        <strong>Direccion:</strong> {{ $proveedor->direccion ?: '-' }}
    </div>
</div>
@endsection
