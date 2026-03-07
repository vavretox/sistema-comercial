@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Mapa de Clientes</h1>
            <div class="page-subtitle">Vista GPS de tiendas/locales de clientes.</div>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('comercial.clientes.index', request()->query()) }}">Volver a clientes</a>
        </div>
    </div>

    <form method="GET" class="searchbar" style="margin-bottom:12px;">
        <input name="q" value="{{ $q }}" placeholder="Buscar por nombre, CI, NIT o empresa">
        <select name="tipo_cliente">
            <option value="">Todos los tipos</option>
            <option value="MINORISTA" @selected($tipo === 'MINORISTA')>MINORISTA</option>
            <option value="MAYORISTA" @selected($tipo === 'MAYORISTA')>MAYORISTA</option>
        </select>
        <select name="estado">
            <option value="">Todos los estados</option>
            <option value="activo" @selected($estado === 'activo')>Activo</option>
            <option value="inactivo" @selected($estado === 'inactivo')>Inactivo</option>
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('comercial.clientes.mapa') }}">Limpiar</a>
    </form>

    <div class="grid grid-2" style="align-items:start;">
        <div class="card" style="padding:0; overflow:hidden; min-height:520px;">
            <iframe
                id="map-frame"
                src="https://maps.google.com/maps?q=-16.5000000,-68.1500000&z=12&output=embed"
                style="width:100%;height:520px;border:0;"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
            ></iframe>
        </div>

        <div class="card" style="max-height:520px; overflow:auto;">
            <div class="help" style="margin-bottom:8px;">Total con GPS: {{ $clientes->count() }}</div>
            <div class="stack-12">
                @forelse($clientes as $cliente)
                    @php
                        $riesgo = (string) ($cliente->riesgo_cobranza ?? 'BAJO');
                        $badge = $riesgo === 'ALTO' ? 'badge-danger' : ($riesgo === 'MEDIO' ? 'badge-warn' : 'badge-ok-soft');
                    @endphp
                    <div class="card" style="padding:10px;">
                        <div class="row-between" style="margin-bottom:6px;">
                            <strong>{{ $cliente->nombre }}</strong>
                            <span class="badge {{ $badge }}">{{ $riesgo }}</span>
                        </div>
                        <div class="help">{{ $cliente->company_name ?: 'Sin empresa' }}</div>
                        <div class="help">Tipo: {{ $cliente->tipo_cliente ?? 'MINORISTA' }} | Deuda: Bs {{ number_format((float) ($cliente->deuda_total ?? 0), 2) }}</div>
                        <div class="help">GPS: {{ number_format((float) $cliente->gps_lat, 7) }}, {{ number_format((float) $cliente->gps_lng, 7) }}</div>
                        <div class="actions" style="margin-top:8px;">
                            <button
                                type="button"
                                class="btn btn-focus-map"
                                data-lat="{{ $cliente->gps_lat }}"
                                data-lng="{{ $cliente->gps_lng }}"
                            >Ver en mapa</button>
                            <a class="btn" target="_blank" href="https://www.google.com/maps?q={{ $cliente->gps_lat }},{{ $cliente->gps_lng }}">Abrir Google Maps</a>
                        </div>
                    </div>
                @empty
                    <div class="help">No hay clientes con coordenadas GPS para este filtro.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const frame = document.getElementById('map-frame');
    if (!frame) return;

    document.querySelectorAll('.btn-focus-map').forEach((btn) => {
        btn.addEventListener('click', () => {
            const lat = btn.getAttribute('data-lat');
            const lng = btn.getAttribute('data-lng');
            frame.src = `https://maps.google.com/maps?q=${lat},${lng}&z=16&output=embed`;
        });
    });
})();
</script>
@endsection

