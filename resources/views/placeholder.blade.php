@extends('layouts.app')

@section('content')
<div class="p-6">
    <h1 class="text-xl font-semibold">{{ $controller ?? 'Controller' }}</h1>
    <p>Accion: {{ $action ?? 'index' }}</p>
    @isset($id)
    <p>ID: {{ $id }}</p>
    @endisset
</div>
@endsection
