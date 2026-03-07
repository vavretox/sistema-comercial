@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .pedidos-ruta-table table { min-width: 860px; }
}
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
  </div>

  <div class="grid grid-4">
    <div class="card summary-card"><span class="help">Total pedidos</span><strong>{{ number_format($resumen['total_pedidos']) }}</strong></div>
    <div class="card summary-card"><span class="help">Monto total</span><strong>Bs {{ number_format($resumen['total_monto'], 2) }}</strong></div>
    <div class="card summary-card"><span class="help">En ruta</span><strong>{{ number_format($resumen['en_ruta']) }}</strong></div>
    <div class="card summary-card"><span class="help">Entregados / cobrados</span><strong>{{ number_format($resumen['entregados']) }}</strong></div>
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
              <td><span class="badge">{{ ucfirst(str_replace('_', ' ', (string) $pedido->estado)) }}</span></td>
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
