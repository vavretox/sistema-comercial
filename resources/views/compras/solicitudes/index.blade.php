@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .solicitudes-index-table table { min-width: 820px; }
}
</style>

<div class="card">
  <div class="page-header">
    <div>
      <h1>Solicitudes de compra</h1>
      <div class="page-subtitle">Solicitudes internas desde almacen / control de stock minimo</div>
    </div>
    <a class="btn btn-primary" href="{{ route('compras.solicitudes.create') }}">+ Nueva solicitud</a>
  </div>

  <form method="GET" class="searchbar" style="margin:12px 0">
    <input name="q" value="{{ $q }}" placeholder="Buscar por numero">
    <select name="estado">
      <option value="">Todos los estados</option>
      <option value="pendiente" @selected($estado === 'pendiente')>Pendiente</option>
      <option value="aprobado" @selected($estado === 'aprobado')>Aprobado</option>
      <option value="rechazado" @selected($estado === 'rechazado')>Rechazado</option>
    </select>
    <button class="btn">Buscar</button>
  </form>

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
            <td>{{ ucfirst($sol->estado) }}</td>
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
                    @csrf @method('DELETE')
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
@endsection
