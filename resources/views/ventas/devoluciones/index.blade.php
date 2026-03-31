@extends('layouts.app')

@section('content')
<style>
    .devoluciones-index-alerts {
        display:grid;
        grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));
        gap:12px;
        margin:0 0 14px;
    }
    .devoluciones-alert-card {
        padding:16px;
        border:1px solid var(--line);
        border-radius:16px;
        background:linear-gradient(180deg, var(--card-1), var(--card-2));
    }
    .devoluciones-alert-card strong {
        display:block;
        font-size:28px;
        font-weight:800;
        margin-top:6px;
    }
    .devoluciones-chip {
        display:inline-flex;
        align-items:center;
        gap:8px;
        padding:6px 10px;
        border-radius:999px;
        font-weight:700;
    }
    .devoluciones-chip-dot {
        width:9px;
        height:9px;
        border-radius:999px;
        background:currentColor;
        opacity:.85;
    }
</style>
<div class="card">
    <div class="page-header">
        <div>
            <h1>Cambios y devoluciones</h1>
            <div class="page-subtitle">Controla devoluciones parciales, cambios y anulaciones con un contexto mas claro.</div>
        </div>
        <div class="actions">
            <a class="btn btn-primary" href="{{ route('ventas.devoluciones.create') }}">+ Nuevo registro</a>
        </div>
    </div>

    <form method="GET" class="searchbar" style="margin:12px 0">
        <input name="q" value="{{ $q }}" placeholder="Nro devolucion, venta o cliente">
        <input type="date" name="fecha_desde" value="{{ $fechaDesde }}">
        <input type="date" name="fecha_hasta" value="{{ $fechaHasta }}">
        <select name="tipo">
            <option value="">Todos los tipos</option>
            <option value="devolucion" @selected($tipo === 'devolucion')>Devolucion</option>
            <option value="cambio" @selected($tipo === 'cambio')>Cambio</option>
        </select>
        <select name="estado">
            <option value="activa" @selected(($estado ?? 'activa') === 'activa')>Activas</option>
            <option value="anulada" @selected(($estado ?? '') === 'anulada')>Anuladas</option>
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('ventas.devoluciones.index') }}">Limpiar</a>
    </form>

    <div class="devoluciones-index-alerts">
        <div class="devoluciones-alert-card">
            <div class="help">Registros visibles</div>
            <strong>{{ number_format((int) ($resumen['total'] ?? 0), 0, ',', '.') }}</strong>
            <div class="help">Segun tu filtro actual</div>
        </div>
        <div class="devoluciones-alert-card">
            <div class="help">Devoluciones puras</div>
            <strong>{{ number_format((int) ($resumen['devolucion_cantidad'] ?? 0), 0, ',', '.') }}</strong>
            <div class="help">Sin productos de cambio</div>
        </div>
        <div class="devoluciones-alert-card">
            <div class="help">Cambios</div>
            <strong>{{ number_format((int) ($resumen['cambio_cantidad'] ?? 0), 0, ',', '.') }}</strong>
            <div class="help">Con producto entregado</div>
        </div>
        <div class="devoluciones-alert-card">
            <div class="help">Saldo activo neto</div>
            <strong>{{ number_format((float) ($resumen['saldo_total'] ?? 0), 2) }}</strong>
            <div class="help">Solo registros no anulados</div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Numero</th>
                    <th>Fecha</th>
                    <th>Tipo</th>
                    <th>Venta</th>
                    <th>Cliente</th>
                    <th>Almacen</th>
                    <th>Devuelto</th>
                    <th>Entregado</th>
                    <th>Saldo</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($devoluciones as $devolucion)
                    @php
                        $tipoUi = ($devolucion->tipo ?? 'devolucion') === 'cambio'
                            ? ['class' => 'badge-warn', 'text' => 'Cambio']
                            : ['class' => 'badge-ok-soft', 'text' => 'Devolucion'];
                        $estadoUi = ($devolucion->estado ?? 'activa') === 'anulada'
                            ? ['class' => 'badge-danger', 'text' => 'Anulada', 'note' => 'Con reversa aplicada']
                            : ['class' => 'badge-ok', 'text' => 'Activa', 'note' => 'Impacto vigente'];
                    @endphp
                    <tr>
                        <td>{{ $devolucion->numero ?: ('#' . $devolucion->id) }}</td>
                        <td>{{ optional($devolucion->fecha)->format('Y-m-d') }}</td>
                        <td><span class="badge {{ $tipoUi['class'] }}">{{ $tipoUi['text'] }}</span></td>
                        <td>{{ $devolucion->venta?->numero ?? '-' }}</td>
                        <td>{{ $devolucion->venta?->cliente?->nombre ?? '-' }}</td>
                        <td>{{ $devolucion->almacen?->nombre ?? '-' }}</td>
                        <td>{{ number_format((float) ($devolucion->total_devuelto ?? 0), 2) }}</td>
                        <td>{{ number_format((float) ($devolucion->total_entregado ?? 0), 2) }}</td>
                        <td>{{ number_format((float) ($devolucion->saldo ?? 0), 2) }}</td>
                        <td>
                            <div class="devoluciones-chip badge {{ $estadoUi['class'] }}">
                                <span class="devoluciones-chip-dot"></span>
                                <span>{{ $estadoUi['text'] }}</span>
                            </div>
                            <div class="help" style="margin-top:4px;">{{ $estadoUi['note'] }}</div>
                        </td>
                        <td>
                            <a class="btn" href="{{ route('ventas.devoluciones.show', $devolucion) }}">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11">Sin registros</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px">{{ $devoluciones->links() }}</div>
</div>
@endsection
