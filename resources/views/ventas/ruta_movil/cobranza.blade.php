@extends('layouts.app')

@section('content')
<div class="mobile-sale-shell">
    <div class="mobile-sale-topbar">
        <a class="btn" href="{{ route('ventas.ruta.ventas.show', $venta) }}">Volver</a>
    </div>

    <section class="mobile-hero">
        <div>
            <div class="mobile-kicker">Cobranza en ruta</div>
            <h1>{{ $venta->numero }}</h1>
            <div class="mobile-subtitle">
                {{ $venta->cliente?->nombre ?? '-' }} | {{ optional($venta->fecha)->format('d/m/Y') }}
            </div>
        </div>
        <div class="mobile-pills">
            <span class="badge badge-ok-soft">Cobrado Bs {{ number_format((float) $venta->monto_pagado, 2) }}</span>
            <span class="badge badge-warn">Saldo Bs {{ number_format((float) $venta->saldo, 2) }}</span>
        </div>
    </section>

    <section class="mobile-card">
        <div class="mobile-card-title">Registrar cobro</div>
        @if(session('latest_cobranza_id'))
            <div class="mobile-print-banner">
                <div>
                    <strong>Recibo listo para imprimir</strong>
                    <div class="help">El cobro se registró correctamente y ya puedes sacar el recibo.</div>
                </div>
                <a class="btn btn-primary" target="_blank" href="{{ route('ventas.ruta.cobranzas.recibo', [$venta, session('latest_cobranza_id')]) }}">Imprimir recibo</a>
            </div>
        @endif
        @if((float) $venta->saldo > 0)
            <form method="POST" action="{{ route('ventas.ruta.cobranzas.store', $venta) }}" class="mobile-sale-form">
                @csrf
                <div class="mobile-grid">
                    <label class="field">
                        <span>Fecha *</span>
                        <input type="date" name="fecha" value="{{ now()->toDateString() }}" required>
                    </label>
                    <label class="field">
                        <span>Monto pagado por cliente *</span>
                        <input type="number" name="monto" min="0.01" step="0.01" value="{{ number_format((float) $venta->saldo, 2, '.', '') }}" required>
                    </label>
                </div>
                <div class="mobile-grid">
                    <label class="field">
                        <span>Metodo</span>
                        <select name="metodo" data-role="metodo-cobro">
                            <option value="">Seleccione</option>
                            <option value="EFECTIVO">EFECTIVO</option>
                            <option value="TRANSFERENCIA">TRANSFERENCIA</option>
                            <option value="QR">QR</option>
                            <option value="DEPOSITO">DEPOSITO</option>
                        </select>
                    </label>
                    <label class="field" data-role="cuenta-cobro-wrap" style="display:none;">
                        <span>Cuenta destino *</span>
                        <select name="cuenta_cobro_id" data-role="cuenta-cobro-select">
                            <option value="">Seleccione cuenta</option>
                            @foreach($cuentasCobro as $cuentaCobro)
                                <option value="{{ $cuentaCobro->id }}">{{ $cuentaCobro->nombre }}{{ $cuentaCobro->detalle ? ' | ' . $cuentaCobro->detalle : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <div class="mobile-grid">
                    <div class="field">
                        <span>Acciones rapidas</span>
                        <div class="mobile-submit-grid" style="margin-top:8px;">
                            <button class="btn mobile-draft-btn" type="button" id="btn-half-cobro">Cobrar 50%</button>
                            <button class="btn btn-primary" type="button" id="btn-full-cobro">Cobrar total</button>
                        </div>
                    </div>
                </div>
                <label class="field">
                    <span>Observacion</span>
                    <input type="text" name="observacion" placeholder="Ej. pago parcial, pago total, efectivo">
                </label>

                <div class="mobile-sticky-actions">
                    <div class="mobile-submit-grid">
                        <a class="btn mobile-draft-btn" href="{{ route('ventas.ruta.ventas.show', $venta) }}">Cancelar</a>
                        <button class="btn btn-primary mobile-submit-btn" type="submit">Registrar cobranza</button>
                    </div>
                </div>
            </form>
        @else
            <div class="mobile-paid-banner">
                <strong>Venta pagada por completo</strong>
                <div class="help">Esta venta ya no tiene saldo pendiente. El formulario de cobranza quedó deshabilitado.</div>
            </div>
        @endif
    </section>

    <section class="mobile-card">
        <div class="mobile-card-title">Historial</div>
        <div class="mobile-items">
            @forelse($venta->cobranzas as $cobranza)
                <article class="mobile-item-card">
                    <div class="mobile-item-head">
                        <div>
                            <strong>{{ optional($cobranza->fecha)->format('d/m/Y') }}</strong>
                            <div class="help">{{ $cobranza->metodo ?: 'Sin metodo' }} | Cuenta: {{ $cobranza->cuentaCobro?->nombre ?? '-' }}</div>
                        </div>
                        <strong>Bs {{ number_format((float) $cobranza->monto, 2) }}</strong>
                    </div>
                    <div class="help">{{ $cobranza->observacion ?: 'Sin observacion.' }}</div>
                    <div class="mobile-item-actions">
                        <a class="btn route-soft-btn" target="_blank" href="{{ route('ventas.ruta.cobranzas.recibo', [$venta, $cobranza]) }}">Imprimir recibo</a>
                    </div>
                </article>
            @empty
                <div class="mobile-empty">Todavia no hay cobranzas registradas para esta venta.</div>
            @endforelse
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
    .mobile-sale-form { display: grid; gap: 14px; }
    .mobile-card {
        background: linear-gradient(180deg, var(--card-1), var(--card-2));
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 14px;
        display: grid;
        gap: 12px;
    }
    .mobile-card-title { font-size: 15px; font-weight: 800; }
    .mobile-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    .mobile-submit-grid { display: grid; grid-template-columns: 1fr 1.3fr; gap: 10px; }
    .mobile-draft-btn {
        min-height: 52px;
        justify-content: center;
        font-size: 15px;
        font-weight: 800;
        border-radius: 14px;
        background: linear-gradient(135deg, #dbeafe, #bfdbfe);
        color: #1e3a8a;
        border-color: #93c5fd;
    }
    .mobile-submit-btn {
        min-height: 52px;
        justify-content: center;
        font-size: 16px;
        font-weight: 800;
        border-radius: 14px;
    }
    .mobile-sticky-actions { position: sticky; bottom: 10px; z-index: 8; padding-top: 2px; }
    .mobile-items { display: grid; gap: 10px; }
    .mobile-print-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 14px;
        border: 1px solid #99f6e4;
        background: linear-gradient(135deg, rgba(20,184,166,.14), rgba(45,212,191,.08));
        border-radius: 14px;
    }
    .mobile-paid-banner {
        padding: 14px;
        border: 1px solid #86efac;
        background: linear-gradient(135deg, rgba(34,197,94,.12), rgba(134,239,172,.08));
        border-radius: 14px;
        display: grid;
        gap: 4px;
    }
    .mobile-item-card {
        border: 1px solid var(--line);
        border-radius: 12px;
        padding: 12px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 6px;
    }
    .mobile-item-head { display:flex; align-items:center; justify-content:space-between; gap:10px; }
    .mobile-item-actions { display: flex; justify-content: flex-end; }
    .mobile-empty {
        color: var(--muted);
        font-size: 14px;
        border: 1px dashed var(--line);
        border-radius: 12px;
        padding: 16px;
        text-align: center;
    }
    @media (max-width: 900px) {
        .mobile-grid,
        .mobile-submit-grid { grid-template-columns: 1fr; }
        .mobile-hero { padding: 16px; }
        .mobile-card { padding: 12px; }
        .mobile-item-head { align-items: flex-start; }
        .mobile-print-banner { align-items: flex-start; flex-direction: column; }
    }
</style>

<script>
(() => {
    const saldo = {{ number_format((float) $venta->saldo, 2, '.', '') }};
    const inputMonto = document.querySelector('input[name="monto"]');
    document.getElementById('btn-full-cobro')?.addEventListener('click', () => {
        if (inputMonto) inputMonto.value = saldo.toFixed(2);
    });
    document.getElementById('btn-half-cobro')?.addEventListener('click', () => {
        if (inputMonto) inputMonto.value = (saldo / 2).toFixed(2);
    });

    const metodo = document.querySelector('[data-role="metodo-cobro"]');
    const cuentaWrap = document.querySelector('[data-role="cuenta-cobro-wrap"]');
    const cuentaSelect = document.querySelector('[data-role="cuenta-cobro-select"]');
    const syncCuenta = () => {
        if (!metodo || !cuentaWrap || !cuentaSelect) return;
        const metodoValue = (metodo.value || '').toUpperCase();
        const requiereCuenta = ['QR', 'TRANSFERENCIA', 'DEPOSITO'].includes(metodoValue);
        cuentaWrap.style.display = requiereCuenta ? '' : 'none';
        cuentaSelect.required = requiereCuenta;
        if (!requiereCuenta) {
            cuentaSelect.value = '';
        }
    };
    metodo?.addEventListener('change', syncCuenta);
    syncCuenta();
})();
</script>
@endsection
