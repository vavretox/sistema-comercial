@extends('layouts.guest')

@section('content')
<div class="card">
    <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px;">
        <img src="{{ asset('images/boalar-logo.svg') }}" alt="BOALAR" style="width:42px; height:42px; object-fit:contain;">
        <div style="font-size:1.05rem; font-weight:800; letter-spacing:.02em;">BOALAR S.R.L.</div>
    </div>
    <h1 style="margin:0 0 8px;">Ingreso al sistema</h1>
    <p class="muted" style="margin:0 0 18px;">Sistema Comercial</p>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="field">
            <label class="label" for="email">Email</label>
            <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
            @error('email') <div class="err">{{ $message }}</div> @enderror
        </div>

        <div class="field">
            <label class="label" for="password">Contraseña</label>
            <input class="input" id="password" name="password" type="password" required>
            @error('password') <div class="err">{{ $message }}</div> @enderror
        </div>

        <label class="row">
            <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
            <span class="muted">Recordarme</span>
        </label>

        <button class="btn" type="submit">Ingresar</button>
    </form>
</div>
@endsection
