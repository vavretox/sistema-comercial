@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .solicitud-show-table table { min-width: 860px; }
}

.solicitud-state {
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:8px 12px;
  border-radius:999px;
  font-size:12px;
  font-weight:700;
}

.solicitud-state.pendiente { background:#fef3c7; color:#92400e; }
.solicitud-state.aprobado { background:#dcfce7; color:#166534; }
.solicitud-state.rechazado { background:#fee2e2; color:#991b1b; }

.summary-card { padding:14px; }
.summary-card strong { display:block; margin-top:6px; font-size:22px; }
.panel-soft { padding:16px; display:grid; gap:14px; }
.panel-title { font-size:15px; font-weight:800; }
</style>

<div class="stack-14">
  <div class="card">
    <div class="page-header">
      <div>
        <h1>Solicitud {{ $solicitud->numero }}</h1>
        <div class="page-subtitle">Revision del requerimiento interno antes de comprar.</div>
        <div style="margin-top:10px;">
          <span class="solicitud-state {{ $solicitud->estado }}">{{ ucfirst($solicitud->estado) }}</span>
        </div>
      </div>
      <div class="actions">
        <a class="btn" href="{{ route('compras.solicitudes.index') }}">Volver</a>
        @if($solicitud->estado === 'pendiente')
          <form method="POST" action="{{ route('compras.solicitudes.aprobar', $solicitud) }}">
            @csrf
            <button class="btn">Aprobar</button>
          </form>
          <form method="POST" action="{{ route('compras.solicitudes.rechazar', $solicitud) }}" onsubmit="return confirm('Rechazar solicitud?');">
            @csrf
            <button class="btn btn-danger">Rechazar</button>
          </form>
        @endif
      </div>
    </div>
  </div>

  <div class="grid grid-4">
    <div class="card summary-card"><span class="help">Almacen</span><strong>{{ $solicitud->almacen->nombre ?? 'Todos' }}</strong></div>
    <div class="card summary-card"><span class="help">Creado por</span><strong>{{ $solicitud->creador->name ?? 'Usuario' }}</strong></div>
    <div class="card summary-card"><span class="help">Fecha</span><strong>{{ optional($solicitud->created_at)->format('d/m/Y H:i') }}</strong></div>
    <div class="card summary-card"><span class="help">Items</span><strong>{{ number_format($solicitud->detalles->count()) }}</strong></div>
  </div>

  <div class="grid grid-2">
    <div class="card panel-soft">
      <div class="panel-title">Contexto</div>
      <div class="help">Desde aqui validas si el faltante realmente necesita compra. Si corresponde, apruebas; si no, rechazas y dejas constancia operativa.</div>
    </div>
    <div class="card panel-soft">
      <div class="panel-title">Observacion general</div>
      <div class="help">{{ $solicitud->observacion ?: 'Sin observacion registrada.' }}</div>
    </div>
  </div>

  <div class="card">
    <div class="page-header">
      <div>
        <h2 style="margin:0;">Detalle solicitado</h2>
        <div class="page-subtitle">Productos, faltante detectado y cantidad sugerida.</div>
      </div>
    </div>

    <div class="table-wrap solicitud-show-table">
      <table>
        <thead>
          <tr>
            <th>Producto</th>
            <th>Stock actual</th>
            <th>Stock minimo</th>
            <th>Cantidad sugerida</th>
            <th>Observacion</th>
          </tr>
        </thead>
        <tbody>
          @forelse($solicitud->detalles as $det)
            <tr>
              <td>{{ $det->producto->nombre ?? '-' }}</td>
              <td>{{ number_format((float) $det->stock_actual, 4) }}</td>
              <td>{{ number_format((float) $det->stock_minimo, 4) }}</td>
              <td>{{ number_format((float) $det->cantidad_sugerida, 4) }}</td>
              <td>{{ $det->observacion }}</td>
            </tr>
          @empty
            <tr><td colspan="5">Sin items.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
</div>
@endsection
