@extends('layouts.app')

@section('content')
<div class="route-mobile-page">
    <div class="card route-mobile-card">
        <div class="route-mobile-hero">
            <div>
                <div class="route-mobile-kicker">Modo vendedor</div>
                <h1 style="margin:0;">Editar Cliente en Ruta</h1>
                <div class="route-mobile-subtitle">Actualiza la ficha del cliente sin salir del flujo movil.</div>
                @if(!$isAdmin)
                    <div class="route-route-chip">
                        Ruta: {{ $rutaVendedor?->codigo ? ($rutaVendedor->codigo . ' - ' . $rutaVendedor->nombre) : 'SIN RUTA ASIGNADA' }}
                    </div>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('ventas.ruta-clientes.update', $cliente) }}" class="stack-14">
            @csrf
            @method('PUT')
            @include('ventas.ruta_movil._cliente_form', [
                'submitLabel' => 'Guardar cambios',
                'cancelRoute' => route('ventas.ruta-clientes.show', $cliente),
                'mostrarIndicadores' => true,
                'showSaveAndSell' => false,
            ])
        </form>
    </div>
</div>
@include('ventas.ruta_movil._mobile_theme')
@endsection
