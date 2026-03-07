<?php

namespace App\Http\Controllers\Compras;

use App\Http\Controllers\Controller;
use App\Http\Requests\Compras\StoreProveedorRequest;
use App\Models\Compras\Proveedor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProveedorController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('comercial.proveedores.index', $request->query());
    }

    public function create(): RedirectResponse { return redirect()->route('comercial.proveedores.create'); }
    public function store(StoreProveedorRequest $request): RedirectResponse
    {
        $proveedor = Proveedor::create($request->validated());
        return redirect()->route('comercial.proveedores.show', $proveedor)->with('success','Proveedor creado.');
    }
    public function show(Proveedor $proveedore): RedirectResponse { return redirect()->route('comercial.proveedores.show', $proveedore); }
    public function edit(Proveedor $proveedore): RedirectResponse { return redirect()->route('comercial.proveedores.edit', $proveedore); }
    public function update(StoreProveedorRequest $request, Proveedor $proveedore): RedirectResponse
    {
        $proveedore->update($request->validated());
        return redirect()->route('comercial.proveedores.show', $proveedore)->with('success','Proveedor actualizado.');
    }
    public function destroy(Proveedor $proveedore): RedirectResponse
    {
        $proveedore->delete();
        return redirect()->route('comercial.proveedores.index')->with('success','Proveedor eliminado.');
    }
}
