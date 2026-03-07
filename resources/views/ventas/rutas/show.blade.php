@extends('layouts.app')

@section('content')
<div class="card">
    <div class="row-between" style="margin-bottom:12px;">
        <div>
            <h1 style="margin:0;">{{ $ruta->nombre }}</h1>
            <div class="page-subtitle">Codigo: {{ $ruta->codigo }} | {{ $ruta->activo ? 'Activa' : 'Inactiva' }}</div>
        </div>
        <div class="actions">
            <a class="btn" href="{{ route('ventas.ruta-planificacion.index', ['ruta_id' => $ruta->id]) }}">Planificar visitas</a>
            <a class="btn" href="{{ route('ventas.rutas.edit', $ruta) }}">Editar</a>
            <form method="POST" action="{{ route('ventas.rutas.destroy', $ruta) }}" onsubmit="return confirm('Eliminar esta ruta?');" style="display:inline;">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Eliminar</button>
            </form>
            <a class="btn" href="{{ route('ventas.rutas.index') }}">Volver</a>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="field"><label>Vendedor</label><input value="{{ $ruta->vendedor?->display_name ?? $ruta->vendedor?->name ?? '-' }}" readonly></div>
        <div class="field"><label>Clientes asignados</label><input value="{{ $ruta->clientes->count() }}" readonly></div>
    </div>

    <div class="field">
        <label>Descripcion</label>
        <textarea readonly>{{ $ruta->descripcion ?: '-' }}</textarea>
    </div>

    <div class="card" style="margin-top:12px;">
        <div class="page-header">
            <div>
                <h2 style="margin:0;">Gestion operacional</h2>
                <div class="page-subtitle">La programacion de visitas ahora se administra en el modulo Planificacion de Ruta.</div>
            </div>
            <div class="actions">
                <a class="btn btn-primary" href="{{ route('ventas.ruta-planificacion.index', ['ruta_id' => $ruta->id]) }}">Abrir planificacion</a>
            </div>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Cliente</th><th>Tipo</th><th>CI</th><th>NIT</th><th>Empresa</th></tr></thead>
            <tbody>
                @forelse($ruta->clientes as $c)
                    <tr>
                        <td>{{ $c->nombre }}</td>
                        <td>{{ $c->tipo_cliente ?? 'MINORISTA' }}</td>
                        <td>{{ $c->ci ?: '-' }}</td>
                        <td>{{ $c->nit ?: '-' }}</td>
                        <td>{{ $c->company_name ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Sin clientes en esta ruta.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
