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
        $user = $request->user();
        $userId = (int) ($user?->id ?? 0);
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        $cajasAbiertas = $isAdmin
            ? Caja::query()
                ->with('usuario')
                ->where('estado', 'abierta')
                ->latest('abierta_at')
                ->latest('id')
                ->get()
            : collect();
        $selectedCajaId = $isAdmin ? (int) $request->query('caja_id', 0) : 0;
        $caja = $selectedCajaId > 0
            ? Caja::query()->with('usuario')->find($selectedCajaId)
            : $this->cajaService->cajaActivaParaUsuario($userId);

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
            ->when(! $isAdmin && $userId > 0, function ($query) use ($userId) {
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
            ->when(! $isAdmin && $userId > 0, fn ($query) => $query->where('usuario_id', $userId))
            ->latest('id')
            ->limit(8)
            ->get();

        return view('caja.index', compact('caja', 'movimientos', 'resumen', 'arqueos', 'cajasRecientes', 'isAdmin', 'cajasAbiertas', 'selectedCajaId'));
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

        $user = $request->user();
        $userId = (int) ($user?->id ?? 0);
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        $targetCajaId = (int) $request->input('caja_id', 0);
        $caja = ($isAdmin && $targetCajaId > 0)
            ? Caja::query()->find($targetCajaId)
            : $this->cajaService->cajaActivaParaUsuario($userId);

        if (! $caja) {
            return redirect()->route('caja.apertura')->with('warning', 'No tienes una caja abierta para cerrar.');
        }
        if ($caja->estado !== 'abierta') {
            return back()->with('warning', 'La caja seleccionada ya esta cerrada.');
        }

        try {
            $arqueo = $this->cajaService->cerrarCaja($caja, (float) $data['saldo_fisico'], $userId);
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

        $user = $request->user();
        $userId = (int) ($user?->id ?? 0);
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        $targetCajaId = (int) $request->input('caja_id', 0);
        $caja = ($isAdmin && $targetCajaId > 0)
            ? Caja::query()->find($targetCajaId)
            : $this->cajaService->cajaActivaParaUsuario($userId);
        if (! $caja) {
            return redirect()->route('caja.apertura')->with('warning', 'No tienes una caja abierta.');
        }
        if ($caja->estado !== 'abierta') {
            return back()->with('warning', 'La caja seleccionada no esta abierta.');
        }

        try {
            $this->cajaService->registrarMovimiento(
                $caja,
                (string) $data['tipo'],
                (float) $data['monto'],
                (string) $data['concepto'],
                $userId
            );
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        }

        return back()->with('success', 'Movimiento de caja registrado correctamente.');
    }
}


