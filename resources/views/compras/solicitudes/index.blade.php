@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .solicitudes-index-table table { min-width: 820px; }
}

.quick-filters {
  display:flex;
  flex-wrap:wrap;
  gap:8px;
  margin-top:12px;
}

.solicitud-state {
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:6px 10px;
  border-radius:999px;
  font-size:12px;
  font-weight:700;
}

.solicitud-state.pendiente { background:#fef3c7; color:#92400e; }
.solicitud-state.aprobado { background:#dcfce7; color:#166534; }
.solicitud-state.rechazado { background:#fee2e2; color:#991b1b; }

.summary-card { padding:14px; }
.summary-card strong { display:block; margin-top:6px; font-size:22px; }
</style>

<div class="stack-14">
  <div class="card">
    <div class="page-header">
      <div>
        <h1>Solicitudes de compra</h1>
        <div class="page-subtitle">Controla necesidades internas de abastecimiento antes de convertirlas en una compra real.</div>
      </div>
      <a class="btn btn-primary" href="{{ route('compras.solicitudes.create') }}">+ Nueva solicitud</a>
    </div>

    <form method="GET" class="searchbar" style="margin:12px 0;">
      <input name="q" value="{{ $q }}" placeholder="Buscar por numero">
      <select name="estado">
        <option value="">Todos los estados</option>
        <option value="pendiente" @selected($estado === 'pendiente')>Pendiente</option>
        <option value="aprobado" @selected($estado === 'aprobado')>Aprobado</option>
        <option value="rechazado" @selected($estado === 'rechazado')>Rechazado</option>
      </select>
      <div class="filter-actions">
        <button class="btn btn-primary">Filtrar</button>
        <a class="btn" href="{{ route('compras.solicitudes.index') }}">Limpiar</a>
      </div>
    </form>

    <div class="quick-filters">
      <a class="btn" href="{{ route('compras.solicitudes.index', ['estado' => 'pendiente']) }}">Pendientes</a>
      <a class="btn" href="{{ route('compras.solicitudes.index', ['estado' => 'aprobado']) }}">Aprobadas</a>
      <a class="btn" href="{{ route('compras.solicitudes.index', ['estado' => 'rechazado']) }}">Rechazadas</a>
    </div>
  </div>

  <div class="grid grid-4">
    <div class="card summary-card"><span class="help">Total</span><strong>{{ number_format($resumen['total']) }}</strong></div>
    <div class="card summary-card"><span class="help">Pendientes</span><strong>{{ number_format($resumen['pendientes']) }}</strong></div>
    <div class="card summary-card"><span class="help">Aprobadas</span><strong>{{ number_format($resumen['aprobadas']) }}</strong></div>
    <div class="card summary-card"><span class="help">Rechazadas</span><strong>{{ number_format($resumen['rechazadas']) }}</strong></div>
  </div>

  <div class="card">
    <strong>Guia rapida</strong>
    <div class="help" style="margin-top:6px;">Revisa aqui lo que todavia necesita aprobacion y entra al detalle cuando quieras validar cantidades o contexto del pedido interno.</div>
  </div>

  <div class="card">
    <div class="table-wrap solicitudes-index-table">
      <table>
        <thead>
          <tr>
            <th>Numero</th>
            <th>Fecha</th>
            <th>Almacen</th>
            <th>Estado</th>
            <th>Creado por</th>
            <th>Acciones</th>
          </tr>
        </thead>
        <tbody>
          @forelse($solicitudes as $sol)
            <tr>
              <td>{{ $sol->numero }}</td>
              <td>{{ optional($sol->created_at)->format('Y-m-d H:i') }}</td>
              <td>{{ $sol->almacen->nombre ?? 'Todos' }}</td>
              <td><span class="solicitud-state {{ $sol->estado }}">{{ ucfirst($sol->estado) }}</span></td>
              <td>{{ $sol->creador->name ?? 'Usuario' }}</td>
              <td>
                <div class="actions">
                  <a class="btn" href="{{ route('compras.solicitudes.show', $sol) }}">Ver</a>
                  @if($sol->estado === 'pendiente')
                    <form method="POST" action="{{ route('compras.solicitudes.aprobar', $sol) }}" style="display:inline;">
                      @csrf
                      <button type="submit" class="btn">Aprobar</button>
                    </form>
                    <form method="POST" action="{{ route('compras.solicitudes.rechazar', $sol) }}" style="display:inline;" onsubmit="return confirm('Rechazar solicitud?');">
                      @csrf
                      <button type="submit" class="btn btn-danger">Rechazar</button>
                    </form>
                    <form method="POST" action="{{ route('compras.solicitudes.destroy', $sol) }}" style="display:inline;" onsubmit="return confirm('Eliminar solicitud?');">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger">Borrar</button>
                    </form>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="6">Sin solicitudes registradas.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="margin-top:12px">{{ $solicitudes->links() }}</div>
  </div>
</div>
@endsection
