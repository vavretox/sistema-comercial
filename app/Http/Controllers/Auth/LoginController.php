<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $remember = $request->boolean('remember');

        if (! Auth::attempt($credentials, $remember)) {
            return back()->withErrors([
                'email' => 'Credenciales incorrectas.',
            ])->onlyInput('email');
        }

        $user = Auth::user();
        if ($user && ($user->status ?? 'activo') !== 'activo') {
            Auth::logout();
            return back()->withErrors([
                'email' => 'Tu usuario esta inactivo. Contacta al administrador.',
            ])->onlyInput('email');
        }

        $request->session()->regenerate();

        if ($user && ($user->force_password_change ?? false)) {
            return redirect()->route('password.first-login.form')
                ->with('warning', 'Por seguridad, debes cambiar tu contrasena en este primer ingreso.');
        }

        return redirect()->intended(route('dashboard'))
            ->with('show_login_alert', true)
            ->with('login_notice', 'Inicio de sesion correcto.');
    }

    public function showFirstLoginPasswordForm(Request $request): View
    {
        if (! ($request->user()?->force_password_change ?? false)) {
            abort(403);
        }

        return view('auth.force_password', [
            'user' => $request->user(),
        ]);
    }

    public function updateFirstLoginPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password_actual' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password_actual.required' => 'Debes indicar tu contrasena actual.',
            'password.required' => 'Debes indicar la nueva contrasena.',
            'password.min' => 'La nueva contrasena debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmacion de la contrasena no coincide.',
        ]);

        $user = $request->user();
        if (! $user || ! Hash::check((string) $data['password_actual'], (string) $user->password)) {
            return back()->withErrors([
                'password_actual' => 'La contrasena actual no es correcta.',
            ]);
        }

        if (Hash::check((string) $data['password'], (string) $user->password)) {
            return back()->withErrors([
                'password' => 'La nueva contrasena debe ser distinta a la actual.',
            ]);
        }

        $user->update([
            'password' => Hash::make((string) $data['password']),
            'force_password_change' => false,
            'password_changed_at' => now(),
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Contrasena actualizada correctamente.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
