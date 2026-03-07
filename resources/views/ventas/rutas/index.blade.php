@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1 style="margin:0;">Rutas de Venta</h1>
            <div class="page-subtitle">Cada ruta agrupa clientes y se asigna a un vendedor.</div>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('ventas.ruta-planificacion.index') }}">Planificacion</a>
            <a class="btn btn-primary" href="{{ route('ventas.rutas.create') }}">+ Nueva ruta</a>
        </div>
    </div>

    <form method="GET" class="searchbar" style="margin-bottom:12px;">
        <input name="q" value="{{ $q }}" placeholder="Buscar por codigo o nombre de ruta">
        <button class="btn">Buscar</button>
        <a class="btn" href="{{ route('ventas.rutas.index') }}">Limpiar</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Codigo</th>
                    <th>Ruta</th>
                    <th>Vendedor</th>
                    <th>Clientes</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rutas as $ruta)
                    <tr>
                        <td>{{ $ruta->codigo }}</td>
                        <td>{{ $ruta->nombre }}</td>
                        <td>{{ $ruta->vendedor?->display_name ?? $ruta->vendedor?->name ?? '-' }}</td>
                        <td>{{ $ruta->clientes->count() }}</td>
                        <td><span class="badge {{ $ruta->activo ? 'badge-ok' : 'badge-off' }}">{{ $ruta->activo ? 'Activa' : 'Inactiva' }}</span></td>
                        <td>
                            <div class="actions">
                                <a class="btn" href="{{ route('ventas.rutas.show', $ruta) }}">Ver</a>
                                <a class="btn" href="{{ route('ventas.rutas.edit', $ruta) }}">Editar</a>
                                <form method="POST" action="{{ route('ventas.rutas.destroy', $ruta) }}" onsubmit="return confirm('¿Eliminar esta ruta?');" style="display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Sin rutas registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px;">{{ $rutas->links() }}</div>
</div>
@endsection
