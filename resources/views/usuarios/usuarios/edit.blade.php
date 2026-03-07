@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Editar usuario</h1>
    <form method="POST" action="{{ route('usuarios.update', $usuario) }}" enctype="multipart/form-data" class="stack-14">
        @csrf
        @method('PUT')
        @include('usuarios.usuarios._form')
    </form>
</div>
@endsection

