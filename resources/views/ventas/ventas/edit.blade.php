@extends('layouts.app')

@section('content')
<div class="card">
    <h1>Editar venta {{ $venta->numero }}</h1>
    @if($venta->estado === 'confirmada')
        <div class="flash flash-warning" style="margin-bottom:12px;">
            Esta venta esta confirmada. Al guardar cambios se revertira stock y contabilidad, y luego quedara en borrador.
        </div>
    @endif
    <form method="POST" action="{{ route('ventas.ventas.update', $venta) }}">
        @csrf
        @method('PUT')
        @include('ventas.ventas._form', [
            'submitLabel' => $venta->estado === 'confirmada' ? 'Guardar cambios y pasar a borrador' : 'Actualizar borrador',
            'cancelRoute' => route('ventas.ventas.show', $venta),
        ])
    </form>
</div>
@endsection
