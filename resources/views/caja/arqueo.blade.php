@extends('layouts.app')

@section('content')
@php
    $diferencia = (float) ($arqueo->diferencia ?? 0);
    $badge = $diferencia === 0.0 ? 'badge-ok' : ($diferencia > 0 ? 'badge-ok-soft' : 'badge-danger');
@endphp

<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Detalle de Arqueo</h1>
            <div class="page-subtitle">Revision final del cierre de caja y movimientos incluidos en la jornada.</div>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('caja.index') }}">Volver a caja</a>
        </div>
    </div>

    <div class="grid grid-4" style="margin-bottom:14px;">
        <div class="card summary-card">
            <span class="help">Caja</span>
            <strong>{{ $caja?->nombre ?? '-' }}</strong>
            <div class="help">{{ $caja?->usuario?->display_name ?? $caja?->usuario?->name ?? '-' }}</div>
        </div>
        <div class="card summary-card">
            <span class="help">Saldo sistema</span>
            <strong>Bs {{ number_format((float) $arqueo->saldo_sistema, 2) }}</strong>
        </div>
        <div class="card summary-card">
            <span class="help">Saldo fisico</span>
            <strong>Bs {{ number_format((float) $arqueo->saldo_fisico, 2) }}</strong>
        </div>
        <div class="card summary-card">
            <span class="help">Diferencia</span>
            <strong><span class="badge {{ $badge }}">{{ number_format($diferencia, 2) }}</span></strong>
            <div class="help">Fecha: {{ optional($arqueo->fecha)->format('d/m/Y') }}</div>
        </div>
    </div>

    <div class="grid grid-2" style="margin-bottom:14px;">
        <div class="card panel-soft">
            <div class="panel-title">Resumen de cierre</div>
            <div class="stack-12">
                <div class="detail-line"><span>Apertura</span><strong>{{ optional($caja?->abierta_at)->format('d/m/Y H:i') ?: '-' }}</strong></div>
                <div class="detail-line"><span>Cierre</span><strong>{{ optional($caja?->cerrada_at)->format('d/m/Y H:i') ?: '-' }}</strong></div>
                <div class="detail-line"><span>Registrado por</span><strong>{{ $arqueo->creador?->display_name ?? $arqueo->creador?->name ?? '-' }}</strong></div>
                <div class="detail-line"><span>Total movimientos</span><strong>{{ number_format($movimientos->count()) }}</strong></div>
            </div>
        </div>

        <div class="card panel-soft">
            <div class="panel-title">Lectura rapida</div>
            <div class="help">
                @if($diferencia === 0.0)
                    El arqueo cerro sin diferencias entre el sistema y el efectivo contado.
                @elseif($diferencia > 0)
                    El saldo fisico es mayor que el saldo del sistema por Bs {{ number_format($diferencia, 2) }}.
                @else
                    El saldo fisico es menor que el saldo del sistema por Bs {{ number_format(abs($diferencia), 2) }}.
                @endif
            </div>
        </div>
    </div>

    <div class="card panel-soft">
        <div class="panel-title">Movimientos de la caja</div>
        <div class="table-wrap caja-arqueo-table">
            <table>
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th>Tipo</th>
                        <th>Monto</th>
                        <th>Concepto</th>
                        <th>Usuario</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($movimientos as $movimiento)
                        <tr>
                            <td>{{ optional($movimiento->created_at)->format('d/m/Y H:i') }}</td>
                            <td>{{ strtoupper((string) $movimiento->tipo) }}</td>
                            <td>Bs {{ number_format((float) $movimiento->monto, 2) }}</td>
                            <td>{{ $movimiento->concepto }}</td>
                            <td>{{ $movimiento->creador?->display_name ?? $movimiento->creador?->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">No hay movimientos vinculados a esta caja.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .summary-card {
        padding: 14px;
    }
    .summary-card strong {
        display: block;
        margin-top: 6px;
        font-size: 22px;
    }
    .panel-soft {
        padding: 16px;
        display: grid;
        gap: 14px;
    }
    .panel-title {
        font-size: 15px;
        font-weight: 800;
    }
    .detail-line {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        border-bottom: 1px solid var(--line);
        padding-bottom: 10px;
    }
    .detail-line:last-child {
        border-bottom: 0;
        padding-bottom: 0;
    }
    @media (max-width: 900px) {
        .caja-arqueo-table table {
            min-width: 760px;
        }
    }
    @media (max-width: 720px) {
        .summary-card strong {
            font-size: 18px;
        }
        .detail-line {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
@endsection
