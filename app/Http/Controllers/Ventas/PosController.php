<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PosController extends Controller
{
    public function index(): RedirectResponse
    {
        return $this->redirectUnavailable();
    }

    public function create(): RedirectResponse
    {
        return $this->redirectUnavailable();
    }

    public function store(): RedirectResponse
    {
        return $this->redirectUnavailable();
    }

    public function show($id = null): RedirectResponse
    {
        return $this->redirectUnavailable();
    }

    public function edit($id = null): RedirectResponse
    {
        return $this->redirectUnavailable();
    }

    public function update($id = null): RedirectResponse
    {
        return $this->redirectUnavailable();
    }

    public function destroy($id = null): RedirectResponse
    {
        return $this->redirectUnavailable();
    }

    public function procesarVenta(): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => 'El modulo Punto de Venta aun no esta habilitado en esta instalacion.',
        ], 409);
    }

    public function buscarProducto(): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => 'El modulo Punto de Venta aun no esta habilitado en esta instalacion.',
        ], 409);
    }

    private function redirectUnavailable(): RedirectResponse
    {
        return redirect()
            ->route('ventas.ventas.index')
            ->with('warning', 'El modulo Punto de Venta aun esta en preparacion.');
    }
}


