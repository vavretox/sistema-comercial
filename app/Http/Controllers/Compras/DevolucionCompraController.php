<?php

namespace App\Http\Controllers\Compras;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

class DevolucionCompraController extends Controller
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

    private function redirectUnavailable(): RedirectResponse
    {
        return redirect()
            ->route('compras.compras.index')
            ->with('warning', 'Las devoluciones de compra aun estan en preparacion.');
    }
}


