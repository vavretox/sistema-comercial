@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .almacenes-index-table table { min-width: 760px; }
}
</style>

<div class="card">
  <div class="page-header">
    <div>
      <h1>Almacenes</h1>
      <div class="page-subtitle">Administra almacenes, estados y datos de operacion.</div>
    </div>
    <a class="btn btn-primary" href="{{ route('inventario.almacenes.create') }}">+ Nuevo almacen</a>
  </div>

  <form method="GET" class="searchbar" style="margin:12px 0">
    <input name="q" value="{{ $q }}" placeholder="Buscar">
    <button class="btn">Buscar</button>
  </form>

  <div class="table-wrap almacenes-index-table">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Codigo</th>
          <th>Nombre</th>
          <th>Direccion</th>
          <th>Estado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        @forelse($almacenes as $almacen)
          <tr>
            <td>{{ $almacen->id }}</td>
            <td>{{ $almacen->codigo }}</td>
            <td>{{ $almacen->nombre }}</td>
            <td>{{ $almacen->direccion }}</td>
            <td><span class="badge {{ $almacen->activo ? 'badge-ok' : 'badge-off' }}">{{ $almacen->activo ? 'Activo' : 'Inactivo' }}</span></td>
            <td>
              <div class="actions">
                <a class="btn" href="{{ route('inventario.almacenes.show', $almacen) }}">Ver</a>
                <a class="btn" href="{{ route('inventario.almacenes.edit', $almacen) }}">Editar</a>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6">Sin almacenes</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div style="margin-top:12px">{{ $almacenes->links() }}</div>
</div>
@endsection
