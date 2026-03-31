<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\RutaClienteProgramacion;
use App\Models\Ventas\RutaVenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RutaPlanificacionController extends Controller
{
    public function index(Request $request): View
    {
        $fecha = trim((string) $request->query('fecha', now()->toDateString()));
        $rutaId = (int) $request->query('ruta_id', 0);
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $estado = trim((string) $request->query('estado', ''));
        $estadosDisponibles = RutaClienteProgramacion::estadosDisponibles();
        $labelsEstados = RutaClienteProgramacion::labelsEstados();
        $weekStart = Carbon::parse($fecha !== '' ? $fecha : now()->toDateString())->startOfWeek(Carbon::MONDAY);
        $weekEnd = (clone $weekStart)->endOfWeek(Carbon::SUNDAY);

        $rutas = RutaVenta::query()
            ->with('vendedor:id,name,first_name,last_name')
            ->orderBy('nombre')
            ->get();

        $vendedores = User::query()
            ->whereIn('user_type', ['VENDEDOR', 'DISTRIBUIDOR'])
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $clientes = Cliente::query()
            ->where('estado', 'activo')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'company_name', 'ruta_venta_id']);

        $programaciones = RutaClienteProgramacion::query()
            ->with([
                'rutaVenta:id,codigo,nombre,vendedor_id',
                'cliente:id,nombre,telefono,company_name,ruta_venta_id',
                'vendedor:id,name,first_name,last_name',
            ])
            ->when($fecha !== '', fn ($query) => $query->whereDate('programado_para', $fecha))
            ->when($rutaId > 0, fn ($query) => $query->where('ruta_venta_id', $rutaId))
            ->when($vendedorId > 0, fn ($query) => $query->where('vendedor_id', $vendedorId))
            ->when(in_array($estado, $estadosDisponibles, true), fn ($query) => $query->where('estado', $estado))
            ->orderBy('programado_para')
            ->orderBy('ruta_venta_id')
            ->orderBy('orden')
            ->orderBy('hora_estimada')
            ->get();

        $resumen = [
            'total' => (int) $programaciones->count(),
            'pendiente' => (int) $programaciones->where('estado', RutaClienteProgramacion::STATUS_PENDIENTE)->count(),
            'en_progreso' => (int) $programaciones->where('estado', RutaClienteProgramacion::STATUS_EN_PROGRESO)->count(),
            'realizada' => (int) $programaciones->where('estado', RutaClienteProgramacion::STATUS_REALIZADA)->count(),
            'no_realizada' => (int) $programaciones->where('estado', RutaClienteProgramacion::STATUS_NO_REALIZADA)->count(),
            'omitida' => (int) $programaciones->where('estado', RutaClienteProgramacion::STATUS_OMITIDA)->count(),
        ];

        $programacionesSemana = RutaClienteProgramacion::query()
            ->with([
                'rutaVenta:id,codigo,nombre,vendedor_id',
                'cliente:id,nombre,telefono,company_name,ruta_venta_id',
                'vendedor:id,name,first_name,last_name',
            ])
            ->whereBetween('programado_para', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->when($rutaId > 0, fn ($query) => $query->where('ruta_venta_id', $rutaId))
            ->when($vendedorId > 0, fn ($query) => $query->where('vendedor_id', $vendedorId))
            ->when(in_array($estado, $estadosDisponibles, true), fn ($query) => $query->where('estado', $estado))
            ->orderBy('programado_para')
            ->orderBy('orden')
            ->orderBy('hora_estimada')
            ->get()
            ->groupBy(fn ($item) => optional($item->programado_para)->format('Y-m-d'));

        $weekDays = collect(range(0, 6))->map(function ($offset) use ($weekStart) {
            return (clone $weekStart)->addDays($offset);
        });

        return view('ventas.ruta_planificacion.index', compact(
            'fecha',
            'rutaId',
            'vendedorId',
            'estado',
            'rutas',
            'vendedores',
            'clientes',
            'programaciones',
            'resumen',
            'estadosDisponibles',
            'labelsEstados',
            'weekStart',
            'weekEnd',
            'weekDays',
            'programacionesSemana'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ruta_venta_id' => ['required', 'integer', 'exists:rutas_ventas,id'],
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'programado_para' => ['required', 'date'],
            'hora_estimada' => ['nullable', 'date_format:H:i'],
            'orden' => ['nullable', 'integer', 'min:0'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $ruta = RutaVenta::query()->findOrFail((int) $data['ruta_venta_id']);
        $cliente = Cliente::query()->findOrFail((int) $data['cliente_id']);
        if ((int) ($cliente->ruta_venta_id ?? 0) !== (int) $ruta->id) {
            return back()->with('warning', 'El cliente seleccionado no pertenece a la ruta elegida.');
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

        return redirect()->route('ventas.ruta-planificacion.index', array_filter([
            'fecha' => (string) $request->input('redirect_fecha', $data['programado_para']),
            'ruta_id' => (int) $request->input('redirect_ruta_id', $ruta->id),
            'vendedor_id' => (int) $request->input('redirect_vendedor_id', $ruta->vendedor_id),
            'estado' => (string) $request->input('redirect_estado', ''),
        ]))->with('success', 'Visita asignada correctamente.');
    }

    public function storeBulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ruta_venta_id' => ['required', 'integer', 'exists:rutas_ventas,id'],
            'cliente_ids' => ['required', 'array', 'min:1'],
            'cliente_ids.*' => ['integer', 'exists:clientes,id'],
            'programado_para' => ['required', 'date'],
            'hora_estimada' => ['nullable', 'date_format:H:i'],
            'orden_inicial' => ['nullable', 'integer', 'min:0'],
            'incremento_orden' => ['nullable', 'integer', 'min:1'],
            'notas' => ['nullable', 'string', 'max:255'],
        ]);

        $ruta = RutaVenta::query()->findOrFail((int) $data['ruta_venta_id']);
        $clienteIds = collect((array) $data['cliente_ids'])->map(fn ($value) => (int) $value)->filter()->values();
        $clientes = Cliente::query()
            ->whereIn('id', $clienteIds)
            ->where('ruta_venta_id', $ruta->id)
            ->orderBy('nombre')
            ->get();

        if ($clientes->count() !== $clienteIds->count()) {
            return back()->with('warning', 'Uno o mas clientes no pertenecen a la ruta seleccionada.');
        }

        $orden = (int) ($data['orden_inicial'] ?? 0);
        $incremento = (int) ($data['incremento_orden'] ?? 10);
        $notas = trim((string) ($data['notas'] ?? '')) ?: null;

        foreach ($clientes as $cliente) {
            RutaClienteProgramacion::create([
                'ruta_venta_id' => $ruta->id,
                'cliente_id' => $cliente->id,
                'vendedor_id' => $ruta->vendedor_id,
                'programado_para' => $data['programado_para'],
                'hora_estimada' => $data['hora_estimada'] ?: null,
                'orden' => $orden,
                'notas' => $notas,
                'estado' => 'pendiente',
            ]);

            $orden += $incremento;
        }

        return redirect()->route('ventas.ruta-planificacion.index', array_filter([
            'fecha' => (string) $request->input('redirect_fecha', $data['programado_para']),
            'ruta_id' => (int) $request->input('redirect_ruta_id', $ruta->id),
            'vendedor_id' => (int) $request->input('redirect_vendedor_id', $ruta->vendedor_id),
            'estado' => (string) $request->input('redirect_estado', ''),
        ]))->with('success', 'Asignacion masiva creada correctamente.');
    }

    public function copy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'modo' => ['required', 'in:dia,semana'],
            'origen_fecha' => ['required', 'date'],
            'destino_fecha' => ['required', 'date'],
            'ruta_id' => ['nullable', 'integer', 'exists:rutas_ventas,id'],
            'vendedor_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $rutaId = (int) ($data['ruta_id'] ?? 0);
        $vendedorId = (int) ($data['vendedor_id'] ?? 0);
        $modo = (string) $data['modo'];

        if ($modo === 'dia') {
            $items = $this->baseProgramacionesQuery($rutaId, $vendedorId)
                ->whereDate('programado_para', $data['origen_fecha'])
                ->orderBy('orden')
                ->orderBy('hora_estimada')
                ->get();

            $copiadas = $this->copiarProgramaciones($items, function () use ($data) {
                return Carbon::parse($data['destino_fecha'])->toDateString();
            });
        } else {
            $sourceStart = Carbon::parse($data['origen_fecha'])->startOfWeek(Carbon::MONDAY);
            $sourceEnd = (clone $sourceStart)->endOfWeek(Carbon::SUNDAY);
            $destStart = Carbon::parse($data['destino_fecha'])->startOfWeek(Carbon::MONDAY);

            $items = $this->baseProgramacionesQuery($rutaId, $vendedorId)
                ->whereBetween('programado_para', [$sourceStart->toDateString(), $sourceEnd->toDateString()])
                ->orderBy('programado_para')
                ->orderBy('orden')
                ->orderBy('hora_estimada')
                ->get();

            $copiadas = $this->copiarProgramaciones($items, function (RutaClienteProgramacion $item) use ($sourceStart, $destStart) {
                $offset = $sourceStart->diffInDays(Carbon::parse($item->programado_para), false);
                return (clone $destStart)->addDays($offset)->toDateString();
            });
        }

        return redirect()->route('ventas.ruta-planificacion.index', array_filter([
            'fecha' => (string) $request->input('redirect_fecha', $data['destino_fecha']),
            'ruta_id' => $rutaId,
            'vendedor_id' => $vendedorId,
            'estado' => (string) $request->input('redirect_estado', ''),
        ]))->with('success', 'Copia completada. Nuevas asignaciones: ' . $copiadas . '.');
    }

    public function reorder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fecha' => ['required', 'date'],
            'ruta_id' => ['nullable', 'integer', 'exists:rutas_ventas,id'],
            'vendedor_id' => ['nullable', 'integer', 'exists:users,id'],
            'programacion_ids' => ['required', 'array', 'min:1'],
            'programacion_ids.*' => ['integer', 'exists:ruta_cliente_programaciones,id'],
        ]);

        $fecha = (string) $data['fecha'];
        $rutaId = (int) ($data['ruta_id'] ?? 0);
        $vendedorId = (int) ($data['vendedor_id'] ?? 0);
        $ids = collect((array) $data['programacion_ids'])->map(fn ($id) => (int) $id)->values();

        $items = $this->baseProgramacionesQuery($rutaId, $vendedorId)
            ->whereDate('programado_para', $fecha)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        DB::transaction(function () use ($ids, $items) {
            $orden = 10;
            foreach ($ids as $id) {
                $item = $items->get($id);
                if (! $item) {
                    continue;
                }

                $item->update(['orden' => $orden]);
                $orden += 10;
            }
        });

        return redirect()->route('ventas.ruta-planificacion.index', array_filter([
            'fecha' => $fecha,
            'ruta_id' => $rutaId,
            'vendedor_id' => $vendedorId,
            'estado' => (string) $request->input('redirect_estado', ''),
        ]))->with('success', 'Orden del dia actualizado correctamente.');
    }

    public function update(Request $request, RutaClienteProgramacion $programacion): RedirectResponse
    {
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

        return redirect()->route('ventas.ruta-planificacion.index', array_filter([
            'fecha' => (string) $request->input('redirect_fecha', optional($programacion->programado_para)->format('Y-m-d')),
            'ruta_id' => (int) $request->input('redirect_ruta_id', $programacion->ruta_venta_id),
            'vendedor_id' => (int) $request->input('redirect_vendedor_id', $programacion->vendedor_id),
            'estado' => (string) $request->input('redirect_estado', ''),
        ]))->with('success', 'Asignacion actualizada correctamente.');
    }

    public function destroy(Request $request, RutaClienteProgramacion $programacion): RedirectResponse
    {
        $rutaId = (int) $programacion->ruta_venta_id;
        $vendedorId = (int) $programacion->vendedor_id;
        $fecha = optional($programacion->programado_para)->format('Y-m-d');

        $programacion->delete();

        return redirect()->route('ventas.ruta-planificacion.index', array_filter([
            'fecha' => (string) $request->input('redirect_fecha', $fecha),
            'ruta_id' => (int) $request->input('redirect_ruta_id', $rutaId),
            'vendedor_id' => (int) $request->input('redirect_vendedor_id', $vendedorId),
            'estado' => (string) $request->input('redirect_estado', ''),
        ]))->with('success', 'Asignacion eliminada.');
    }

    private function baseProgramacionesQuery(int $rutaId, int $vendedorId)
    {
        return RutaClienteProgramacion::query()
            ->when($rutaId > 0, fn ($query) => $query->where('ruta_venta_id', $rutaId))
            ->when($vendedorId > 0, fn ($query) => $query->where('vendedor_id', $vendedorId));
    }

    private function copiarProgramaciones($items, callable $resolverFecha): int
    {
        $count = 0;

        foreach ($items as $item) {
            $destinoFecha = (string) $resolverFecha($item);

            $exists = RutaClienteProgramacion::query()
                ->where('ruta_venta_id', $item->ruta_venta_id)
                ->where('cliente_id', $item->cliente_id)
                ->whereDate('programado_para', $destinoFecha)
                ->where('hora_estimada', $item->hora_estimada)
                ->where('orden', $item->orden)
                ->exists();

            if ($exists) {
                continue;
            }

            RutaClienteProgramacion::create([
                'ruta_venta_id' => $item->ruta_venta_id,
                'cliente_id' => $item->cliente_id,
                'vendedor_id' => $item->vendedor_id,
                'programado_para' => $destinoFecha,
                'hora_estimada' => $item->hora_estimada,
                'orden' => $item->orden,
                'notas' => $item->notas,
                'estado' => 'pendiente',
            ]);

            $count++;
        }

        return $count;
    }
}
