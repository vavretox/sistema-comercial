@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Editar cliente</h1>
            <div class="page-subtitle">Actualiza los datos comerciales y de ubicacion.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('comercial.clientes.update', $cliente) }}" class="stack-14">
        @csrf
        @method('PUT')
        @include('comercial.clientes._form')
    </form>
</div>
@endsection

