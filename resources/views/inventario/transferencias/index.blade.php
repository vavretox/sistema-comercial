@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .transferencias-index-table table { min-width: 1160px; }
}

.quick-filters {
  display:flex;
  flex-wrap:wrap;
  gap:8px;
  margin:12px 0 0;
}

.transfer-state {
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:6px 10px;
  border-radius:999px;
  font-size:12px;
  font-weight:700;
}

.transfer-state.borrador { background:#fef3c7; color:#92400e; }
.transfer-state.confirmada { background:#dcfce7; color:#166534; }
.transfer-state.anulada { background:#fee2e2; color:#991b1b; }

.summary-card { padding:14px; }
.summary-card strong { display:block; margin-top:6px; font-size:22px; }
</style>

<div class="stack-14">
<div class="card">
    <div class="page-header">
        <div>
            <h1>Transferencias</h1>
            <div class="page-subtitle">Mueve stock entre almacenes con contexto claro de origen, destino y estado.</div>
        </div>
        <a class="btn btn-primary" href="{{ route('inventario.transferencias.create') }}">+ Nueva transferencia</a>
    </div>

    <form method="GET" class="searchbar" style="margin-bottom:14px;">
        <input type="text" name="q" value="{{ $q }}" placeholder="Buscar por numero u observacion">
        <select name="almacen_id">
            <option value="0">Todos los almacenes</option>
            @foreach($almacenes as $almacen)
                <option value="{{ $almacen->id }}" @selected((string) $almacenId === (string) $almacen->id)>{{ $almacen->nombre }}</option>
            @endforeach
        </select>
        <select name="estado">
            <option value="">Todos los estados</option>
            <option value="borrador" @selected($estado === 'borrador')>Borrador</option>
            <option value="confirmada" @selected($estado === 'confirmada')>Confirmada</option>
            <option value="anulada" @selected($estado === 'anulada')>Anulada</option>
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('inventario.transferencias.index') }}">Limpiar</a>
    </form>

    <div class="quick-filters">
        <a class="btn" href="{{ route('inventario.transferencias.index', ['estado' => 'confirmada']) }}">Confirmadas</a>
        <a class="btn" href="{{ route('inventario.transferencias.index', ['estado' => 'borrador']) }}">Borradores</a>
        <a class="btn" href="{{ route('inventario.transferencias.index', ['estado' => 'anulada']) }}">Anuladas</a>
    </div>
</div>

<div class="grid grid-4">
    <div class="card summary-card"><span class="help">Total</span><strong>{{ number_format($resumen['total']) }}</strong></div>
    <div class="card summary-card"><span class="help">Borrador</span><strong>{{ number_format($resumen['borrador']) }}</strong></div>
    <div class="card summary-card"><span class="help">Confirmada</span><strong>{{ number_format($resumen['confirmada']) }}</strong></div>
    <div class="card summary-card"><span class="help">Anulada</span><strong>{{ number_format($resumen['anulada']) }}</strong></div>
</div>

<div class="card">
    <strong>Guia rapida</strong>
    <div class="help" style="margin-top:6px;">Usa el listado para revisar el estado y entrar al detalle cuando necesites ver el movimiento exacto en kardex. Para registrar una nueva, solo piensa en tres pasos: origen, destino y cantidad.</div>
</div>

<div class="card">
    <div class="table-wrap transferencias-index-table">
        <table>
            <thead>
                <tr>
                    <th>Numero</th>
                    <th>Fecha</th>
                    <th>Origen</th>
                    <th>Destino</th>
                    <th>Estado</th>
                    <th>Descripcion</th>
                    <th>Detalle de movimiento</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($transferencias as $t)
                    @php $rows = $movs[$t->id] ?? collect(); @endphp
                    <tr>
                        <td>{{ $t->numero }}</td>
                        <td>{{ optional($t->fecha)->format('Y-m-d') }}</td>
                        <td>{{ $t->almacenOrigen?->nombre ?? '-' }}</td>
                        <td>{{ $t->almacenDestino?->nombre ?? '-' }}</td>
                        <td><span class="transfer-state {{ $t->estado }}">{{ ucfirst($t->estado) }}</span></td>
                        <td>{{ $t->observacion ?: '-' }}</td>
                        <td>
                            @if($rows->isEmpty())
                                <span class="help">Sin kardex</span>
                            @else
                                <strong>{{ $rows->count() }} movimientos</strong>
                                <div class="help" style="margin-top:4px;">
                                    {{ $rows->take(2)->map(fn ($m) => ($m->producto?->codigo ?? '-') . ' ' . number_format(abs((float) $m->cantidad), 4))->implode(' | ') }}
                                    @if($rows->count() > 2)
                                        | + {{ $rows->count() - 2 }} mas
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td><a class="btn" href="{{ route('inventario.transferencias.show', $t) }}">Ver</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8">No hay transferencias registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px;">{{ $transferencias->links() }}</div>
</div>
</div>
@endsection

