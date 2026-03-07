@extends('layouts.app')

@section('content')
<style>
@media (max-width: 900px) {
  .proveedores-index-table table { min-width: 720px; }
}
</style>

<div class="card">
  <div class="page-header">
    <h1>Proveedores</h1>
    <a class="btn btn-primary" href="{{ route('compras.proveedores.create') }}">+ Nuevo proveedor</a>
  </div>

  <form method="GET" class="searchbar" style="margin:12px 0">
    <input name="q" value="{{ $q }}" placeholder="Buscar">
    <button class="btn">Buscar</button>
  </form>

  <div class="table-wrap proveedores-index-table">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Nombre</th>
          <th>NIT</th>
          <th>Telefono</th>
          <th>Estado</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        @forelse($proveedores as $proveedor)
          <tr>
            <td>{{ $proveedor->id }}</td>
            <td>{{ $proveedor->nombre }}</td>
            <td>{{ $proveedor->nit }}</td>
            <td>{{ $proveedor->telefono }}</td>
            <td>{{ ucfirst($proveedor->estado) }}</td>
            <td>
              <div class="actions">
                <a class="btn" href="{{ route('compras.proveedores.show', $proveedor) }}">Ver</a>
                <a class="btn" href="{{ route('compras.proveedores.edit', $proveedor) }}">Editar</a>
              </div>
            </td>
          </tr>
        @empty
          <tr><td colspan="6">Sin proveedores</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div style="margin-top:12px">{{ $proveedores->links() }}</div>
</div>
@endsection
