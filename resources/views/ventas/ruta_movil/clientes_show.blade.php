@extends('layouts.app')

@section('content')
<div class="route-mobile-page">
    <div class="card route-mobile-card">
        <div class="route-mobile-hero">
            <div>
                <div class="route-mobile-kicker">Modo vendedor</div>
                <h1 style="margin:0;">{{ $cliente->nombre }}</h1>
                <div class="route-mobile-subtitle">
                    {{ $cliente->tipo_cliente ?? 'MINORISTA' }} | {{ ucfirst($cliente->estado ?? 'activo') }}
                </div>
                <div class="route-route-chip">
                    Ruta: {{ $cliente->ruta_codigo ?: ($cliente->rutaVenta?->codigo ? ($cliente->rutaVenta->codigo . ' - ' . $cliente->rutaVenta->nombre) : 'SIN RUTA') }}
                </div>
            </div>
            <div class="actions route-mobile-actions route-sale-actions">
                <a class="btn route-soft-btn" href="{{ route('ventas.ruta-clientes.edit', $cliente) }}">Editar</a>
                <a class="btn route-soft-btn" href="{{ route('ventas.ruta.index', ['q' => $cliente->nombre]) }}">Volver</a>
            </div>
        </div>

        <div class="route-client-kpis" style="margin-top:0;">
            <div><span>Deuda total</span><strong>Bs {{ number_format((float) ($cliente->deuda_total ?? 0), 2) }}</strong></div>
            <div><span>Deuda ventas</span><strong>Bs {{ number_format((float) ($cliente->deuda_ventas_total ?? 0), 2) }}</strong></div>
            <div><span>Disponible</span><strong>{{ ($cliente->credito_sin_limite ?? false) ? 'Sin limite' : ('Bs ' . number_format((float) ($cliente->credito_disponible ?? 0), 2)) }}</strong></div>
        </div>

        <div class="grid grid-3" style="margin-top:12px;">
            <div class="field"><label>Nombres</label><input value="{{ $cliente->first_name ?: '-' }}" readonly></div>
            <div class="field"><label>Apellidos</label><input value="{{ $cliente->last_name ?: '-' }}" readonly></div>
            <div class="field"><label>Empresa</label><input value="{{ $cliente->company_name ?: '-' }}" readonly></div>
        </div>

        <div class="grid grid-3">
            <div class="field"><label>CI</label><input value="{{ $cliente->ci ?: '-' }}" readonly></div>
            <div class="field"><label>NIT</label><input value="{{ $cliente->nit ?: '-' }}" readonly></div>
            <div class="field"><label>Telefono</label><input value="{{ $cliente->telefono ?: '-' }}" readonly></div>
        </div>

        <div class="grid grid-3">
            <div class="field"><label>Email</label><input value="{{ $cliente->email ?: '-' }}" readonly></div>
            <div class="field"><label>Limite de credito</label><input value="{{ ($cliente->credito_sin_limite ?? false) ? 'Sin limite' : ('Bs ' . number_format((float) ($cliente->limite_credito ?? 0), 2)) }}" readonly></div>
            <div class="field"><label>Deuda manual</label><input value="Bs {{ number_format((float) ($cliente->deuda_manual ?? 0), 2) }}" readonly></div>
        </div>

        <div class="grid grid-3">
            <div class="field"><label>Direccion</label><input value="{{ $cliente->direccion ?: '-' }}" readonly></div>
            <div class="field"><label>GPS Latitud</label><input value="{{ $cliente->gps_lat ?? '-' }}" readonly></div>
            <div class="field"><label>GPS Longitud</label><input value="{{ $cliente->gps_lng ?? '-' }}" readonly></div>
        </div>

        <div class="field">
            <label>Referencia GPS</label>
            <input value="{{ $cliente->gps_referencia ?: '-' }}" readonly>
        </div>

        <div class="actions route-mobile-actions" style="margin-top:12px;">
            <form method="POST" action="{{ route('ventas.ruta.checkin') }}" class="js-ruta-geo-form">
                @csrf
                <input type="hidden" name="cliente_id" value="{{ $cliente->id }}">
                <input type="hidden" name="gps_lat" value="">
                <input type="hidden" name="gps_lng" value="">
                <button class="btn btn-primary" type="submit" @disabled($clienteBloqueadoCredito)>Iniciar venta</button>
            </form>
            <a class="btn route-soft-btn" href="{{ route('ventas.ruta.create', $cliente) }}">Abrir venta directa</a>
            @if(!is_null($cliente->gps_lat) && !is_null($cliente->gps_lng))
                <a class="btn route-soft-btn" target="_blank" href="https://www.google.com/maps?q={{ $cliente->gps_lat }},{{ $cliente->gps_lng }}">Ver mapa</a>
            @endif
        </div>

        @if($clienteBloqueadoCredito)
            <div class="help route-credit-warning" style="margin-top:10px;">No se puede iniciar venta porque el cliente tiene el credito bloqueado.</div>
        @endif

        <div class="route-client-meta-grid" style="margin-top:12px;">
            <div class="route-client-meta-card">
                <span>Ventas recientes</span>
                <strong>{{ $ventasRecientes->count() }}</strong>
                <small>{{ $ventasRecientes->first()?->numero ? 'Ultima: ' . $ventasRecientes->first()->numero : 'Sin ventas de ruta' }}</small>
            </div>
            <div class="route-client-meta-card">
                <span>Cobranzas recientes</span>
                <strong>{{ $cobranzasRecientes->count() }}</strong>
                <small>{{ $cobranzasRecientes->first()?->fecha ? 'Ultima: ' . $cobranzasRecientes->first()->fecha->format('d/m/Y') : 'Sin cobranzas' }}</small>
            </div>
        </div>

        <section class="route-mobile-panel" style="margin-top:12px;">
            <div class="route-mobile-panel-title">Proximas visitas programadas</div>
            <div class="stack-12">
                @forelse($programacionesProximas as $programacion)
                    <article class="card route-client-item" style="padding:12px;">
                        <div class="row-between route-client-row">
                            <div>
                                <strong class="route-client-name">{{ optional($programacion->programado_para)->format('d/m/Y') ?: '-' }}</strong>
                                <div class="help">Hora: {{ $programacion->hora_estimada ?: 'Sin hora' }} | Orden: {{ (int) $programacion->orden }}</div>
                                @if($programacion->notas)
                                    <div class="help">{{ $programacion->notas }}</div>
                                @endif
                            </div>
                            <span class="badge {{
                                $programacion->estado === 'realizada' ? 'badge-ok' :
                                ($programacion->estado === 'en_progreso' ? 'badge-warn' :
                                ($programacion->estado === 'no_realizada' || $programacion->estado === 'omitida' ? 'badge-danger' : 'badge-off'))
                            }}">{{ \App\Models\Ventas\RutaClienteProgramacion::labelsEstados()[$programacion->estado] ?? strtoupper((string) $programacion->estado) }}</span>
                        </div>
                    </article>
                @empty
                    <div class="help">No hay visitas futuras programadas para este cliente.</div>
                @endforelse
            </div>
        </section>

        <section class="route-mobile-panel" style="margin-top:12px;">
            <div class="route-mobile-panel-title">Ultimas ventas en ruta</div>
            <div class="stack-12">
                @forelse($ventasRecientes as $venta)
                    <article class="card route-client-item" style="padding:12px;">
                        <div class="row-between route-client-row">
                            <div>
                                <strong class="route-client-name">{{ $venta->numero }}</strong>
                                <div class="help">Fecha: {{ optional($venta->fecha)->format('d/m/Y') }} | Almacen: {{ $venta->almacen?->nombre ?? '-' }}</div>
                            </div>
                            <span class="badge {{ $venta->estado === 'confirmada' ? 'badge-ok-soft' : 'badge-warn' }}">{{ strtoupper((string) $venta->estado) }}</span>
                        </div>
                        <div class="route-client-kpis" style="margin-top:10px;">
                            <div><span>Total</span><strong>Bs {{ number_format((float) $venta->total, 2) }}</strong></div>
                            <div><span>Cobrado</span><strong>Bs {{ number_format((float) $venta->monto_pagado, 2) }}</strong></div>
                            <div><span>Saldo</span><strong>Bs {{ number_format((float) $venta->saldo, 2) }}</strong></div>
                        </div>
                    </article>
                @empty
                    <div class="help">No hay ventas registradas en ruta para este cliente.</div>
                @endforelse
            </div>
        </section>

        <section class="route-mobile-panel" style="margin-top:12px;">
            <div class="route-mobile-panel-title">Ultimas cobranzas</div>
            <div class="stack-12">
                @forelse($cobranzasRecientes as $cobranza)
                    <article class="card route-client-item" style="padding:12px;">
                        <div class="row-between route-client-row">
                            <div>
                                <strong class="route-client-name">Bs {{ number_format((float) $cobranza->monto, 2) }}</strong>
                                <div class="help">Fecha: {{ optional($cobranza->fecha)->format('d/m/Y') }} | Venta: {{ $cobranza->venta?->numero ?? '-' }}</div>
                            </div>
                            <span class="badge badge-ok-soft">{{ $cobranza->metodo ?: 'COBRO' }}</span>
                        </div>
                    </article>
                @empty
                    <div class="help">No hay cobranzas registradas para este cliente.</div>
                @endforelse
            </div>
        </section>

        <section class="route-mobile-panel" style="margin-top:12px;">
            <div class="route-mobile-panel-title">Historial de visitas</div>
            <div class="stack-12">
                @forelse($visitasRecientes as $visita)
                    <article class="card route-client-item" style="padding:12px;">
                        <div class="row-between route-client-row">
                            <div>
                                <strong class="route-client-name">{{ optional($visita->checkin_at)->format('d/m/Y H:i') ?: '-' }}</strong>
                                <div class="help">
                                    Salida: {{ optional($visita->checkout_at)->format('d/m/Y H:i') ?: 'Pendiente' }}
                                    | Vendedor: {{ $visita->user?->display_name ?? $visita->user?->name ?? '-' }}
                                </div>
                            </div>
                            <span class="badge {{ $visita->checkout_at ? 'badge-ok-soft' : 'badge-warn' }}">{{ $visita->checkout_at ? 'CERRADA' : 'ACTIVA' }}</span>
                        </div>
                    </article>
                @empty
                    <div class="help">No hay visitas guardadas aun. Se registraran cuando apliques la migracion nueva y uses check-in/check-out.</div>
                @endforelse
            </div>
        </section>
    </div>
</div>
@include('ventas.ruta_movil._mobile_theme')
<script>
(() => {
    function bindGeoSubmit(form) {
        if (!form) {
            return;
        }

        form.addEventListener('submit', (event) => {
            if (form.dataset.geoReady === '1') {
                return;
            }

            const latInput = form.querySelector('input[name="gps_lat"]');
            const lngInput = form.querySelector('input[name="gps_lng"]');
            if (!latInput || !lngInput || !navigator.geolocation) {
                return;
            }

            event.preventDefault();
            navigator.geolocation.getCurrentPosition((position) => {
                latInput.value = Number(position.coords.latitude).toFixed(7);
                lngInput.value = Number(position.coords.longitude).toFixed(7);
                form.dataset.geoReady = '1';
                form.requestSubmit();
            }, () => {
                form.dataset.geoReady = '1';
                form.requestSubmit();
            }, {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0
            });
        });
    }

    document.querySelectorAll('.js-ruta-geo-form').forEach(bindGeoSubmit);
})();
</script>
@endsection
