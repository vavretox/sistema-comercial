@extends('layouts.app')

@section('content')
<div class="card">
    <div class="page-header">
        <div>
            <h1>Usuarios</h1>
            <div class="page-subtitle">Gestion de perfiles y accesos del sistema</div>
        </div>
        <a class="btn btn-primary" href="{{ route('usuarios.create') }}">+ Nuevo usuario</a>
    </div>

    <form method="GET" class="searchbar" style="margin-bottom:12px;">
        <input name="q" value="{{ $q }}" placeholder="Buscar por CI, nombre o email">
        <select name="type">
            <option value="">Todos los tipos</option>
            @foreach($userTypes as $k => $label)
                <option value="{{ $k }}" @selected($type === $k)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status">
            <option value="">Todos los estados</option>
            <option value="activo" @selected($status === 'activo')>Activo</option>
            <option value="inactivo" @selected($status === 'inactivo')>Inactivo</option>
        </select>
        <button class="btn" type="submit">Filtrar</button>
        <a class="btn" href="{{ route('usuarios.index') }}">Limpiar</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Usuario</th>
                    <th>CI</th>
                    <th>Tipo</th>
                    <th>Email</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usuarios as $u)
                    <tr>
                        <td>{{ $u->id }}</td>
                        <td>{{ $u->display_name }}</td>
                        <td>{{ $u->ci ?: '-' }}</td>
                        <td>{{ $u->user_type ?: '-' }}</td>
                        <td>{{ $u->email }}</td>
                        <td>{{ ucfirst($u->status ?? 'activo') }}</td>
                        <td>
                            <div class="actions">
                                <a class="btn" href="{{ route('usuarios.show', $u) }}">Ver</a>
                                <a class="btn" href="{{ route('usuarios.edit', $u) }}">Editar</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7">Sin usuarios.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:12px;">{{ $usuarios->links() }}</div>
</div>
@endsection

