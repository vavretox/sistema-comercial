@extends('layouts.app')

@section('content')
<div class="card">
    <h1>{{ $sourceUser ? 'Duplicar usuario' : 'Nuevo usuario' }}</h1>
    @if($sourceUser)
        <div class="flash flash-warning" style="margin-top:12px;">
            Base tomada de <strong>{{ $sourceUser->display_name }}</strong>. Solo ajusta correo, datos necesarios y guarda.
        </div>
    @endif
    <form method="POST" action="{{ route('usuarios.store') }}" enctype="multipart/form-data" class="stack-14">
        @csrf
        @include('usuarios.usuarios._form')
    </form>
</div>
@endsection
