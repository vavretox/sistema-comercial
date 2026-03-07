@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Apertura de Caja</h1>
            <div class="page-subtitle">Abre tu caja con el monto inicial para empezar a registrar ingresos, egresos y arqueos.</div>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('caja.index') }}">Volver a caja</a>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card panel-soft">
            <div class="panel-title">Abrir caja</div>
            <form method="POST" action="{{ route('caja.abrir') }}" class="stack-14">
                @csrf
                <label class="field">
                    <span>Nombre de caja</span>
                    <input type="text" name="nombre" value="{{ old('nombre') }}" placeholder="Ej. Caja mostrador principal">
                </label>
                <label class="field">
                    <span>Monto inicial *</span>
                    <input type="number" name="monto_inicial" min="0" step="0.01" value="{{ old('monto_inicial', '0.00') }}" required>
                </label>
                <div class="help">Si no indicas un nombre, se asigna automaticamente a tu usuario.</div>
                <div class="actions">
                    <button class="btn btn-primary" type="submit">Abrir caja</button>
                </div>
            </form>
        </div>

        <div class="card panel-soft">
            <div class="panel-title">Ultimos arqueos</div>
            <div class="stack-12">
                @forelse($arqueosRecientes as $arqueo)
                    @php
                        $diferencia = (float) ($arqueo->diferencia ?? 0);
                        $badge = $diferencia === 0.0 ? 'badge-ok' : ($diferencia > 0 ? 'badge-ok-soft' : 'badge-danger');
                    @endphp
                    <div class="history-item">
                        <div class="row-between">
                            <div>
                                <strong>{{ optional($arqueo->fecha)->format('d/m/Y') }}</strong>
                                <div class="help">
                                    {{ $arqueo->caja?->nombre ?? 'Caja' }}
                                    | Sistema: Bs {{ number_format((float) $arqueo->saldo_sistema, 2) }}
                                    | Fisico: Bs {{ number_format((float) $arqueo->saldo_fisico, 2) }}
                                </div>
                            </div>
                            <span class="badge {{ $badge }}">
                                {{ $diferencia === 0.0 ? 'Sin diferencia' : ('Dif. Bs ' . number_format($diferencia, 2)) }}
                            </span>
                        </div>
                        <div class="actions" style="margin-top:10px;">
                            <a class="btn" href="{{ route('caja.arqueo.show', $arqueo) }}">Ver arqueo</a>
                        </div>
                    </div>
                @empty
                    <div class="help">Todavia no hay arqueos registrados para tu caja.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<style>
    .panel-soft {
        padding: 16px;
        display: grid;
        gap: 14px;
    }
    .panel-title {
        font-size: 15px;
        font-weight: 800;
    }
    .history-item {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 12px;
        background: rgba(255,255,255,.02);
    }
    @media (max-width: 720px) {
        .history-item .row-between {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
@endsection
