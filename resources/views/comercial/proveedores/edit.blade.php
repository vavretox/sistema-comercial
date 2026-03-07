@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Editar proveedor</h1>
    <form method="POST" action="{{ route('comercial.proveedores.update', $proveedor) }}" class="stack-14">
        @csrf
        @method('PUT')
        @include('comercial.proveedores._form')
    </form>
</div>
@endsection

