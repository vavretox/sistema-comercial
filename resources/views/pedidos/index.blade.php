@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .pedidos-index-table table { min-width: 980px; }
}

.quick-filters {
  display:flex;
  flex-wrap:wrap;
  gap:8px;
  margin-top:12px;
}

.pedido-state {
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:6px 10px;
  border-radius:999px;
  font-size:12px;
  font-weight:700;
}

.pedido-state.pendiente { background:#fef3c7; color:#92400e; }
.pedido-state.asignado { background:#dbeafe; color:#1d4ed8; }
.pedido-state.en_ruta { background:#ede9fe; color:#6d28d9; }
.pedido-state.entregado { background:#dcfce7; color:#166534; }
.pedido-state.cobrado { background:#ccfbf1; color:#0f766e; }
.pedido-state.anulado { background:#fee2e2; color:#991b1b; }
</style>

<div class="stack-14">
  <div class="card">
    <div class="page-header">
      <div>
        <h1 style="margin:0;">Pedidos</h1>
        <div class="page-subtitle">Seguimiento operativo de pedidos, asignacion y estados de entrega.</div>
      </div>
      <a class="btn" href="{{ route('pedidos.pedidos.create') }}">Vista de preparacion</a>
    </div>

    <form method="GET" class="searchbar" style="margin-top:12px;">
      <input name="q" value="{{ $filtros['q'] }}" placeholder="Buscar por numero, cliente o distribuidor">
      <select name="estado">
        <option value="">Todos los estados</option>
        @foreach(['pendiente', 'asignado', 'en_ruta', 'entregado', 'cobrado', 'anulado'] as $estado)
          <option value="{{ $estado }}" @selected($filtros['estado'] === $estado)>{{ ucfirst(str_replace('_', ' ', $estado)) }}</option>
        @endforeach
      </select>
      <div class="field"><label>Desde</label><input type="date" name="fecha_desde" value="{{ $filtros['fecha_desde'] }}"></div>
      <div class="field"><label>Hasta</label><input type="date" name="fecha_hasta" value="{{ $filtros['fecha_hasta'] }}"></div>
      <div class="filter-actions">
        <button class="btn btn-primary">Filtrar</button>
        <a class="btn" href="{{ route('pedidos.pedidos.index') }}">Limpiar</a>
      </div>
    </form>

    <div class="quick-filters">
      <a class="btn" href="{{ route('pedidos.pedidos.index', ['fecha_desde' => now()->toDateString(), 'fecha_hasta' => now()->toDateString()]) }}">Hoy</a>
      <a class="btn" href="{{ route('pedidos.pedidos.index', ['estado' => 'pendiente']) }}">Pendientes</a>
      <a class="btn" href="{{ route('pedidos.pedidos.index', ['estado' => 'en_ruta']) }}">En ruta</a>
      <a class="btn" href="{{ route('pedidos.pedidos.index', ['estado' => 'cobrado']) }}">Cobrados</a>
    </div>
  </div>

  <div class="grid grid-4">
    <div class="card summary-card"><span class="help">Total pedidos</span><strong>{{ number_format($resumen['total_pedidos']) }}</strong></div>
    <div class="card summary-card"><span class="help">Monto total</span><strong>Bs {{ number_format($resumen['total_monto'], 2) }}</strong></div>
    <div class="card summary-card"><span class="help">Pendientes / ruta</span><strong>{{ number_format($resumen['pendientes']) }}</strong></div>
    <div class="card summary-card"><span class="help">Entregados / cobrados</span><strong>{{ number_format($resumen['cerrados']) }}</strong></div>
  </div>

  <div class="grid grid-2">
    <div class="card">
      <strong>Guia rapida</strong>
      <div class="help" style="margin-top:6px;">Usa esta pantalla para ver carga operativa, detectar pedidos pendientes y entrar al detalle para cambiar estado.</div>
    </div>
    <div class="card">
      <strong>Atencion hoy</strong>
      <div class="help" style="margin-top:6px;">Pedidos de hoy: {{ number_format($resumen['hoy']) }}. Pedidos asignados o en ruta: {{ number_format($resumen['asignados']) }}.</div>
    </div>
  </div>

  <div class="grid grid-2">
    <div class="card">
      <div class="page-header">
        <div>
          <h2 style="margin:0;">Listado</h2>
          <div class="page-subtitle">Pedidos encontrados con los filtros actuales.</div>
        </div>
      </div>

      <div class="table-wrap pedidos-index-table">
        <table>
          <thead>
            <tr>
              <th>Numero</th>
              <th>Fecha</th>
              <th>Cliente</th>
              <th>Distribuidor</th>
              <th>Estado</th>
              <th>Total</th>
              <th>Acciones</th>
            </tr>
          </thead>
          <tbody>
            @forelse($pedidos as $pedido)
              <tr>
                <td>{{ $pedido->numero }}</td>
                <td>{{ optional($pedido->fecha)->format('Y-m-d') }}</td>
                <td>{{ $pedido->cliente?->nombre ?? '-' }}</td>
                <td>{{ $pedido->distribuidor?->display_name ?? $pedido->distribuidor?->name ?? 'Sin asignar' }}</td>
                <td>
                  <span class="pedido-state {{ $pedido->estado }}">
                    {{ ucfirst(str_replace('_', ' ', (string) $pedido->estado)) }}
                  </span>
                </td>
                <td>Bs {{ number_format((float) $pedido->total, 2) }}</td>
                <td>
                  <div class="actions">
                    <a class="btn" href="{{ route('pedidos.pedidos.show', $pedido) }}">Ver detalle</a>
                    @if($pedido->distribuidor_id)
                      <a class="btn" href="{{ route('pedidos.ruta', $pedido->distribuidor_id) }}">Ver ruta</a>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr><td colspan="7">No hay pedidos registrados con esos filtros.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div style="margin-top:12px;">{{ $pedidos->links() }}</div>
    </div>

    <div class="card">
      <div class="page-header">
        <div>
          <h2 style="margin:0;">Resumen por estado</h2>
          <div class="page-subtitle">Lectura rapida de la carga operativa actual.</div>
        </div>
      </div>

      <div class="stack-12">
        @forelse($porEstado as $fila)
          <div class="history-item">
            <div class="row-between">
              <div>
                <strong>{{ ucfirst(str_replace('_', ' ', (string) $fila->estado)) }}</strong>
                <div class="help">{{ number_format((int) $fila->cantidad) }} pedidos</div>
              </div>
              <strong>Bs {{ number_format((float) $fila->monto, 2) }}</strong>
            </div>
          </div>
        @empty
          <div class="help">No hay datos para resumir en el rango actual.</div>
        @endforelse
      </div>
    </div>
  </div>
</div>

<style>
  .summary-card { padding: 14px; }
  .summary-card strong { display:block; margin-top:6px; font-size:22px; }
  .history-item {
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 12px;
    background: rgba(255,255,255,.02);
  }
</style>
@endsection
