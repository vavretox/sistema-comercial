@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Nuevo proveedor</h1>
    <form method="POST" action="{{ route('comercial.proveedores.store') }}" class="stack-14">
        @csrf
        @include('comercial.proveedores._form')
    </form>
</div>
@endsection

