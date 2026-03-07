@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Nuevo cliente</h1>
            <div class="page-subtitle">Completa la ficha comercial del cliente.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('comercial.clientes.store') }}" class="stack-14">
        @csrf
        @include('comercial.clientes._form')
    </form>
</div>
@endsection

