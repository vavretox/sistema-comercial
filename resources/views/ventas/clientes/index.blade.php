@extends('layouts.app')
@section('content')
<div class="card"><div class="page-header"><h1>Clientes</h1><a class="btn btn-primary" href="{{ route('ventas.clientes.create') }}">+ Nuevo cliente</a></div>
<form method="GET" class="searchbar" style="margin:12px 0"><input name="q" value="{{ $q }}" placeholder="Buscar"><button class="btn">Buscar</button></form>
<div class="table-wrap"><table><thead><tr><th>ID</th><th>Nombre</th><th>NIT/CI</th><th>Telefono</th><th>Limite credito</th><th></th></tr></thead><tbody>@forelse($clientes as $cliente)<tr><td>{{ $cliente->id }}</td><td>{{ $cliente->nombre }}</td><td>{{ $cliente->nit_ci }}</td><td>{{ $cliente->telefono }}</td><td>{{ number_format((float)$cliente->limite_credito,2) }}</td><td><div class='actions'><a class='btn' href='{{ route('ventas.clientes.show', $cliente) }}'>Ver</a><a class='btn' href='{{ route('ventas.clientes.edit', $cliente) }}'>Editar</a></div></td></tr>@empty<tr><td colspan='6'>Sin clientes</td></tr>@endforelse</tbody></table></div>
<div style="margin-top:12px">{{ $clientes->links() }}</div></div>
@endsection
