<?php

namespace App\Http\Controllers\Caja;

use App\Http\Controllers\Controller;
use App\Http\Requests\Caja\AperturaCajaRequest;
use App\Models\Caja\Arqueo;
use App\Models\Caja\Caja;
use App\Models\Caja\MovimientoCaja;
use App\Services\CajaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class CajaController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService,
    ) {
    }

    public function index(Request $request): View
    {
        $userId = (int) ($request->user()?->id ?? 0);
        $caja = $this->cajaService->cajaActivaParaUsuario($userId);

        $movimientos = collect();
        $resumen = [
            'ingresos' => 0,
            'egresos' => 0,
            'movimientos' => 0,
        ];

        if ($caja) {
            $movimientos = $caja->movimientos()
                ->with('creador')
                ->latest('id')
                ->limit(25)
                ->get();

            $resumen = [
                'ingresos' => (float) $caja->movimientos()->where('tipo', 'ingreso')->sum('monto'),
                'egresos' => (float) $caja->movimientos()->where('tipo', 'egreso')->sum('monto'),
                'movimientos' => (int) $caja->movimientos()->count(),
            ];
        }

        $arqueos = Arqueo::query()
            ->with(['caja.usuario', 'creador'])
            ->when($userId > 0, function ($query) use ($userId) {
                $query->whereHas('caja', function ($cajaQuery) use ($userId) {
                    $cajaQuery->where('usuario_id', $userId);
                });
            })
            ->latest('fecha')
            ->latest('id')
            ->limit(10)
            ->get();

        $cajasRecientes = Caja::query()
            ->with('usuario')
            ->when($userId > 0, fn ($query) => $query->where('usuario_id', $userId))
            ->latest('id')
            ->limit(8)
            ->get();

        return view('caja.index', compact('caja', 'movimientos', 'resumen', 'arqueos', 'cajasRecientes'));
    }

    public function apertura(Request $request): View|RedirectResponse
    {
        $caja = $this->cajaService->cajaActivaParaUsuario((int) ($request->user()?->id ?? 0));
        if ($caja) {
            return redirect()->route('caja.index')->with('warning', 'Ya tienes una caja abierta.');
        }

        $arqueosRecientes = Arqueo::query()
            ->with(['caja.usuario', 'creador'])
            ->whereHas('caja', function ($query) use ($request) {
                $query->where('usuario_id', (int) ($request->user()?->id ?? 0));
            })
            ->latest('fecha')
            ->latest('id')
            ->limit(5)
            ->get();

        return view('caja.apertura', compact('arqueosRecientes'));
    }

    public function abrir(AperturaCajaRequest $request): RedirectResponse
    {
        try {
            $this->cajaService->abrirCaja(
                $request->user(),
                (float) $request->input('monto_inicial'),
                $request->input('nombre')
            );
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        }

        return redirect()->route('caja.index')->with('success', 'Caja abierta correctamente.');
    }

    public function cerrar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'saldo_fisico' => ['required', 'numeric', 'min:0'],
        ], [
            'saldo_fisico.required' => 'Debes indicar el saldo fisico contado.',
            'saldo_fisico.numeric' => 'El saldo fisico debe ser numerico.',
            'saldo_fisico.min' => 'El saldo fisico no puede ser negativo.',
        ]);

        $caja = $this->cajaService->cajaActivaParaUsuario((int) ($request->user()?->id ?? 0));
        if (! $caja) {
            return redirect()->route('caja.apertura')->with('warning', 'No tienes una caja abierta para cerrar.');
        }

        try {
            $arqueo = $this->cajaService->cerrarCaja($caja, (float) $data['saldo_fisico'], (int) ($request->user()?->id ?? 0));
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        }

        return redirect()->route('caja.arqueo.show', $arqueo)->with('success', 'Caja cerrada y arqueo generado correctamente.');
    }

    public function movimiento(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tipo' => ['required', 'in:ingreso,egreso'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'concepto' => ['required', 'string', 'max:255'],
        ], [
            'tipo.required' => 'Debes elegir el tipo de movimiento.',
            'monto.required' => 'Debes indicar el monto.',
            'monto.numeric' => 'El monto debe ser numerico.',
            'monto.gt' => 'El monto debe ser mayor a cero.',
            'concepto.required' => 'Debes indicar el concepto del movimiento.',
        ]);

        $caja = $this->cajaService->cajaActivaParaUsuario((int) ($request->user()?->id ?? 0));
        if (! $caja) {
            return redirect()->route('caja.apertura')->with('warning', 'No tienes una caja abierta.');
        }

        try {
            $this->cajaService->registrarMovimiento(
                $caja,
                (string) $data['tipo'],
                (float) $data['monto'],
                (string) $data['concepto'],
                (int) ($request->user()?->id ?? 0)
            );
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        }

        return back()->with('success', 'Movimiento de caja registrado correctamente.');
    }
}


