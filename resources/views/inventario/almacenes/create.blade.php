@extends('layouts.app')
@section('content')<div class='card'><h1>Nuevo almacén</h1><form method='POST' action='{{ route('inventario.almacenes.store') }}'>@csrf @include('inventario.almacenes._form')</form></div>@endsection
