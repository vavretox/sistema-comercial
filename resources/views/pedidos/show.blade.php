@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .pedido-show-table table { min-width: 900px; }
}

.pedido-state {
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:8px 12px;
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
        <h1 style="margin:0;">Pedido {{ $pedido->numero }}</h1>
        <div class="page-subtitle">Cliente: {{ $pedido->cliente?->nombre ?? '-' }}</div>
        <div style="margin-top:10px;">
          <span class="pedido-state {{ $pedido->estado }}">{{ ucfirst(str_replace('_', ' ', (string) $pedido->estado)) }}</span>
        </div>
      </div>
      <div class="actions">
        <a class="btn" href="{{ route('pedidos.pedidos.index') }}">Volver</a>
        @if($pedido->distribuidor_id)
          <a class="btn" href="{{ route('pedidos.ruta', $pedido->distribuidor_id) }}">Ver ruta</a>
        @endif
      </div>
    </div>
  </div>

  <div class="grid grid-4">
    <div class="card summary-card"><span class="help">Fecha</span><strong>{{ optional($pedido->fecha)->format('d/m/Y') ?: '-' }}</strong></div>
    <div class="card summary-card"><span class="help">Estado</span><strong>{{ ucfirst(str_replace('_', ' ', (string) $pedido->estado)) }}</strong></div>
    <div class="card summary-card"><span class="help">Items</span><strong>{{ number_format($totalItems, 2) }}</strong></div>
    <div class="card summary-card"><span class="help">Total</span><strong>Bs {{ number_format((float) $pedido->total, 2) }}</strong></div>
  </div>

  <div class="grid grid-2">
    <div class="card panel-soft">
      <div class="panel-title">Lectura operativa</div>
      <div class="help">Desde aqui puedes revisar el estado actual, confirmar quien lo atiende y actualizar el avance del pedido sin perder el contexto del detalle.</div>
    </div>

    <div class="card panel-soft">
      <div class="panel-title">Datos generales</div>
      <div class="stack-12">
        <div class="detail-line"><span>Cliente</span><strong>{{ $pedido->cliente?->nombre ?? '-' }}</strong></div>
        <div class="detail-line"><span>Distribuidor</span><strong>{{ $pedido->distribuidor?->display_name ?? $pedido->distribuidor?->name ?? 'Sin asignar' }}</strong></div>
        <div class="detail-line"><span>Lineas</span><strong>{{ number_format($totalLineas) }}</strong></div>
      </div>
    </div>

    <div class="card panel-soft">
      <div class="panel-title">Cambiar estado</div>
      <form method="POST" action="{{ route('pedidos.estado', $pedido) }}" class="stack-12">
        @csrf
        <label class="field">
          <span>Estado</span>
          <select name="estado" required>
            @foreach(['pendiente', 'asignado', 'en_ruta', 'entregado', 'cobrado', 'anulado'] as $estado)
              <option value="{{ $estado }}" @selected($pedido->estado === $estado)>{{ ucfirst(str_replace('_', ' ', $estado)) }}</option>
            @endforeach
          </select>
        </label>
        <div class="actions">
          <button class="btn btn-primary" type="submit">Actualizar estado</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="page-header">
      <div>
        <h2 style="margin:0;">Detalle del pedido</h2>
        <div class="page-subtitle">Productos, cantidades y subtotales registrados.</div>
      </div>
    </div>

    <div class="table-wrap pedido-show-table">
      <table>
        <thead>
          <tr>
            <th>Producto</th>
            <th>Codigo</th>
            <th>Cantidad</th>
            <th>Precio unitario</th>
            <th>Subtotal</th>
          </tr>
        </thead>
        <tbody>
          @forelse($pedido->detalles as $detalle)
            <tr>
              <td>{{ $detalle->producto?->nombre ?? '-' }}</td>
              <td>{{ $detalle->producto?->codigo ?? '-' }}</td>
              <td>{{ number_format((float) $detalle->cantidad, 2) }}</td>
              <td>Bs {{ number_format((float) $detalle->precio_unitario, 2) }}</td>
              <td>Bs {{ number_format((float) $detalle->subtotal, 2) }}</td>
            </tr>
          @empty
            <tr><td colspan="5">Este pedido no tiene detalle registrado.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>

<style>
  .summary-card { padding: 14px; }
  .summary-card strong { display:block; margin-top:6px; font-size:22px; }
  .panel-soft { padding: 16px; display:grid; gap:14px; }
  .panel-title { font-size: 15px; font-weight: 800; }
  .detail-line {
    display:flex;
    justify-content:space-between;
    gap:12px;
    border-bottom:1px solid var(--line);
    padding-bottom:10px;
  }
  .detail-line:last-child { border-bottom:0; padding-bottom:0; }
</style>
@endsection
