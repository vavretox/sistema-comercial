@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Editar ruta</h1>
            <div class="page-subtitle">Ajusta vendedor asignado y clientes de la ruta.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('ventas.rutas.update', $ruta) }}" class="stack-14">
        @csrf
        @method('PUT')
        @include('ventas.rutas._form')
    </form>
</div>
@endsection

