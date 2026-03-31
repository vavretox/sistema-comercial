<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\RutaVenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RutaController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        $rutas = RutaVenta::query()
            ->with(['vendedor:id,name,first_name,last_name', 'clientes:id,ruta_venta_id'])
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nombre', 'like', "%{$q}%")
                        ->orWhere('codigo', 'like', "%{$q}%");
                });
            })
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        return view('ventas.rutas.index', compact('rutas', 'q'));
    }

    public function create(): View
    {
        return view('ventas.rutas.create', [
            'ruta' => new RutaVenta(['activo' => true]),
            'vendedores' => $this->vendedoresDisponibles(),
            'clientes' => Cliente::query()->where('estado', 'activo')->orderBy('nombre')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRuta($request);
        $clienteIds = collect((array) $request->input('cliente_ids', []))->map(fn ($v) => (int) $v)->filter()->all();

        $ruta = RutaVenta::create($data);
        if ($clienteIds !== []) {
            Cliente::query()->whereIn('id', $clienteIds)->update([
                'ruta_venta_id' => $ruta->id,
                'ruta_codigo' => $ruta->codigo,
            ]);
        }

        return redirect()->route('ventas.rutas.show', $ruta)->with('success', 'Ruta creada correctamente.');
    }

    public function show(RutaVenta $ruta): View
    {
        $ruta->load([
            'vendedor:id,name,first_name,last_name',
            'clientes' => fn ($q) => $q->orderBy('nombre'),
            'programaciones' => fn ($q) => $q
                ->with(['cliente:id,nombre,telefono,company_name', 'vendedor:id,name,first_name,last_name'])
                ->orderBy('programado_para')
                ->orderBy('hora_estimada')
                ->orderBy('orden'),
        ]);

        return view('ventas.rutas.show', compact('ruta'));
    }

    public function edit(RutaVenta $ruta): View
    {
        $ruta->load('clientes:id,ruta_venta_id');

        return view('ventas.rutas.edit', [
            'ruta' => $ruta,
            'vendedores' => $this->vendedoresDisponibles($ruta),
            'clientes' => Cliente::query()->where('estado', 'activo')->orderBy('nombre')->get(),
            'clientesAsignados' => $ruta->clientes()->pluck('clientes.id')->all(),
        ]);
    }

    public function update(Request $request, RutaVenta $ruta): RedirectResponse
    {
        $data = $this->validateRuta($request, $ruta);
        $clienteIds = collect((array) $request->input('cliente_ids', []))->map(fn ($v) => (int) $v)->filter()->all();

        $ruta->update($data);

        Cliente::query()->where('ruta_venta_id', $ruta->id)->whereNotIn('id', $clienteIds)->update([
            'ruta_venta_id' => null,
            'ruta_codigo' => null,
        ]);
        if ($clienteIds !== []) {
            Cliente::query()->whereIn('id', $clienteIds)->update([
                'ruta_venta_id' => $ruta->id,
                'ruta_codigo' => $ruta->codigo,
            ]);
        }

        return redirect()->route('ventas.rutas.show', $ruta)->with('success', 'Ruta actualizada correctamente.');
    }

    public function destroy(RutaVenta $ruta): RedirectResponse
    {
        Cliente::query()->where('ruta_venta_id', $ruta->id)->update([
            'ruta_venta_id' => null,
            'ruta_codigo' => null,
        ]);
        $ruta->delete();

        return redirect()->route('ventas.rutas.index')->with('success', 'Ruta eliminada.');
    }

    private function validateRuta(Request $request, ?RutaVenta $ruta = null): array
    {
        $id = $ruta?->id;
        return $request->validate([
            'codigo' => ['required', 'string', 'max:30', 'unique:rutas_ventas,codigo' . ($id ? ',' . $id : '')],
            'nombre' => ['required', 'string', 'max:160'],
            'descripcion' => ['nullable', 'string'],
            'vendedor_id' => ['nullable', 'integer', 'exists:users,id', 'unique:rutas_ventas,vendedor_id' . ($id ? ',' . $id : '')],
            'activo' => ['required', 'in:0,1'],
            'cliente_ids' => ['nullable', 'array'],
            'cliente_ids.*' => ['integer', 'exists:clientes,id'],
        ], [
            'vendedor_id.unique' => 'Ese vendedor ya esta asignado a otra ruta.',
        ]);
    }

    private function vendedoresDisponibles(?RutaVenta $ruta = null)
    {
        $query = User::query()
            ->whereIn('user_type', ['VENDEDOR', 'DISTRIBUIDOR'])
            ->orderBy('first_name')
            ->orderBy('last_name');

        if ($ruta && $ruta->vendedor_id) {
            $query->where(function ($q) use ($ruta) {
                $q->whereDoesntHave('rutaVentaAsignada')
                    ->orWhere('id', $ruta->vendedor_id);
            });
        } else {
            $query->whereDoesntHave('rutaVentaAsignada');
        }

        return $query->get();
    }
}
