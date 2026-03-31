@extends('layouts.app')

@section('content')
<div class="card">
    <div class="row-between">
        <h1>{{ $usuario->display_name }}</h1>
        <div class="actions">
            <a class="btn" href="{{ route('usuarios.edit', $usuario) }}">Editar</a>
            <a class="btn" href="{{ route('usuarios.duplicate', $usuario) }}">Duplicar</a>
            <form method="POST" action="{{ route('usuarios.reset-password', $usuario) }}" onsubmit="return confirm('¿Restablecer contrasena temporal para este usuario?');" style="display:inline;">
                @csrf
                <button class="btn" type="submit">Reset clave</button>
            </form>
            <a class="btn" href="{{ route('usuarios.index') }}">Volver</a>
        </div>
    </div>

    <div class="grid grid-3" style="margin-top:12px;">
        <div><strong>Tipo:</strong><div>{{ $typeLabel }}</div></div>
        <div><strong>Estado:</strong><div>{{ ucfirst($usuario->status ?? 'activo') }}</div></div>
        <div><strong>CI:</strong><div>{{ $usuario->ci ?: '-' }}</div></div>
        <div><strong>Nombres:</strong><div>{{ $usuario->first_name ?: '-' }}</div></div>
        <div><strong>Apellidos:</strong><div>{{ $usuario->last_name ?: '-' }}</div></div>
        <div><strong>Email:</strong><div>{{ $usuario->email }}</div></div>
        <div><strong>Telefono:</strong><div>{{ $usuario->phone ?: '-' }}</div></div>
        <div><strong>Ciudad:</strong><div>{{ $usuario->city ?: '-' }}</div></div>
        <div><strong>Direccion:</strong><div>{{ $usuario->address ?: '-' }}</div></div>
    </div>

    <div class="grid grid-2" style="margin-top:12px;">
        <div>
            <strong>Foto:</strong>
            <div>
                @if($usuario->photo)
                    <a href="{{ asset('storage/' . ltrim($usuario->photo, '/')) }}" target="_blank">Ver foto</a>
                @else
                    -
                @endif
            </div>
        </div>
        <div>
            <strong>Contrato:</strong>
            <div>
                @if($usuario->contract_pdf)
                    <a href="{{ asset('storage/' . ltrim($usuario->contract_pdf, '/')) }}" target="_blank">Ver contrato PDF</a>
                @else
                    -
                @endif
            </div>
        </div>
    </div>

    <div style="margin-top:12px;">
        <strong>Modulos asignados:</strong>
        <div class="stack-14" style="margin-top:8px;">
            @forelse($profileModules as $section)
                <div class="menu-section-card">
                    <div>
                        <strong>{{ $section['title'] }}</strong>
                    </div>
                    <div class="grid grid-3">
                        @foreach(($section['items'] ?? []) as $item)
                            <div class="check-card">
                                <span>{{ $item }}</span>
                                <span class="badge badge-ok">Activo</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="help">Sin modulos asignados.</div>
            @endforelse
        </div>
    </div>

    <div class="actions" style="margin-top:14px;">
        <form method="POST" action="{{ route('usuarios.destroy', $usuario) }}" onsubmit="return confirm('¿Eliminar usuario?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Eliminar</button>
        </form>
    </div>
</div>

<style>
    .menu-section-card {
        border: 1px solid var(--line);
        border-radius: 14px;
        padding: 12px;
        background: rgba(255,255,255,.02);
        display: grid;
        gap: 12px;
    }
</style>
@endsection
