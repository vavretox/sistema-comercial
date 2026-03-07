@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Nuevo cliente</h1>
    <form method="POST" action="{{ route('ventas.clientes.store') }}">
        @csrf
        @include('ventas.clientes._form')
    </form>
</div>
@endsection
