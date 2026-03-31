@extends('layouts.app')

@section('content')
<div class="mobile-sale-shell">
    <div class="mobile-sale-topbar">
        <a class="btn" href="{{ route('ventas.ruta.index') }}">Volver</a>
        @if($venta->estado === 'borrador')
            <a class="btn btn-primary" href="{{ route('ventas.ruta.ventas.edit', $venta) }}">Modificar</a>
        @endif
        @if($venta->estado === 'confirmada' && (float) ($venta->saldo ?? 0) > 0)
            <a class="btn btn-primary" href="{{ route('ventas.ruta.cobranzas.show', $venta) }}">Cobrar</a>
        @endif
    </div>

    <section class="mobile-hero">
        <div>
            <div class="mobile-kicker">Venta de ruta</div>
            <h1>{{ $venta->numero }}</h1>
            <div class="mobile-subtitle">
                {{ $venta->cliente?->nombre ?? '-' }} | {{ optional($venta->fecha)->format('d/m/Y') }}
            </div>
        </div>
        <div class="mobile-pills">
            <span class="badge {{ $venta->estado === 'confirmada' ? ((float) ($venta->saldo ?? 0) > 0 ? 'badge-warn' : 'badge-ok') : ($venta->estado === 'anulada' ? 'badge-danger' : 'badge-off') }}">
                {{ strtoupper((string) $venta->estado) }}
            </span>
            <span class="badge badge-ok-soft">Total Bs {{ number_format((float) $venta->total, 2) }}</span>
        </div>
    </section>

    <section class="mobile-card">
        <div class="mobile-card-title">Resumen</div>
        <div class="mobile-summary-grid">
            <div><span>Cliente</span><strong>{{ $venta->cliente?->nombre ?? '-' }}</strong></div>
            <div><span>Almacen</span><strong>{{ $venta->almacen?->nombre ?? '-' }}</strong></div>
            <div><span>Tipo</span><strong>{{ strtoupper((string) $venta->tipo) }}</strong></div>
            @if($venta->tipo === 'contado')
                <div><span>Metodo de pago</span><strong>{{ strtoupper((string) ($venta->metodo_pago ?: 'EFECTIVO')) }}</strong></div>
                <div><span>Cuenta de cobro</span><strong>{{ $venta->cuentaCobro?->nombre ?? 'No aplica' }}</strong></div>
            @endif
            <div><span>Cobrado</span><strong>Bs {{ number_format((float) $venta->monto_pagado, 2) }}</strong></div>
            <div><span>Saldo</span><strong>Bs {{ number_format((float) $venta->saldo, 2) }}</strong></div>
            <div><span>Descuento</span><strong>Bs {{ number_format((float) $venta->descuento, 2) }}</strong></div>
        </div>
    </section>

    <section class="mobile-card">
        <div class="mobile-card-title">Detalle</div>
        <div class="mobile-items">
            @foreach($venta->detalles as $detalle)
                <article class="mobile-item-card">
                    <div class="mobile-item-head">
                        <div>
                            <strong>{{ $detalle->producto?->nombre ?? ('#' . $detalle->producto_id) }}</strong>
                            <div class="help">Codigo: {{ $detalle->producto?->codigo ?? '-' }}</div>
                            <div class="help">Presentacion: {{ $detalle->presentacion_nombre ?? $detalle->presentacion?->nombre ?? ($detalle->producto?->unidadMedida?->abreviatura ?? 'UND') }}</div>
                            @if($detalle->es_bonificacion)
                                <div class="help">Bonificacion</div>
                            @endif
                        </div>
                        <strong>Bs {{ number_format((float) $detalle->subtotal, 2) }}</strong>
                    </div>
                    <div class="mobile-item-grid">
                        <label class="field">
                            <span>Cantidad</span>
                            <input value="{{ number_format((float) ($detalle->cantidad_presentacion ?? $detalle->cantidad), 4, '.', '') }}" readonly>
                        </label>
                        <label class="field">
                            <span>Precio</span>
                            <input value="{{ number_format((float) ($detalle->precio_unitario_presentacion ?? $detalle->precio_unitario), 4, '.', '') }}" readonly>
                        </label>
                        <label class="field">
                            <span>Descuento</span>
                            <input value="{{ number_format((float) $detalle->descuento, 2, '.', '') }}" readonly>
                        </label>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
</div>

<style>
    .mobile-sale-shell { max-width: 860px; margin: 0 auto; display: grid; gap: 14px; }
    .mobile-sale-topbar { display: flex; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
    .mobile-hero {
        background: linear-gradient(135deg, #0f172a, #0f766e);
        color: #f8fafc;
        border-radius: 18px;
        padding: 18px;
        display: grid;
        gap: 12px;
        box-shadow: var(--shadow);
    }
    .mobile-kicker { font-size: 12px; letter-spacing: .12em; text-transform: uppercase; opacity: .82; font-weight: 800; }
    .mobile-hero h1 { margin: 0; font-size: clamp(26px, 5vw, 34px); line-height: 1.05; }
    .mobile-subtitle { opacity: .9; font-size: 14px; }
    .mobile-pills { display: flex; gap: 8px; flex-wrap: wrap; }
    .mobile-card {
        background: linear-gradient(180deg, var(--card-1), var(--card-2));
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 14px;
        display: grid;
        gap: 12px;
    }
    .mobile-card-title { font-size: 15px; font-weight: 800; }
    .mobile-summary-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .mobile-summary-grid > div,
    .mobile-item-card {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 12px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 6px;
    }
    .mobile-summary-grid span { color: var(--muted); font-size: 12px; }
    .mobile-summary-grid strong { font-size: 18px; }
    .mobile-items { display: grid; gap: 10px; }
    .mobile-item-head { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .mobile-item-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    @media (max-width: 900px) {
        .mobile-summary-grid,
        .mobile-item-grid { grid-template-columns: 1fr; }
        .mobile-hero { padding: 16px; }
        .mobile-card { padding: 12px; }
        .mobile-item-head { align-items: flex-start; }
    }
</style>
@endsection
