@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1>Configuracion de Distribucion</h1>
            <div class="page-subtitle">Espacio preparado para la configuracion posterior</div>
        </div>
        <a class="btn" href="{{ route('comercial.distribucion.index') }}">Volver</a>
    </div>

    <div class="card">
        <h3 style="margin:0 0 8px;">Pendiente de configurar</h3>
        <div class="help">Aqui agregaremos parametros como zonas, vehiculos, rutas, horarios y reglas de asignacion.</div>
    </div>
</div>
@endsection
