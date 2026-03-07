@extends('layouts.app')

@section('content')
<div class="card">
    <div class="row-between">
        <h1>{{ $proveedor->nombre }}</h1>
        <div class="actions">
            <a class="btn" href="{{ route('comercial.proveedores.edit', $proveedor) }}">Editar</a>
            <a class="btn" href="{{ route('comercial.proveedores.index') }}">Volver</a>
        </div>
    </div>

    <div class="grid grid-3" style="margin-top:12px;">
        <div><strong>NIT:</strong><div>{{ $proveedor->nit ?: '-' }}</div></div>
        <div><strong>Estado:</strong><div>{{ ucfirst($proveedor->estado) }}</div></div>
        <div><strong>Gerente general:</strong><div>{{ $proveedor->gerente_general ?: '-' }}</div></div>
        <div><strong>Razon social:</strong><div>{{ $proveedor->razon_social ?: '-' }}</div></div>
        <div><strong>Ciudad:</strong><div>{{ $proveedor->ciudad ?: '-' }}</div></div>
        <div><strong>Pais:</strong><div>{{ $proveedor->pais ?: '-' }}</div></div>
        <div><strong>Telefono principal:</strong><div>{{ $proveedor->telefono ?: '-' }}</div></div>
        <div><strong>Telefono secundario:</strong><div>{{ $proveedor->telefono_secundario ?: '-' }}</div></div>
        <div><strong>Contacto:</strong><div>{{ $proveedor->contacto ?: '-' }}</div></div>
        <div><strong>Email:</strong><div>{{ $proveedor->email ?: '-' }}</div></div>
        <div><strong>Sitio web:</strong><div>{{ $proveedor->sitio_web ?: '-' }}</div></div>
        <div><strong>Direccion:</strong><div>{{ $proveedor->direccion ?: '-' }}</div></div>
    </div>

    <div style="margin-top:12px;">
        <strong>Observaciones:</strong>
        <div>{{ $proveedor->observaciones ?: '-' }}</div>
    </div>

    <div class="actions" style="margin-top:14px;">
        <form method="POST" action="{{ route('comercial.proveedores.destroy', $proveedor) }}" onsubmit="return confirm('¿Eliminar proveedor?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Eliminar</button>
        </form>
    </div>
</div>
@endsection

