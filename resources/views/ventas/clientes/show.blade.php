@extends('layouts.app')

@section('content')
<div class="card">
    <div class="row-between">
        <h1>{{ $cliente->nombre }}</h1>
        <div class="actions">
            <a class="btn" href="{{ route('ventas.clientes.edit', $cliente) }}">Editar</a>
            <a class="btn" href="{{ route('ventas.clientes.index') }}">Volver</a>
        </div>
    </div>

    <p><strong>NIT/CI:</strong> {{ $cliente->nit_ci ?: '-' }}</p>
    <p><strong>Telefono:</strong> {{ $cliente->telefono ?: '-' }}</p>
    <p><strong>Email:</strong> {{ $cliente->email ?: '-' }}</p>
    <p><strong>Direccion:</strong> {{ $cliente->direccion ?: '-' }}</p>
</div>
@endsection
