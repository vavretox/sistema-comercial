<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Models\Caja\MovimientoCaja;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Cobranza;
use App\Models\Ventas\CobranzaManualCliente;
use App\Models\Ventas\CuentaCobro;
use App\Models\Ventas\RutaVenta;
use App\Models\Ventas\Venta;
use App\Services\CajaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class RutaMovilCobranzaController extends Controller
{
    public function __construct(
        private readonly CajaService $cajaService,
    ) {
    }

    public function cobrarVenta(Venta $venta, Request $request): View|RedirectResponse
    {
        if ($redirect = $this->validarAccesoVentaRuta($venta, $request)) {
            return $redirect;
        }

        $venta->load(['cliente', 'almacen', 'cobranzas' => fn ($q) => $q->with('cuentaCobro')->latest('fecha')->latest('id')]);

        if ($venta->estado !== 'confirmada') {
            return redirect()->route('ventas.ruta.ventas.show', $venta)->with('warning', 'Solo se puede cobrar ventas confirmadas.');
        }

        return view('ventas.ruta_movil.cobranza', [
            'venta' => $venta,
            'cuentasCobro' => CuentaCobro::query()->where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    public function storeCobranzaVenta(Venta $venta, Request $request): RedirectResponse
    {
        if ($redirect = $this->validarAccesoVentaRuta($venta, $request)) {
            return $redirect;
        }

        if ($venta->estado !== 'confirmada') {
            return redirect()->route('ventas.ruta.ventas.show', $venta)->with('warning', 'Solo se pueden registrar cobranzas en ventas confirmadas.');
        }

        if ((float) $venta->saldo <= 0) {
            return redirect()->route('ventas.ruta.ventas.show', $venta)->with('warning', 'Esta venta ya no tiene saldo pendiente.');
        }

        $data = $request->validate([
            'fecha' => ['required', 'date'],
            'monto' => ['required', 'numeric', 'gt:0'],
            'metodo' => ['nullable', 'string', 'max:80'],
            'cuenta_cobro_id' => ['nullable', 'integer', 'exists:cuentas_cobro,id'],
            'observacion' => ['nullable', 'string', 'max:1000'],
        ], [
            'fecha.required' => 'La fecha del cobro es obligatoria.',
            'monto.required' => 'El monto cobrado es obligatorio.',
            'monto.numeric' => 'El monto cobrado debe ser numerico.',
            'monto.gt' => 'El monto cobrado debe ser mayor a cero.',
        ]);

        $metodo = trim((string) ($data['metodo'] ?? ''));
        $cuentaCobroId = (int) ($data['cuenta_cobro_id'] ?? 0);
        if (in_array($metodo, ['QR', 'TRANSFERENCIA', 'DEPOSITO'], true) && $cuentaCobroId <= 0) {
            return back()->with('warning', 'Cuando el cobro es por QR, transferencia o deposito debes indicar la cuenta de destino.')->withInput();
        }

        $monto = round((float) $data['monto'], 2);
        $saldoActual = round((float) $venta->saldo, 2);
        if ($monto > $saldoActual) {
            return back()->with('warning', 'El monto no puede superar el saldo pendiente de Bs ' . number_format($saldoActual, 2) . '.');
        }

        try {
            $cajaNombre = null;
            $cobranzaRegistradaId = null;
            DB::transaction(function () use ($venta, $data, $monto, &$cajaNombre, &$cobranzaRegistradaId) {
                $ventaActual = Venta::query()
                    ->whereKey($venta->id)
                    ->lockForUpdate()
                    ->first();

                if (! $ventaActual || $ventaActual->estado !== 'confirmada') {
                    throw new \RuntimeException('La venta ya no esta disponible para cobranza.');
                }

                $saldoVigente = round((float) $ventaActual->saldo, 2);
                if ($saldoVigente <= 0) {
                    throw new \RuntimeException('Esta venta ya no tiene saldo pendiente.');
                }

                if ($monto > $saldoVigente) {
                    throw new \RuntimeException('El monto no puede superar el saldo pendiente de Bs ' . number_format($saldoVigente, 2) . '.');
                }

                $cobranza = $this->aplicarCobranzaRutaVenta($ventaActual, $data, $monto);
                $cobranzaRegistradaId = (int) $cobranza->id;
                $cajaNombre = $this->registrarIngresoCajaRuta($monto, 'Cobranza ruta ' . $ventaActual->numero);
            });
        } catch (Throwable $e) {
            return back()->with('warning', 'No se pudo registrar la cobranza: ' . $e->getMessage());
        }

        $message = 'Cobranza en ruta registrada correctamente.';
        if ($cajaNombre) {
            $message .= ' Ingreso registrado en caja: ' . $cajaNombre . '.';
        }

        return redirect()
            ->route('ventas.ruta.cobranzas.show', $venta)
            ->with('success', $message)
            ->with('latest_cobranza_id', $cobranzaRegistradaId);
    }

    public function storeCobranzaCliente(Cliente $cliente, Request $request): RedirectResponse
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);

        if (! $isAdmin && (! $rutaVendedor || (int) ($cliente->ruta_venta_id ?? 0) !== (int) $rutaVendedor->id)) {
            return redirect()->route('ventas.ruta-cobranzas.index')->with('warning', 'No puedes registrar cobranzas para este cliente.');
        }

        $data = $request->validate([
            'fecha' => ['required', 'date'],
            'monto' => ['nullable', 'numeric', 'min:0'],
            'metodo' => ['nullable', 'string', 'max:80'],
            'cuenta_cobro_id' => ['nullable', 'integer', 'exists:cuentas_cobro,id'],
            'observacion' => ['nullable', 'string', 'max:1000'],
        ], [
            'fecha.required' => 'La fecha del cobro es obligatoria.',
        ]);

        $metodo = trim((string) ($data['metodo'] ?? ''));
        $cuentaCobroId = (int) ($data['cuenta_cobro_id'] ?? 0);
        if (in_array($metodo, ['QR', 'TRANSFERENCIA', 'DEPOSITO'], true) && $cuentaCobroId <= 0) {
            return back()->with('warning', 'Cuando el cobro es por QR, transferencia o deposito debes indicar la cuenta de destino.')->withInput();
        }

        $ventaIds = collect((array) $request->input('venta_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        if ($ventaIds === []) {
            return back()->with('warning', 'Debes seleccionar al menos una venta del cliente.')->withInput();
        }

        $montosPorVenta = collect((array) $request->input('montos', []))
            ->mapWithKeys(fn ($montoItem, $ventaId) => [(int) $ventaId => round((float) $montoItem, 2)]);

        try {
            $cajaNombre = null;
            $ventasAplicadas = 0;
            $montoTotal = 0.0;

            DB::transaction(function () use ($cliente, $ventaIds, $montosPorVenta, $data, $isAdmin, $rutaVendedor, &$cajaNombre, &$ventasAplicadas, &$montoTotal) {
                $ventas = Venta::query()
                    ->whereIn('id', $ventaIds)
                    ->where('cliente_id', $cliente->id)
                    ->where('estado', 'confirmada')
                    ->where('saldo', '>', 0)
                    ->where(function ($query) {
                        $this->aplicarScopeVentaRuta($query);
                    })
                    ->when(! $isAdmin, function ($query) use ($rutaVendedor) {
                        $query->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $rutaVendedor?->id));
                    })
                    ->orderBy('fecha')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($ventas->isEmpty()) {
                    throw new \RuntimeException('El cliente no tiene ventas de ruta pendientes para cobrar.');
                }

                foreach ($ventas as $venta) {
                    $saldoVigente = round((float) $venta->saldo, 2);
                    $montoAplicado = round((float) ($montosPorVenta->get((int) $venta->id, 0)), 2);

                    if ($saldoVigente <= 0 || $montoAplicado <= 0) {
                        continue;
                    }

                    if ($montoAplicado > $saldoVigente) {
                        throw new \RuntimeException('El monto asignado a la venta ' . $venta->numero . ' no puede superar su saldo pendiente de Bs ' . number_format($saldoVigente, 2) . '.');
                    }

                    $this->aplicarCobranzaRutaVenta($venta, $data, $montoAplicado);
                    $ventasAplicadas++;
                    $montoTotal = round($montoTotal + $montoAplicado, 2);
                }

                if ($ventasAplicadas === 0 || $montoTotal <= 0) {
                    throw new \RuntimeException('Debes indicar un monto mayor a cero en al menos una venta seleccionada.');
                }

                $cajaNombre = $this->registrarIngresoCajaRuta(
                    $montoTotal,
                    'Cobranza ruta cliente ' . ($cliente->nombre ?: ('#' . $cliente->id)) . ' (' . $ventasAplicadas . ' ventas)'
                );
            });
        } catch (Throwable $e) {
            return back()->with('warning', 'No se pudo registrar la cobranza del cliente: ' . $e->getMessage())->withInput();
        }

        $message = 'Cobranza en ruta registrada correctamente. Se distribuyo en ' . $ventasAplicadas . ' ventas.';
        if ($cajaNombre) {
            $message .= ' Ingreso registrado en caja: ' . $cajaNombre . '.';
        }

        return redirect()->route('ventas.ruta-cobranzas.index', ['q' => $cliente->nombre])->with('success', $message);
    }

    public function storeCobranzaManualCliente(Cliente $cliente, Request $request): RedirectResponse
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);

        if (! $isAdmin && (! $rutaVendedor || (int) ($cliente->ruta_venta_id ?? 0) !== (int) $rutaVendedor->id)) {
            return redirect()->route('ventas.ruta-cobranzas.index')->with('warning', 'No puedes registrar cobranzas manuales para este cliente.');
        }

        $data = $request->validate([
            'fecha' => ['required', 'date'],
            'monto_manual' => ['required', 'numeric', 'gt:0'],
            'metodo_manual' => ['nullable', 'string', 'max:80'],
            'cuenta_cobro_id_manual' => ['nullable', 'integer', 'exists:cuentas_cobro,id'],
            'observacion_manual' => ['nullable', 'string', 'max:1000'],
        ], [
            'fecha.required' => 'La fecha del cobro es obligatoria.',
            'monto_manual.required' => 'El monto del cobro manual es obligatorio.',
            'monto_manual.numeric' => 'El monto del cobro manual debe ser numerico.',
            'monto_manual.gt' => 'El monto del cobro manual debe ser mayor a cero.',
        ]);

        $metodo = trim((string) ($data['metodo_manual'] ?? ''));
        $cuentaCobroId = (int) ($data['cuenta_cobro_id_manual'] ?? 0);
        if (in_array($metodo, ['QR', 'TRANSFERENCIA', 'DEPOSITO'], true) && $cuentaCobroId <= 0) {
            return back()->with('warning', 'Cuando el cobro manual es por QR, transferencia o deposito debes indicar la cuenta de destino.')->withInput();
        }

        $monto = round((float) $data['monto_manual'], 2);
        $deudaManualActual = round((float) ($cliente->deuda_manual ?? 0), 2);
        if ($deudaManualActual <= 0) {
            return back()->with('warning', 'Este cliente no tiene deuda manual pendiente.')->withInput();
        }
        if ($monto > $deudaManualActual) {
            return back()->with('warning', 'El cobro manual no puede superar la deuda manual pendiente de Bs ' . number_format($deudaManualActual, 2) . '.')->withInput();
        }

        try {
            $cajaNombre = null;
            DB::transaction(function () use ($cliente, $data, $monto, &$cajaNombre) {
                $clienteActual = Cliente::query()->whereKey($cliente->id)->lockForUpdate()->first();
                if (! $clienteActual) {
                    throw new \RuntimeException('Cliente no disponible.');
                }

                $deudaVigente = round((float) ($clienteActual->deuda_manual ?? 0), 2);
                if ($deudaVigente <= 0) {
                    throw new \RuntimeException('El cliente ya no tiene deuda manual pendiente.');
                }
                if ($monto > $deudaVigente) {
                    throw new \RuntimeException('El cobro manual no puede superar la deuda manual pendiente de Bs ' . number_format($deudaVigente, 2) . '.');
                }

                CobranzaManualCliente::create([
                    'cliente_id' => (int) $clienteActual->id,
                    'fecha' => $data['fecha'],
                    'monto' => $monto,
                    'metodo' => trim((string) ($data['metodo_manual'] ?? '')) ?: null,
                    'cuenta_cobro_id' => (int) ($data['cuenta_cobro_id_manual'] ?? 0) > 0 ? (int) $data['cuenta_cobro_id_manual'] : null,
                    'observacion' => trim((string) ($data['observacion_manual'] ?? '')) ?: null,
                    'created_by' => $this->actorId(),
                ]);

                $clienteActual->update([
                    'deuda_manual' => round($deudaVigente - $monto, 2),
                ]);

                $cajaNombre = $this->registrarIngresoCajaRuta(
                    $monto,
                    'Cobranza deuda manual cliente ' . ($clienteActual->nombre ?: ('#' . $clienteActual->id))
                );
            });
        } catch (Throwable $e) {
            return back()->with('warning', 'No se pudo registrar la cobranza manual: ' . $e->getMessage())->withInput();
        }

        $message = 'Cobranza manual registrada correctamente.';
        if ($cajaNombre) {
            $message .= ' Ingreso registrado en caja: ' . $cajaNombre . '.';
        }

        return redirect()->route('ventas.ruta-cobranzas.index', ['q' => $cliente->nombre])->with('success', $message);
    }

    public function imprimirReciboCobranza(Venta $venta, Cobranza $cobranza, Request $request): Response|RedirectResponse
    {
        if ($redirect = $this->validarAccesoVentaRuta($venta, $request)) {
            return $redirect;
        }

        if ((int) $cobranza->venta_id !== (int) $venta->id) {
            return redirect()->route('ventas.ruta.cobranzas.show', $venta)->with('warning', 'La cobranza no pertenece a esta venta.');
        }

        $venta->loadMissing(['cliente.rutaVenta', 'almacen', 'vendedor']);
        $cobranza->loadMissing('cuentaCobro');

        return response()->view('ventas.ruta_movil.recibo_cobranza', [
            'venta' => $venta,
            'cobranza' => $cobranza,
        ]);
    }

    private function validarAccesoVentaRuta(Venta $venta, Request $request): ?RedirectResponse
    {
        if (! $this->esVentaRuta($venta)) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'Esta venta no pertenece a ruta movil.');
        }

        [$isAdmin] = $this->resolverContextoRuta($request);
        if (! $isAdmin && (int) ($venta->vendedor_id ?? 0) !== (int) ($request->user()?->id ?? 0)) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'No puedes acceder a ventas moviles de otro vendedor.');
        }

        return null;
    }

    private function resolverContextoRuta(Request $request): array
    {
        $user = $request->user();
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        $rutaVendedor = $user ? RutaVenta::query()->where('vendedor_id', $user->id)->first() : null;

        return [$isAdmin, $rutaVendedor];
    }

    private function aplicarCobranzaRutaVenta(Venta $venta, array $data, float $monto): Cobranza
    {
        $montoAplicado = round($monto, 2);
        $saldoVigente = round((float) $venta->saldo, 2);

        $cobranza = Cobranza::create([
            'venta_id' => $venta->id,
            'fecha' => $data['fecha'],
            'monto' => $montoAplicado,
            'metodo' => trim((string) ($data['metodo'] ?? '')) ?: null,
            'cuenta_cobro_id' => (int) ($data['cuenta_cobro_id'] ?? 0) > 0 ? (int) $data['cuenta_cobro_id'] : null,
            'observacion' => trim((string) ($data['observacion'] ?? '')) ?: null,
        ]);

        $venta->update([
            'monto_pagado' => round((float) $venta->monto_pagado + $montoAplicado, 2),
            'saldo' => round($saldoVigente - $montoAplicado, 2),
        ]);

        return $cobranza;
    }

    private function registrarIngresoCajaRuta(float $monto, string $concepto): ?string
    {
        $actorId = $this->actorId();

        $caja = $this->cajaService->asegurarCajaAbiertaParaUsuario($actorId);

        if (! $caja) {
            return null;
        }

        MovimientoCaja::create([
            'caja_id' => $caja->id,
            'tipo' => 'ingreso',
            'monto' => round($monto, 2),
            'concepto' => $concepto,
            'created_by' => $actorId,
        ]);

        $caja->update([
            'saldo_actual' => round((float) $caja->saldo_actual + $monto, 2),
        ]);

        return (string) $caja->nombre;
    }

    private function aplicarScopeVentaRuta($query, string $tabla = 'ventas', string $clienteRelation = 'cliente'): void
    {
        $observacion = $tabla . '.observacion';

        $query->where(function ($scope) use ($observacion, $clienteRelation) {
            $scope->where($observacion, 'like', 'VENTA_RUTA%')
                ->orWhereHas($clienteRelation, function ($clienteQuery) {
                    $clienteQuery->whereNotNull('ruta_venta_id');
                });
        });
    }

    private function esVentaRuta(Venta $venta): bool
    {
        if (str_starts_with((string) ($venta->observacion ?? ''), 'VENTA_RUTA')) {
            return true;
        }

        return (int) ($venta->cliente?->ruta_venta_id ?? 0) > 0;
    }
}
