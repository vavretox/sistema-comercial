@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Nuevo proveedor</h1>
            <div class="page-subtitle">Carga primero lo esencial y deja los datos administrativos como apoyo.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('comercial.proveedores.store') }}" class="stack-14">
        @csrf
        @include('comercial.proveedores._form')
    </form>
</div>
@endsection
