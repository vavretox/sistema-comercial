<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Ventas\StoreClienteRequest;
use App\Models\Ventas\Cliente;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function index(Request $request): View
    {
        return redirect()->route('comercial.clientes.index');
    }

    public function create(): View
    {
        return redirect()->route('comercial.clientes.create');
    }

    public function store(StoreClienteRequest $request): RedirectResponse
    {
        $cliente = Cliente::create($request->validated());
        return redirect()->route('comercial.clientes.show', $cliente)->with('success', 'Cliente creado.');
    }

    public function show(Cliente $cliente): View
    {
        return redirect()->route('comercial.clientes.show', $cliente);
    }

    public function edit(Cliente $cliente): View
    {
        return redirect()->route('comercial.clientes.edit', $cliente);
    }

    public function update(StoreClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        $cliente->update($request->validated());
        return redirect()->route('comercial.clientes.show', $cliente)->with('success', 'Cliente actualizado.');
    }

    public function destroy(Cliente $cliente): RedirectResponse
    {
        $cliente->delete();
        return redirect()->route('comercial.clientes.index')->with('success', 'Cliente eliminado.');
    }
}
