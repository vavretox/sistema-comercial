@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .pedidos-ruta-table table { min-width: 860px; }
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
        <h1 style="margin:0;">Ruta de Pedidos</h1>
        <div class="page-subtitle">{{ $distribuidor->display_name ?? $distribuidor->name }} - seguimiento de pedidos asignados.</div>
      </div>
      <a class="btn" href="{{ route('pedidos.pedidos.index') }}">Todos los pedidos</a>
    </div>

    <form method="GET" class="searchbar" style="margin-top:12px;">
      <input name="q" value="{{ $filtros['q'] }}" placeholder="Buscar por numero o cliente">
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
        <a class="btn" href="{{ route('pedidos.ruta', $distribuidor) }}">Limpiar</a>
      </div>
    </form>

    <div class="quick-filters">
      <a class="btn" href="{{ route('pedidos.ruta', ['distribuidor' => $distribuidor, 'estado' => 'pendiente']) }}">Pendientes</a>
      <a class="btn" href="{{ route('pedidos.ruta', ['distribuidor' => $distribuidor, 'estado' => 'en_ruta']) }}">En ruta</a>
      <a class="btn" href="{{ route('pedidos.ruta', ['distribuidor' => $distribuidor, 'estado' => 'entregado']) }}">Entregados</a>
      <a class="btn" href="{{ route('pedidos.ruta', ['distribuidor' => $distribuidor, 'fecha_desde' => now()->toDateString(), 'fecha_hasta' => now()->toDateString()]) }}">Hoy</a>
    </div>
  </div>

  <div class="grid grid-4">
    <div class="card summary-card"><span class="help">Total pedidos</span><strong>{{ number_format($resumen['total_pedidos']) }}</strong></div>
    <div class="card summary-card"><span class="help">Monto total</span><strong>Bs {{ number_format($resumen['total_monto'], 2) }}</strong></div>
    <div class="card summary-card"><span class="help">En ruta</span><strong>{{ number_format($resumen['en_ruta']) }}</strong></div>
    <div class="card summary-card"><span class="help">Entregados / cobrados</span><strong>{{ number_format($resumen['entregados']) }}</strong></div>
  </div>

  <div class="card">
    <strong>Guia rapida</strong>
    <div class="help" style="margin-top:6px;">Usa esta vista para seguir la carga de un distribuidor y detectar rapido lo que todavia esta pendiente o en ruta.</div>
    <div class="help" style="margin-top:6px;">Pendientes o asignados: {{ number_format($resumen['pendientes']) }}.</div>
  </div>

  <div class="card">
    <div class="table-wrap pedidos-ruta-table">
      <table>
        <thead>
          <tr>
            <th>Numero</th>
            <th>Fecha</th>
            <th>Cliente</th>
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
              <td><span class="pedido-state {{ $pedido->estado }}">{{ ucfirst(str_replace('_', ' ', (string) $pedido->estado)) }}</span></td>
              <td>Bs {{ number_format((float) $pedido->total, 2) }}</td>
              <td><a class="btn" href="{{ route('pedidos.pedidos.show', $pedido) }}">Ver detalle</a></td>
            </tr>
          @empty
            <tr><td colspan="6">No hay pedidos asignados a este distribuidor con los filtros actuales.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:12px;">{{ $pedidos->links() }}</div>
  </div>
</div>

<style>
  .summary-card { padding: 14px; }
  .summary-card strong { display:block; margin-top:6px; font-size:22px; }
</style>
@endsection
