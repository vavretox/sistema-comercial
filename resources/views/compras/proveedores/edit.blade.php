@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Editar proveedor</h1>
    <form method="POST" action="{{ route('compras.proveedores.update', $proveedor) }}">
        @csrf
        @method('PUT')
        @include('compras.proveedores._form')
    </form>
</div>
@endsection
