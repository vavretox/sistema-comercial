@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Nueva ruta</h1>
            <div class="page-subtitle">Define ruta, vendedor y clientes.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('ventas.rutas.store') }}" class="stack-14">
        @csrf
        @include('ventas.rutas._form')
    </form>
</div>
@endsection

