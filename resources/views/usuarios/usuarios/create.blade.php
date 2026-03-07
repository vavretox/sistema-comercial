@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Nuevo usuario</h1>
    <form method="POST" action="{{ route('usuarios.store') }}" enctype="multipart/form-data" class="stack-14">
        @csrf
        @include('usuarios.usuarios._form')
    </form>
</div>
@endsection

