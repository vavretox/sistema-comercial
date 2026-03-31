@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Editar proveedor</h1>
            <div class="page-subtitle">Actualiza la ficha y expande solo los bloques que necesites tocar.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('comercial.proveedores.update', $proveedor) }}" class="stack-14">
        @csrf
        @method('PUT')
        @include('comercial.proveedores._form')
    </form>
</div>
@endsection
