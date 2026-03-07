@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Nuevo proveedor</h1>
    <form method="POST" action="{{ route('compras.proveedores.store') }}">
        @csrf
        @include('compras.proveedores._form')
    </form>
</div>
@endsection
