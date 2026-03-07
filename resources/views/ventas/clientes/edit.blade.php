@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Editar cliente</h1>
    <form method="POST" action="{{ route('ventas.clientes.update', $cliente) }}">
        @csrf
        @method('PUT')
        @include('ventas.clientes._form')
    </form>
</div>
@endsection
