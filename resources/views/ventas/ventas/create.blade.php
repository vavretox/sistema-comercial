@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Nueva venta</h1>
    <form method="POST" action="{{ route('ventas.ventas.store') }}">
        @csrf
        @include('ventas.ventas._form', [
            'submitLabel' => 'Guardar borrador',
            'cancelRoute' => route('ventas.ventas.index'),
        ])
    </form>
</div>
@endsection
