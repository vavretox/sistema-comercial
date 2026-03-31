<?php

namespace App\Http\Controllers\Ventas;

use App\Exceptions\StockInsuficienteException;
use App\Http\Controllers\Controller;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Producto;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\CuentaCobro;
use App\Models\Ventas\RutaClienteProgramacion;
use App\Models\Ventas\RutaVenta;
use App\Models\Ventas\Venta;
use App\Services\PresentationService;
use App\Services\VentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class RutaMovilVentaController extends Controller
{
    public function __construct(
        private readonly VentaService $ventaService,
        private readonly PresentationService $presentationService,
    ) {
    }

    public function create(Cliente $cliente, Request $request): View|RedirectResponse
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        if (! $isAdmin && (! $rutaVendedor || (int) ($cliente->ruta_venta_id ?? 0) !== (int) $rutaVendedor->id)) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'Este cliente no pertenece a tu ruta.');
        }

        $checkin = (array) $request->session()->get('ruta_movil.checkin', []);
        if ((int) ($checkin['cliente_id'] ?? 0) !== (int) $cliente->id) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'Primero registra check-in GPS para este cliente.');
        }

        if ($this->clienteBloqueadoPorCredito($cliente)) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'No puedes crear una venta en ruta: el cliente tiene el credito bloqueado por deuda.');
        }

        return view('ventas.ruta_movil.create', [
            'cliente' => $cliente,
            'checkin' => $checkin,
            'almacenes' => Almacen::query()->where('activo', true)->orderBy('nombre')->get(),
            'productos' => Producto::query()
                ->where('estado', 'activo')
                ->with(['presentaciones' => fn ($q) => $q->where('activo', true)->orderByDesc('es_base')->orderBy('id')])
                ->orderBy('nombre')
                ->get(),
            'deudaActual' => $this->deudaActualCliente($cliente),
            'cuentasCobro' => CuentaCobro::query()->where('activo', true)->orderBy('nombre')->get(),
            'ventaEdit' => null,
            'formAction' => route('ventas.ruta.store', $cliente),
            'formMethod' => 'POST',
            'pageTitle' => 'Nueva venta en ruta',
            'submitLabel' => 'Guardar y confirmar venta',
        ]);
    }

    public function showVenta(Venta $venta, Request $request): View|RedirectResponse
    {
        if ($redirect = $this->validarAccesoVentaRuta($venta, $request)) {
            return $redirect;
        }

        $venta->load(['cliente', 'almacen', 'cuentaCobro', 'detalles.producto', 'detalles.presentacion']);

        return view('ventas.ruta_movil.show', ['venta' => $venta]);
    }

    public function editVenta(Venta $venta, Request $request): View|RedirectResponse
    {
        if ($redirect = $this->validarAccesoVentaRuta($venta, $request)) {
            return $redirect;
        }

        if ($venta->estado !== 'borrador') {
            return redirect()->route('ventas.ruta.ventas.show', $venta)->with('warning', 'Solo se pueden modificar ventas en borrador.');
        }

        $venta->load(['cliente', 'detalles.producto', 'detalles.presentacion']);
        $cliente = $venta->cliente;
        if (! $cliente) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'La venta no tiene cliente asociado.');
        }

        return view('ventas.ruta_movil.create', [
            'cliente' => $cliente,
            'checkin' => [],
            'almacenes' => Almacen::query()->where('activo', true)->orderBy('nombre')->get(),
            'productos' => Producto::query()
                ->where('estado', 'activo')
                ->with(['presentaciones' => fn ($q) => $q->where('activo', true)->orderByDesc('es_base')->orderBy('id')])
                ->orderBy('nombre')
                ->get(),
            'deudaActual' => $this->deudaActualCliente($cliente),
            'cuentasCobro' => CuentaCobro::query()->where('activo', true)->orderBy('nombre')->get(),
            'ventaEdit' => $venta,
            'formAction' => route('ventas.ruta.ventas.update', $venta),
            'formMethod' => 'PUT',
            'pageTitle' => 'Modificar venta en ruta',
            'submitLabel' => 'Guardar cambios',
        ]);
    }

    public function store(Cliente $cliente, Request $request): RedirectResponse
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        if (! $isAdmin && (! $rutaVendedor || (int) ($cliente->ruta_venta_id ?? 0) !== (int) $rutaVendedor->id)) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'Este cliente no pertenece a tu ruta.');
        }

        $checkin = (array) $request->session()->get('ruta_movil.checkin', []);
        if ((int) ($checkin['cliente_id'] ?? 0) !== (int) $cliente->id) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'No existe check-in activo para este cliente.');
        }

        if (($cliente->estado ?? 'activo') !== 'activo') {
            return back()->with('warning', 'No se puede registrar la venta: el cliente esta inactivo.')->withInput();
        }

        if ($this->clienteBloqueadoPorCredito($cliente)) {
            return back()->with('warning', 'No se puede registrar la venta: el cliente tiene el credito bloqueado por deuda.')->withInput();
        }

        $data = $request->validate([
            'almacen_id' => ['required', 'integer', 'exists:almacenes,id'],
            'fecha' => ['required', 'date'],
            'tipo' => ['required', 'in:contado,credito'],
            'metodo_pago' => ['nullable', 'string', 'max:80'],
            'cuenta_cobro_id' => ['nullable', 'integer', 'exists:cuentas_cobro,id'],
            'submit_mode' => ['nullable', 'in:draft,confirm'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'impuesto_porcentaje' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'observacion' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'items.*.presentacion_id' => ['nullable', 'integer', 'exists:producto_presentaciones,id'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'items.*.precio_unitario' => ['required', 'numeric', 'min:0'],
            'items.*.descuento' => ['nullable', 'numeric', 'min:0'],
            'items.*.es_bonificacion' => ['nullable', 'boolean'],
        ]);

        $items = $this->ventaService->normalizarItems((array) ($data['items'] ?? []));
        if (count($items) === 0) {
            return back()->with('warning', 'Debes agregar al menos un item.')->withInput();
        }
        if ($warning = $this->validarPagoContado($data)) {
            return back()->with('warning', $warning)->withInput();
        }

        $data['items'] = $this->presentationService->enrichSaleItems($items);
        $submitMode = (string) ($data['submit_mode'] ?? 'confirm');

        try {
            $venta = DB::transaction(function () use ($data, $cliente, $checkin, $submitMode) {
                $descuentoDoc = (float) ($data['descuento'] ?? 0);
                $impuestoPorcentaje = max(0, min(100, (float) ($data['impuesto_porcentaje'] ?? 13)));
                $tipo = (string) $data['tipo'];
                $documento = $this->ventaService->prepararDocumento($data['items'], $descuentoDoc, $impuestoPorcentaje, $tipo);

                if ($tipo === 'credito') {
                    $resumenCredito = $this->ventaService->buildResumenCreditoCliente($cliente, (float) $documento['saldo']);
                    $this->ventaService->assertCreditoDisponible($resumenCredito, 'El credito excede el limite del cliente.');
                }

                $obsGps = 'VENTA_RUTA GPS(' . ($checkin['lat'] ?? '') . ',' . ($checkin['lng'] ?? '') . ') CHECKIN=' . ($checkin['fecha'] ?? '');
                $observacion = trim($obsGps . ' | ' . ((string) ($data['observacion'] ?? '')));

                $venta = $this->ventaService->guardarBorrador(
                    null,
                    [
                        'cliente_id' => $cliente->id,
                        'almacen_id' => (int) $data['almacen_id'],
                        'caja_id' => null,
                        'vendedor_id' => $this->actorId(),
                        'fecha' => $data['fecha'],
                        'tipo' => $tipo,
                        'metodo_pago' => $tipo === 'contado' ? (trim((string) ($data['metodo_pago'] ?? '')) ?: 'EFECTIVO') : null,
                        'cuenta_cobro_id' => $tipo === 'contado' ? ((int) ($data['cuenta_cobro_id'] ?? 0) > 0 ? (int) $data['cuenta_cobro_id'] : null) : null,
                        'estado' => 'borrador',
                        'subtotal' => $documento['subtotal'],
                        'descuento' => $documento['descuento'],
                        'impuesto' => $documento['impuesto'],
                        'total' => $documento['total'],
                        'monto_pagado' => $documento['monto_pagado'],
                        'saldo' => $documento['saldo'],
                        'observacion' => $observacion,
                    ],
                    $documento['lineas'],
                    [
                        'numero' => $this->generarNumero(),
                        'created_by' => $this->actorId(),
                    ]
                );

                $venta->update([
                    'metodo_pago' => $tipo === 'contado' ? (trim((string) ($data['metodo_pago'] ?? '')) ?: 'EFECTIVO') : null,
                    'cuenta_cobro_id' => $tipo === 'contado' ? ((int) ($data['cuenta_cobro_id'] ?? 0) > 0 ? (int) $data['cuenta_cobro_id'] : null) : null,
                ]);

                if ($submitMode === 'confirm') {
                    $this->ventaService->confirmarVenta($venta, 'Venta movil en ruta');
                    $this->marcarProgramacionRealizada($cliente, (string) $data['fecha'], (int) ($checkin['programacion_id'] ?? 0));
                }

                return $venta;
            });
        } catch (StockInsuficienteException $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        }

        $request->session()->forget('ruta_movil.checkin');

        if ($submitMode === 'draft') {
            $this->marcarProgramacionNoRealizada($cliente, (string) $data['fecha'], (int) ($checkin['programacion_id'] ?? 0));
            return redirect()->route('ventas.ruta.ventas.show', $venta)->with('success', 'Venta en ruta guardada en borrador.');
        }

        return redirect()->route('ventas.ruta.ventas.show', $venta)->with('success', 'Venta en ruta confirmada correctamente.');
    }

    public function updateVenta(Venta $venta, Request $request): RedirectResponse
    {
        if ($redirect = $this->validarAccesoVentaRuta($venta, $request)) {
            return $redirect;
        }

        if ($venta->estado !== 'borrador') {
            return redirect()->route('ventas.ruta.ventas.show', $venta)->with('warning', 'Solo se pueden modificar ventas en borrador.');
        }

        $cliente = $venta->cliente;
        if (! $cliente || ($cliente->estado ?? 'activo') !== 'activo') {
            return back()->with('warning', 'No se puede modificar la venta: cliente no disponible.')->withInput();
        }

        $data = $request->validate([
            'almacen_id' => ['required', 'integer', 'exists:almacenes,id'],
            'fecha' => ['required', 'date'],
            'tipo' => ['required', 'in:contado,credito'],
            'metodo_pago' => ['nullable', 'string', 'max:80'],
            'cuenta_cobro_id' => ['nullable', 'integer', 'exists:cuentas_cobro,id'],
            'submit_mode' => ['nullable', 'in:draft,confirm'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'impuesto_porcentaje' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'observacion' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.producto_id' => ['required', 'integer', 'exists:productos,id'],
            'items.*.presentacion_id' => ['nullable', 'integer', 'exists:producto_presentaciones,id'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'items.*.precio_unitario' => ['required', 'numeric', 'min:0'],
            'items.*.descuento' => ['nullable', 'numeric', 'min:0'],
            'items.*.es_bonificacion' => ['nullable', 'boolean'],
        ]);

        $items = $this->ventaService->normalizarItems((array) ($data['items'] ?? []));
        if (count($items) === 0) {
            return back()->with('warning', 'Debes agregar al menos un item.')->withInput();
        }
        if ($warning = $this->validarPagoContado($data)) {
            return back()->with('warning', $warning)->withInput();
        }

        $items = $this->presentationService->enrichSaleItems($items);
        $submitMode = (string) ($data['submit_mode'] ?? 'draft');
        if ($submitMode === 'confirm' && $this->clienteBloqueadoPorCredito($cliente)) {
            return back()->with('warning', 'No se puede confirmar la venta: el cliente tiene el credito bloqueado por deuda.')->withInput();
        }

        try {
            DB::transaction(function () use ($venta, $data, $items, $cliente, $submitMode) {
                $descuentoDoc = (float) ($data['descuento'] ?? 0);
                $impuestoPorcentaje = max(0, min(100, (float) ($data['impuesto_porcentaje'] ?? 13)));
                $tipo = (string) $data['tipo'];
                $documento = $this->ventaService->prepararDocumento($items, $descuentoDoc, $impuestoPorcentaje, $tipo);

                if ($tipo === 'credito') {
                    $resumenCredito = $this->ventaService->buildResumenCreditoCliente($cliente, (float) $documento['saldo'], $venta->id);
                    $this->ventaService->assertCreditoDisponible($resumenCredito, 'El credito excede el limite del cliente.');
                }

                $observacionBase = (string) ($venta->observacion ?? 'VENTA_RUTA');
                $prefijo = str_contains($observacionBase, '|') ? trim((string) strtok($observacionBase, '|')) : trim($observacionBase);
                if (! str_starts_with($prefijo, 'VENTA_RUTA')) {
                    $prefijo = 'VENTA_RUTA';
                }
                $observacion = trim($prefijo . ' | ' . ((string) ($data['observacion'] ?? '')));

                $venta = $this->ventaService->guardarBorrador(
                    $venta,
                    [
                        'almacen_id' => (int) $data['almacen_id'],
                        'fecha' => $data['fecha'],
                        'tipo' => $tipo,
                        'metodo_pago' => $tipo === 'contado' ? (trim((string) ($data['metodo_pago'] ?? '')) ?: 'EFECTIVO') : null,
                        'cuenta_cobro_id' => $tipo === 'contado' ? ((int) ($data['cuenta_cobro_id'] ?? 0) > 0 ? (int) $data['cuenta_cobro_id'] : null) : null,
                        'estado' => 'borrador',
                        'subtotal' => $documento['subtotal'],
                        'descuento' => $documento['descuento'],
                        'impuesto' => $documento['impuesto'],
                        'total' => $documento['total'],
                        'monto_pagado' => $documento['monto_pagado'],
                        'saldo' => $documento['saldo'],
                        'observacion' => $observacion,
                    ],
                    $documento['lineas']
                );

                $venta->update([
                    'metodo_pago' => $tipo === 'contado' ? (trim((string) ($data['metodo_pago'] ?? '')) ?: 'EFECTIVO') : null,
                    'cuenta_cobro_id' => $tipo === 'contado' ? ((int) ($data['cuenta_cobro_id'] ?? 0) > 0 ? (int) $data['cuenta_cobro_id'] : null) : null,
                ]);

                if ($submitMode === 'confirm') {
                    $this->ventaService->confirmarVenta($venta, 'Venta movil en ruta editada');
                    $this->marcarProgramacionRealizada($cliente, (string) $data['fecha'], 0);
                }
            });
        } catch (Throwable $e) {
            return back()->with('warning', $e->getMessage())->withInput();
        }

        return redirect()->route('ventas.ruta.ventas.show', $venta)->with('success', $submitMode === 'confirm'
            ? 'Venta en ruta confirmada correctamente.'
            : 'Venta en ruta actualizada correctamente.');
    }

    public function destroyVenta(Venta $venta, Request $request): RedirectResponse
    {
        if ($redirect = $this->validarAccesoVentaRuta($venta, $request)) {
            return $redirect;
        }

        if ($venta->estado !== 'borrador') {
            return redirect()->route('ventas.ruta.index')->with('warning', 'Solo se puede borrar ventas en borrador.');
        }

        $venta->detalles()->delete();
        $venta->delete();

        return redirect()->route('ventas.ruta.index')->with('success', 'Venta en ruta eliminada.');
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

    private function validarAccesoVentaRuta(Venta $venta, Request $request): ?RedirectResponse
    {
        if (! $this->esVentaRuta($venta)) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'Esta venta no pertenece a ruta movil.');
        }

        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        if (! $isAdmin) {
            if (! $rutaVendedor) {
                return redirect()->route('ventas.ruta.index')->with('warning', 'No tienes una ruta asignada.');
            }

            if ((int) ($venta->cliente?->ruta_venta_id ?? 0) !== (int) $rutaVendedor->id) {
                return redirect()->route('ventas.ruta.index')->with('warning', 'No puedes gestionar ventas fuera de tu ruta.');
            }
        }

        return null;
    }

    private function esVentaRuta(Venta $venta): bool
    {
        if (str_starts_with((string) ($venta->observacion ?? ''), 'VENTA_RUTA')) {
            return true;
        }

        return (int) ($venta->cliente?->ruta_venta_id ?? 0) > 0;
    }

    private function clienteBloqueadoPorCredito(Cliente $cliente): bool
    {
        return $this->ventaService->clienteBloqueadoPorCredito($cliente);
    }

    private function validarPagoContado(array $data): ?string
    {
        $tipo = (string) ($data['tipo'] ?? 'contado');
        if ($tipo !== 'contado') {
            return null;
        }

        $metodo = trim((string) ($data['metodo_pago'] ?? 'EFECTIVO'));
        $cuentaCobroId = (int) ($data['cuenta_cobro_id'] ?? 0);

        if (in_array($metodo, ['QR', 'TRANSFERENCIA', 'DEPOSITO'], true) && $cuentaCobroId <= 0) {
            return 'Cuando el pago al contado es por QR, transferencia o deposito debes indicar la cuenta de destino.';
        }

        return null;
    }

    private function deudaActualCliente(Cliente $cliente): float
    {
        $deudaActual = (float) Venta::query()
            ->where('cliente_id', $cliente->id)
            ->where('estado', 'confirmada')
            ->where('saldo', '>', 0)
            ->sum('saldo');

        return $deudaActual + (float) ($cliente->deuda_manual ?? 0);
    }

    private function marcarProgramacionRealizada(Cliente $cliente, string $fecha, int $programacionId = 0): void
    {
        $programacion = $this->resolverProgramacionRuta($cliente, $fecha, $programacionId);
        if (! $programacion || $programacion->estado === RutaClienteProgramacion::STATUS_OMITIDA) {
            return;
        }

        $programacion->update(['estado' => RutaClienteProgramacion::STATUS_REALIZADA]);
    }

    private function marcarProgramacionNoRealizada(Cliente $cliente, string $fecha, int $programacionId = 0): void
    {
        $programacion = $this->resolverProgramacionRuta($cliente, $fecha, $programacionId);
        if (! $programacion || in_array($programacion->estado, [RutaClienteProgramacion::STATUS_REALIZADA, RutaClienteProgramacion::STATUS_OMITIDA], true)) {
            return;
        }

        $programacion->update(['estado' => RutaClienteProgramacion::STATUS_NO_REALIZADA]);
    }

    private function resolverProgramacionRuta(Cliente $cliente, string $fecha, int $programacionId = 0): ?RutaClienteProgramacion
    {
        if ($programacionId > 0) {
            return RutaClienteProgramacion::query()->find($programacionId);
        }

        return RutaClienteProgramacion::query()
            ->where('cliente_id', $cliente->id)
            ->whereDate('programado_para', $fecha)
            ->whereIn('estado', [
                RutaClienteProgramacion::STATUS_PENDIENTE,
                RutaClienteProgramacion::STATUS_EN_PROGRESO,
                RutaClienteProgramacion::STATUS_NO_REALIZADA,
            ])
            ->orderBy('orden')
            ->orderBy('hora_estimada')
            ->first();
    }

    private function generarNumero(): string
    {
        $ultimoNumero = Venta::withTrashed()
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('numero');

        $next = 1;
        if (preg_match('/^V-(\d+)$/', (string) $ultimoNumero, $matches) === 1) {
            $next = ((int) $matches[1]) + 1;
        } elseif ($ultimoNumero !== null) {
            $next = ((int) Venta::withTrashed()->max('id')) + 1;
        }

        do {
            $numero = 'V-' . str_pad((string) $next, 8, '0', STR_PAD_LEFT);
            $next++;
        } while (Venta::withTrashed()->where('numero', $numero)->exists());

        return $numero;
    }
}
