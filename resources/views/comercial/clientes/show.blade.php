@extends('layouts.app')

@section('content')
<div class="card">
    <div class="row-between" style="margin-bottom:12px;">
        <div>
            <h1 style="margin:0;">{{ $cliente->nombre }}</h1>
            <div class="page-subtitle">{{ $cliente->tipo_cliente ?? 'MINORISTA' }} | {{ ucfirst($cliente->estado ?? 'activo') }}</div>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('comercial.clientes.edit', $cliente) }}">Editar</a>
            <form method="POST" action="{{ route('comercial.clientes.destroy', $cliente) }}" onsubmit="return confirm('¿Eliminar este cliente?');" style="display:inline;">
                @csrf
                @method('DELETE')
                <button class="btn btn-danger" type="submit">Borrar</button>
            </form>
            <a class="btn" href="{{ route('comercial.clientes.index') }}">Volver</a>
        </div>
    </div>

    <div class="grid grid-3">
        <div class="field"><label>Nombres</label><input value="{{ $cliente->first_name ?: '-' }}" readonly></div>
        <div class="field"><label>Apellidos</label><input value="{{ $cliente->last_name ?: '-' }}" readonly></div>
        <div class="field"><label>Empresa</label><input value="{{ $cliente->company_name ?: '-' }}" readonly></div>
    </div>

    <div class="grid grid-3">
        <div class="field"><label>Ruta</label><input value="{{ $cliente->rutaVenta?->codigo ? ($cliente->rutaVenta->codigo . ' - ' . $cliente->rutaVenta->nombre) : '-' }}" readonly></div>
        <div class="field"><label>Codigo de ruta</label><input value="{{ $cliente->ruta_codigo ?: '-' }}" readonly></div>
    </div>

    <div class="grid grid-3">
        <div class="field"><label>CI</label><input value="{{ $cliente->ci ?: '-' }}" readonly></div>
        <div class="field"><label>NIT</label><input value="{{ $cliente->nit ?: '-' }}" readonly></div>
        <div class="field"><label>Telefono</label><input value="{{ $cliente->telefono ?: '-' }}" readonly></div>
    </div>

    <div class="grid grid-3">
        <div class="field"><label>Email</label><input value="{{ $cliente->email ?: '-' }}" readonly></div>
        <div class="field"><label>Limite de credito</label><input value="{{ ($cliente->credito_sin_limite ?? false) ? 'Sin limite' : ('Bs ' . number_format((float) ($cliente->limite_credito ?? 0), 2)) }}" readonly></div>
        <div class="field"><label>Deuda actual</label><input value="Bs {{ number_format((float) ($cliente->deuda_total ?? 0), 2) }}" readonly></div>
    </div>

    <div class="grid grid-3">
        <div class="field"><label>Deuda manual</label><input value="Bs {{ number_format((float) ($cliente->deuda_manual ?? 0), 2) }}" readonly></div>
        <div class="field"><label>Deuda por ventas</label><input value="Bs {{ number_format((float) ($cliente->deuda_ventas_total ?? 0), 2) }}" readonly></div>
        <div class="field"><label>Disponible de credito</label><input value="{{ ($cliente->credito_sin_limite ?? false) ? 'Sin limite' : ('Bs ' . number_format(max(0, (float) ($cliente->limite_credito ?? 0) - (float) ($cliente->deuda_total ?? 0)), 2)) }}" readonly></div>
    </div>

    <div class="grid grid-3">
        <div class="field"><label>Dias de mora</label><input value="{{ (int) ($cliente->dias_mora ?? 0) }}" readonly></div>
        <div class="field"><label>Riesgo de cobranza</label><input value="{{ $cliente->riesgo_cobranza ?? 'BAJO' }}" readonly></div>
        <div class="field"><label>Estado</label><input value="{{ ucfirst($cliente->estado ?? 'activo') }}" readonly></div>
    </div>

    <div class="field">
        <label>Direccion</label>
        <input value="{{ $cliente->direccion ?: '-' }}" readonly>
    </div>

    <div class="grid grid-3">
        <div class="field"><label>GPS Latitud</label><input value="{{ $cliente->gps_lat ?? '-' }}" readonly></div>
        <div class="field"><label>GPS Longitud</label><input value="{{ $cliente->gps_lng ?? '-' }}" readonly></div>
        <div class="field"><label>Referencia GPS</label><input value="{{ $cliente->gps_referencia ?: '-' }}" readonly></div>
    </div>

    @if(!is_null($cliente->gps_lat) && !is_null($cliente->gps_lng))
        <div class="actions" style="margin-top:8px;">
            <a class="btn" target="_blank" href="https://www.google.com/maps?q={{ $cliente->gps_lat }},{{ $cliente->gps_lng }}">
                Ver ubicacion en Google Maps
            </a>
        </div>
    @endif
</div>
@endsection
