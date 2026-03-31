@extends('layouts.app')

@section('content')
<style>
    .caja-status-card {
        border: 1px solid var(--line);
        border-radius: 16px;
        padding: 14px 16px;
        background: linear-gradient(180deg, rgba(255,255,255,.04), rgba(255,255,255,.02));
    }
    .caja-status-open {
        border-color: rgba(34,197,94,.35);
    }
    .caja-status-closed {
        border-color: rgba(245,158,11,.35);
    }
    .caja-quick-actions {
        display:flex;
        flex-wrap:wrap;
        gap:8px;
        margin-top:10px;
    }
</style>
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Caja y Arqueo</h1>
            <div class="page-subtitle">Control operativo de caja abierta, movimientos manuales y cierre con arqueo.</div>
        </div>
        <div class="actions">
            @if(($isAdmin ?? false))
                <a class="btn" href="{{ route('reportes.caja', array_filter(['caja_id' => $caja->id ?? null])) }}">Reporte caja</a>
            @endif
            @if($caja)
                <a class="btn" href="{{ route('caja.apertura') }}">Nueva apertura</a>
            @else
                <a class="btn btn-primary" href="{{ route('caja.apertura') }}">Abrir caja</a>
            @endif
        </div>
    </div>

    <div class="grid grid-2" style="margin-bottom:14px;">
        <div class="caja-status-card {{ $caja ? 'caja-status-open' : 'caja-status-closed' }}">
            <strong>{{ $caja ? 'Caja abierta' : 'Caja cerrada' }}</strong>
            <div class="help" style="margin-top:6px;">{{ $caja ? 'Ya puedes registrar movimientos, revisar saldo y cerrar con arqueo cuando termines. Si quedo abierta desde ayer, puedes cerrarla hoy sin problema.' : 'La primera cobranza del dia puede abrir la caja automaticamente con saldo inicial cero, o puedes abrirla manualmente antes de empezar.' }}</div>
        </div>
        <div class="caja-status-card">
            <strong>Flujo recomendado</strong>
            <div class="help" style="margin-top:6px;">1. Abrir caja o cobrar para autoapertura. 2. Registrar ingresos o egresos. 3. Revisar saldo y movimientos. 4. Cerrar con arqueo al final del turno o al dia siguiente si hubo un corte.</div>
            <div class="caja-quick-actions">
                @if($caja)
                    <a class="btn" href="#caja-movimiento">Registrar movimiento</a>
                    <a class="btn" href="#caja-arqueo">Cerrar caja</a>
                @else
                    <a class="btn btn-primary" href="{{ route('caja.apertura') }}">Abrir ahora</a>
                @endif
            </div>
        </div>
    </div>

    @if(!$caja)
        <div class="flash flash-warning" style="margin:0 0 14px 0;">
            @if(($isAdmin ?? false) && ($cajasAbiertas->count() ?? 0) > 0)
                No tienes una caja propia abierta, pero hay {{ $cajasAbiertas->count() }} cajas abiertas en el sistema. Puedes verlas abajo.
            @else
                No tienes una caja abierta. Debes abrirla para registrar operaciones.
            @endif
        </div>
    @else
        @if(($isAdmin ?? false))
            <div class="flash flash-success" style="margin:0 0 14px 0;">
                Estas viendo la caja <strong>{{ $caja->nombre }}</strong>{{ $caja->usuario ? ' de ' . ($caja->usuario->display_name ?? $caja->usuario->name ?? '-') : '' }}.
            </div>
        @endif

        @php
            $cajaAbiertaDesdeAyer = $caja->abierta_at && !\Illuminate\Support\Carbon::parse($caja->abierta_at)->isToday();
        @endphp

        @if($cajaAbiertaDesdeAyer)
            <div class="flash flash-warning" style="margin:0 0 14px 0;">
                Esta caja sigue abierta desde el {{ \Illuminate\Support\Carbon::parse($caja->abierta_at)->format('d/m/Y H:i') }}. Puedes seguir operando o cerrarla ahora con arqueo si quedo pendiente por algun contratiempo.
            </div>
        @endif

        <div class="grid grid-4" style="margin-bottom:14px;">
            <div class="card summary-card">
                <span class="help">Caja activa</span>
                <strong>{{ $caja->nombre }}</strong>
                <div class="help">Apertura: {{ optional($caja->abierta_at)->format('d/m/Y H:i') ?: '-' }}</div>
            </div>
            <div class="card summary-card">
                <span class="help">Saldo actual</span>
                <strong>Bs {{ number_format((float) $caja->saldo_actual, 2) }}</strong>
            </div>
            <div class="card summary-card">
                <span class="help">Ingresos</span>
                <strong>Bs {{ number_format((float) $resumen['ingresos'], 2) }}</strong>
            </div>
            <div class="card summary-card">
                <span class="help">Egresos</span>
                <strong>Bs {{ number_format((float) $resumen['egresos'], 2) }}</strong>
                <div class="help">{{ number_format((int) $resumen['movimientos']) }} movimientos</div>
            </div>
        </div>

        <div class="grid grid-2" style="margin-bottom:14px;">
            <div class="card panel-soft" id="caja-movimiento">
                <div class="panel-title">Registrar movimiento</div>
                <div class="help">Usa esta accion para ajustes, ingresos extraordinarios o egresos manuales sin salir de la pantalla.</div>
                <form method="POST" action="{{ route('caja.movimiento') }}" class="stack-14">
                    @csrf
                    @if(($isAdmin ?? false) && $caja)
                        <input type="hidden" name="caja_id" value="{{ $caja->id }}">
                    @endif
                    <div class="grid grid-2">
                        <label class="field">
                            <span>Tipo *</span>
                            <select name="tipo" required>
                                <option value="ingreso" @selected(old('tipo') === 'ingreso')>Ingreso</option>
                                <option value="egreso" @selected(old('tipo') === 'egreso')>Egreso</option>
                            </select>
                        </label>
                        <label class="field">
                            <span>Monto *</span>
                            <input type="number" name="monto" min="0.01" step="0.01" value="{{ old('monto') }}" required>
                        </label>
                    </div>
                    <label class="field">
                        <span>Concepto *</span>
                        <input type="text" name="concepto" value="{{ old('concepto') }}" maxlength="255" placeholder="Ej. retiro para gastos menores, ingreso por ajuste">
                    </label>
                    <div class="actions">
                        <button class="btn btn-primary" type="submit">Guardar movimiento</button>
                    </div>
                </form>
            </div>

            <div class="card panel-soft" id="caja-arqueo">
                <div class="panel-title">Cerrar caja y generar arqueo</div>
                <div class="help">Hazlo solo cuando ya no vayas a seguir operando. El sistema dejara registro del saldo contado contra el saldo sistema.</div>
                <form method="POST" action="{{ route('caja.cerrar') }}" class="stack-14">
                    @csrf
                    @if(($isAdmin ?? false) && $caja)
                        <input type="hidden" name="caja_id" value="{{ $caja->id }}">
                    @endif
                    <label class="field">
                        <span>Saldo sistema</span>
                        <input type="text" value="Bs {{ number_format((float) $caja->saldo_actual, 2) }}" readonly>
                    </label>
                    <label class="field">
                        <span>Saldo fisico contado *</span>
                        <input type="number" name="saldo_fisico" min="0" step="0.01" value="{{ old('saldo_fisico', number_format((float) $caja->saldo_actual, 2, '.', '')) }}" required>
                    </label>
                    <div class="help">Al cerrar, el sistema genera el arqueo y deja la caja en estado cerrada.</div>
                    <div class="actions">
                        <button class="btn btn-primary" type="submit">Cerrar caja</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="grid grid-2" style="margin-bottom:14px;">
            <div class="card panel-soft">
                <div class="panel-title">Ultimos movimientos</div>
                <div class="table-wrap caja-index-table">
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
                                    <td colspan="5">No hay movimientos registrados.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card panel-soft">
                <div class="panel-title">Arqueos recientes</div>
                <div class="stack-12">
                    @forelse($arqueos as $arqueo)
                        @php
                            $diferencia = (float) ($arqueo->diferencia ?? 0);
                            $badge = $diferencia === 0.0 ? 'badge-ok' : ($diferencia > 0 ? 'badge-ok-soft' : 'badge-danger');
                        @endphp
                        <div class="history-item">
                            <div class="row-between">
                                <div>
                                    <strong>{{ optional($arqueo->fecha)->format('d/m/Y') }}</strong>
                                    <div class="help">
                                        Sistema: Bs {{ number_format((float) $arqueo->saldo_sistema, 2) }}
                                        | Fisico: Bs {{ number_format((float) $arqueo->saldo_fisico, 2) }}
                                    </div>
                                </div>
                                <span class="badge {{ $badge }}">
                                    {{ $diferencia === 0.0 ? 'Sin diferencia' : ('Dif. Bs ' . number_format($diferencia, 2)) }}
                                </span>
                            </div>
                            <div class="actions" style="margin-top:10px;">
                                <a class="btn" href="{{ route('caja.arqueo.show', $arqueo) }}">Ver detalle</a>
                            </div>
                        </div>
                    @empty
                        <div class="help">Todavia no hay arqueos registrados.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    @if(($isAdmin ?? false) && ($cajasAbiertas->count() ?? 0) > 0)
        <div class="card panel-soft" style="margin-bottom:14px;">
            <div class="panel-title">Cajas abiertas en el sistema</div>
            <div class="table-wrap caja-index-table">
                <table>
                    <thead>
                        <tr>
                            <th>Caja</th>
                            <th>Responsable</th>
                            <th>Apertura</th>
                            <th>Saldo actual</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($cajasAbiertas as $cajaAbierta)
                            <tr>
                                <td>{{ $cajaAbierta->nombre }}</td>
                                <td>{{ $cajaAbierta->usuario?->display_name ?? $cajaAbierta->usuario?->name ?? 'Sin responsable' }}</td>
                                <td>{{ optional($cajaAbierta->abierta_at)->format('d/m/Y H:i') ?: '-' }}</td>
                                <td>Bs {{ number_format((float) $cajaAbierta->saldo_actual, 2) }}</td>
                                <td>{{ strtoupper((string) $cajaAbierta->estado) }}</td>
                                <td>
                                    <a class="btn" href="{{ route('caja.index', ['caja_id' => $cajaAbierta->id]) }}">Entrar</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card panel-soft">
        <div class="panel-title">Historial de cajas</div>
        <div class="table-wrap caja-index-table">
            <table>
                <thead>
                    <tr>
                        <th>Caja</th>
                        <th>Estado</th>
                        <th>Apertura</th>
                        <th>Cierre</th>
                        <th>Saldo final</th>
                        @if(($isAdmin ?? false))
                            <th>Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($cajasRecientes as $cajaItem)
                        <tr>
                            <td>{{ $cajaItem->nombre }}</td>
                            <td>{{ strtoupper((string) $cajaItem->estado) }}</td>
                            <td>{{ optional($cajaItem->abierta_at)->format('d/m/Y H:i') ?: '-' }}</td>
                            <td>{{ optional($cajaItem->cerrada_at)->format('d/m/Y H:i') ?: '-' }}</td>
                            <td>Bs {{ number_format((float) $cajaItem->saldo_actual, 2) }}</td>
                            @if(($isAdmin ?? false))
                                <td><a class="btn" href="{{ route('caja.index', ['caja_id' => $cajaItem->id]) }}">Ver</a></td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($isAdmin ?? false) ? 6 : 5 }}">No hay cajas registradas.</td>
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
    .history-item {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 12px;
        background: rgba(255,255,255,.02);
    }
    @media (max-width: 900px) {
        .caja-index-table table {
            min-width: 760px;
        }
    }
    @media (max-width: 720px) {
        .summary-card strong {
            font-size: 18px;
        }
        .history-item .row-between {
            align-items: flex-start;
            flex-direction: column;
        }
    }
</style>
@endsection
