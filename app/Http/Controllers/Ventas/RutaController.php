<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\RutaClienteProgramacion;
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

    public function storeProgramacion(Request $request, RutaVenta $ruta): RedirectResponse
    {
        $data = $request->validate([
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'programado_para' => ['required', 'date'],
            'hora_estimada' => ['nullable', 'date_format:H:i'],
            'orden' => ['nullable', 'integer', 'min:0'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $cliente = Cliente::query()->find((int) $data['cliente_id']);
        if (! $cliente || (int) ($cliente->ruta_venta_id ?? 0) !== (int) $ruta->id) {
            return back()->with('warning', 'El cliente seleccionado no pertenece a esta ruta.');
        }

        RutaClienteProgramacion::create([
            'ruta_venta_id' => $ruta->id,
            'cliente_id' => $cliente->id,
            'vendedor_id' => $ruta->vendedor_id,
            'programado_para' => $data['programado_para'],
            'hora_estimada' => $data['hora_estimada'] ?: null,
            'orden' => (int) ($data['orden'] ?? 0),
            'notas' => trim((string) ($data['notas'] ?? '')) ?: null,
            'estado' => 'pendiente',
        ]);

        return redirect()->route('ventas.rutas.show', $ruta)->with('success', 'Visita programada correctamente.');
    }

    public function updateProgramacion(Request $request, RutaVenta $ruta, RutaClienteProgramacion $programacion): RedirectResponse
    {
        if ((int) $programacion->ruta_venta_id !== (int) $ruta->id) {
            return back()->with('warning', 'La programacion no pertenece a esta ruta.');
        }

        $data = $request->validate([
            'programado_para' => ['nullable', 'date'],
            'hora_estimada' => ['nullable', 'date_format:H:i'],
            'orden' => ['nullable', 'integer', 'min:0'],
            'notas' => ['nullable', 'string', 'max:255'],
            'estado' => ['nullable', 'in:' . implode(',', RutaClienteProgramacion::estadosDisponibles())],
        ]);

        $programacion->update([
            'programado_para' => $data['programado_para'] ?? $programacion->programado_para,
            'hora_estimada' => array_key_exists('hora_estimada', $data) ? ($data['hora_estimada'] ?: null) : $programacion->hora_estimada,
            'orden' => (int) ($data['orden'] ?? $programacion->orden),
            'notas' => array_key_exists('notas', $data) ? (trim((string) ($data['notas'] ?? '')) ?: null) : $programacion->notas,
            'estado' => $data['estado'] ?? $programacion->estado,
        ]);

        return redirect()->route('ventas.rutas.show', $ruta)->with('success', 'Programacion actualizada correctamente.');
    }

    public function destroyProgramacion(RutaVenta $ruta, RutaClienteProgramacion $programacion): RedirectResponse
    {
        if ((int) $programacion->ruta_venta_id !== (int) $ruta->id) {
            return back()->with('warning', 'La programacion no pertenece a esta ruta.');
        }

        $programacion->delete();

        return redirect()->route('ventas.rutas.show', $ruta)->with('success', 'Programacion eliminada.');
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
            ->where('user_type', 'VENDEDOR')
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
