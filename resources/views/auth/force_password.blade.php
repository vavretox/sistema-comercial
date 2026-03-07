@extends('layouts.guest')

@section('content')
<div class="card">
    <h1 style="margin:0 0 8px;">Cambio obligatorio de contrasena</h1>
    <p class="muted" style="margin:0 0 18px;">
        {{ $user?->display_name ?? $user?->name ?? 'Usuario' }}, este es tu primer ingreso o tu clave fue reiniciada por administracion. Debes definir una nueva contrasena para continuar.
    </p>

    @if(session('warning'))
        <div class="guest-flash guest-flash-warning">{{ session('warning') }}</div>
    @endif

    <form method="POST" action="{{ route('password.first-login.update') }}">
        @csrf
        @method('PUT')

        <div class="field">
            <label class="label" for="password_actual">Contrasena actual</label>
            <input class="input" id="password_actual" name="password_actual" type="password" required autofocus>
            @error('password_actual') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="password">Nueva contrasena</label>
            <input class="input" id="password" name="password" type="password" required>
            @error('password') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="password_confirmation">Confirmar nueva contrasena</label>
            <input class="input" id="password_confirmation" name="password_confirmation" type="password" required>
        </div>

        <button class="btn" type="submit">Actualizar contrasena</button>
    </form>
</div>
@endsection
