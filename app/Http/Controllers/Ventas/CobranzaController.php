<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Controller;
use App\Models\Caja\Caja;
use App\Models\Caja\MovimientoCaja;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Cobranza;
use App\Models\Ventas\CuentaCobro;
use App\Models\Ventas\RutaVenta;
use App\Models\Ventas\Venta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class CobranzaController extends Controller
{
    private array $columnasExport = [
        'numero' => 'NUMERO',
        'fecha' => 'FECHA',
        'cliente' => 'CLIENTE',
        'empresa' => 'EMPRESA',
        'telefono' => 'TELEFONO',
        'vendedor' => 'VENDEDOR',
        'tipo' => 'TIPO',
        'estado' => 'ESTADO',
        'total' => 'TOTAL',
        'monto_pagado' => 'MONTO_PAGADO',
        'saldo' => 'SALDO',
        'ultima_cobranza_fecha' => 'ULTIMA_COBRANZA_FECHA',
        'ultima_cobranza_monto' => 'ULTIMA_COBRANZA_MONTO',
    ];

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $estado = trim((string) $request->query('estado', ''));
        $tipo = 'credito';
        $situacion = trim((string) $request->query('situacion', ''));
        $fechaVentaDesde = trim((string) $request->query('fecha_venta_desde', ''));
        $fechaVentaHasta = trim((string) $request->query('fecha_venta_hasta', ''));
        $fechaPagoDesde = trim((string) $request->query('fecha_pago_desde', ''));
        $fechaPagoHasta = trim((string) $request->query('fecha_pago_hasta', ''));
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $rutaId = (int) $request->query('ruta_id', 0);
        $mostrarDetalleClientes = $q !== ''
            || $fechaVentaDesde !== ''
            || $fechaVentaHasta !== ''
            || $fechaPagoDesde !== ''
            || $fechaPagoHasta !== '';

        $ventasBase = $this->queryCobranzas($request);

        $ventas = collect();
        $clientesCobranza = collect();
        $resumen = [
            'clientes' => 0,
            'ventas_credito' => 0,
            'monto_total' => 0.0,
            'saldo_total' => 0.0,
            'cobrado_total' => 0.0,
        ];

        if ($mostrarDetalleClientes) {
            $ventas = (clone $ventasBase)
                ->with([
                    'cliente:id,nombre,company_name,telefono,ruta_venta_id',
                    'cliente.rutaVenta:id,nombre,vendedor_id',
                    'vendedor:id,name,first_name,last_name',
                    'cobranzas' => fn ($q2) => $q2
                        ->with('cuentaCobro')
                        ->when($fechaPagoDesde !== '', fn ($sub) => $sub->whereDate('fecha', '>=', $fechaPagoDesde))
                        ->when($fechaPagoHasta !== '', fn ($sub) => $sub->whereDate('fecha', '<=', $fechaPagoHasta))
                        ->latest('fecha')
                        ->latest('id'),
                ])
                ->orderBy('cliente_id')
                ->orderByDesc('fecha')
                ->orderByDesc('id')
                ->get();

            $resumen = [
                'clientes' => (int) $ventas->pluck('cliente_id')->filter()->unique()->count(),
                'ventas_credito' => (int) $ventas->count(),
                'monto_total' => (float) $ventas->sum('total'),
                'saldo_total' => (float) $ventas->sum('saldo'),
                'cobrado_total' => (float) $ventas->sum('monto_pagado'),
            ];

            $clientesCobranza = $ventas
                ->groupBy(fn ($venta) => (int) ($venta->cliente_id ?? 0))
                ->map(function ($ventasCliente) {
                    $cliente = $ventasCliente->first()?->cliente;

                    $historialPagos = $ventasCliente
                        ->flatMap(function ($venta) {
                            return $venta->cobranzas->map(function ($cobranza) use ($venta) {
                                $fecha = $cobranza->fecha ? \Illuminate\Support\Carbon::parse($cobranza->fecha) : null;

                                return [
                                    'fecha' => $fecha,
                                    'fecha_label' => $fecha?->format('d/m/Y') ?? '-',
                                    'monto' => (float) $cobranza->monto,
                                    'metodo' => (string) ($cobranza->metodo ?? ''),
                                    'cuenta' => (string) ($cobranza->cuentaCobro?->nombre ?? ''),
                                    'observacion' => (string) ($cobranza->observacion ?? ''),
                                    'venta_numero' => (string) ($venta->numero ?? ''),
                                    'sort_key' => $fecha?->timestamp ?? 0,
                                    'id' => (int) $cobranza->id,
                                ];
                            });
                        })
                        ->sortByDesc(fn ($item) => sprintf('%010d-%010d', $item['sort_key'], $item['id']))
                        ->values();

                    return [
                        'cliente_id' => (int) ($cliente?->id ?? 0),
                        'cliente_nombre' => (string) ($cliente?->nombre ?? 'Sin cliente'),
                        'cliente_empresa' => (string) ($cliente?->company_name ?? ''),
                        'cliente_telefono' => (string) ($cliente?->telefono ?? ''),
                        'ruta_nombre' => (string) ($cliente?->rutaVenta?->nombre ?? ''),
                        'ventas' => $ventasCliente->values(),
                        'ventas_count' => (int) $ventasCliente->count(),
                        'total_credito' => (float) $ventasCliente->sum('total'),
                        'total_cobrado' => (float) $ventasCliente->sum('monto_pagado'),
                        'total_debe' => (float) $ventasCliente->sum('saldo'),
                        'historial_pagos' => $historialPagos,
                    ];
                })
                ->sortBy(fn ($clienteItem) => mb_strtolower($clienteItem['cliente_nombre']))
                ->values();
        }

        $cuentasCobro = CuentaCobro::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $vendedores = User::query()
            ->where(function ($query) {
                $query->whereIn('id', Venta::query()->select('vendedor_id')->whereNotNull('vendedor_id')->distinct())
                    ->orWhereIn('id', RutaVenta::query()->select('vendedor_id')->whereNotNull('vendedor_id')->distinct());
            })
            ->orderBy('name')
            ->get(['id', 'name', 'first_name', 'last_name']);

        $rutas = RutaVenta::query()
            ->with('vendedor:id,name,first_name,last_name')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'vendedor_id']);

        $clientesReporte = $this->queryClientesCartera($request)
            ->orderBy('ruta_nombre')
            ->orderBy('cliente_nombre')
            ->get();

        return view('ventas.cobranzas.index', compact(
            'ventas',
            'q',
            'estado',
            'tipo',
            'situacion',
            'fechaVentaDesde',
            'fechaVentaHasta',
            'fechaPagoDesde',
            'fechaPagoHasta',
            'vendedorId',
            'rutaId',
            'resumen',
            'cuentasCobro',
            'vendedores',
            'rutas',
            'clientesReporte',
            'mostrarDetalleClientes',
            'clientesCobranza'
        ));
    }

    public function reporteCartera(Request $request): Response
    {
        $clienteIds = collect((array) $request->query('cliente_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        $q = trim((string) $request->query('q', ''));
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $rutaId = (int) $request->query('ruta_id', 0);

        $rows = $this->queryClientesCartera($request)
            ->when($clienteIds !== [], fn ($query) => $query->whereIn('clientes.id', $clienteIds))
            ->orderBy('ruta_nombre')
            ->orderBy('cliente_nombre')
            ->get();

        return response()->view('ventas.cobranzas.reporte_cartera', [
            'rows' => $rows,
            'q' => $q,
            'vendedorId' => $vendedorId,
            'rutaId' => $rutaId,
            'clienteIds' => $clienteIds,
            'vendedorNombre' => $rows->map(fn ($row) => trim((string) ($row->vendedor_nombre_compuesto ?: $row->vendedor_nombre_base ?: '')))->filter()->unique()->implode(', '),
            'rutaNombre' => $rows->pluck('ruta_nombre')->filter()->unique()->implode(', '),
            'fechaGeneracion' => now(),
        ]);
    }

    public function reportePagosDeuda(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $estado = trim((string) $request->query('estado', ''));
        $tipo = trim((string) $request->query('tipo', ''));
        $situacion = trim((string) $request->query('situacion', ''));
        $fechaVentaDesde = trim((string) $request->query('fecha_venta_desde', ''));
        $fechaVentaHasta = trim((string) $request->query('fecha_venta_hasta', ''));
        $fechaPagoDesde = trim((string) $request->query('fecha_pago_desde', ''));
        $fechaPagoHasta = trim((string) $request->query('fecha_pago_hasta', ''));
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $rutaId = (int) $request->query('ruta_id', 0);

        $pagos = Cobranza::query()
            ->join('ventas', 'ventas.id', '=', 'cobranzas.venta_id')
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->leftJoin('rutas_ventas', 'rutas_ventas.id', '=', 'clientes.ruta_venta_id')
            ->leftJoin('users as vendedores', 'vendedores.id', '=', 'ventas.vendedor_id')
            ->where('ventas.estado', 'confirmada')
            ->where('ventas.tipo', 'credito')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('ventas.numero', 'like', "%{$q}%")
                        ->orWhere('clientes.nombre', 'like', "%{$q}%")
                        ->orWhere('clientes.company_name', 'like', "%{$q}%")
                        ->orWhere('clientes.telefono', 'like', "%{$q}%");
                });
            })
            ->when($fechaVentaDesde !== '', fn ($query) => $query->whereDate('ventas.fecha', '>=', $fechaVentaDesde))
            ->when($fechaVentaHasta !== '', fn ($query) => $query->whereDate('ventas.fecha', '<=', $fechaVentaHasta))
            ->when($fechaPagoDesde !== '', fn ($query) => $query->whereDate('cobranzas.fecha', '>=', $fechaPagoDesde))
            ->when($fechaPagoHasta !== '', fn ($query) => $query->whereDate('cobranzas.fecha', '<=', $fechaPagoHasta))
            ->when(in_array($estado, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('ventas.estado', $estado))
            ->when($tipo === 'credito', fn ($query) => $query->where('ventas.tipo', 'credito'))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
            ->orderByDesc('cobranzas.fecha')
            ->orderByDesc('cobranzas.id')
            ->get([
                'ventas.id as venta_id',
                'cobranzas.fecha as fecha_cobro',
                'cobranzas.monto as monto_cobrado',
                'cobranzas.metodo',
                'cobranzas.observacion',
                'ventas.numero as venta_numero',
                'ventas.fecha as venta_fecha',
                'ventas.total as venta_total',
                'ventas.saldo as venta_saldo',
                'clientes.nombre as cliente_nombre',
                'clientes.company_name as cliente_empresa',
                'clientes.telefono as cliente_telefono',
                'rutas_ventas.nombre as ruta_nombre',
                DB::raw('CONCAT_WS(" ", NULLIF(vendedores.first_name, ""), NULLIF(vendedores.last_name, "")) as vendedor_nombre_compuesto'),
                'vendedores.name as vendedor_nombre_base',
            ]);

        $pagosPorVenta = $pagos
            ->groupBy('venta_id')
            ->map(function ($items) {
                $primero = $items->first();
                return [
                    'venta_id' => (int) $primero->venta_id,
                    'venta_numero' => (string) $primero->venta_numero,
                    'cliente_nombre' => (string) $primero->cliente_nombre,
                    'cliente_empresa' => (string) ($primero->cliente_empresa ?? ''),
                    'ruta_nombre' => (string) ($primero->ruta_nombre ?? ''),
                    'vendedor_nombre' => trim((string) ($primero->vendedor_nombre_compuesto ?: $primero->vendedor_nombre_base ?: 'Sin vendedor')),
                    'monto_pagado' => (float) $items->sum('monto_cobrado'),
                    'saldo_actual' => (float) $primero->venta_saldo,
                    'pagos_count' => (int) $items->count(),
                    'ultimo_pago' => $items->max('fecha_cobro'),
                    'pagos_historial' => $items->map(function ($pago) {
                        $fechaPago = $pago->fecha_cobro
                            ? \Illuminate\Support\Carbon::parse($pago->fecha_cobro)->format('d/m/Y')
                            : '-';

                        return $fechaPago . ' Bs ' . number_format((float) $pago->monto_cobrado, 2) . ($pago->metodo ? ' (' . $pago->metodo . ')' : '');
                    })->implode(' | '),
                ];
            })
            ->sortByDesc('ultimo_pago')
            ->values();

        return response()->view('ventas.cobranzas.reporte_pagos_deuda', [
            'pagos' => $pagos,
            'q' => $q,
            'estado' => $estado,
            'tipo' => $tipo,
            'situacion' => $situacion,
            'fechaVentaDesde' => $fechaVentaDesde,
            'fechaVentaHasta' => $fechaVentaHasta,
            'fechaPagoDesde' => $fechaPagoDesde,
            'fechaPagoHasta' => $fechaPagoHasta,
            'vendedorId' => $vendedorId,
            'rutaId' => $rutaId,
            'fechaGeneracion' => now(),
            'pagosPorVenta' => $pagosPorVenta,
        ]);
    }

    public function exportarXlsx(Request $request): Response
    {
        $columns = collect((array) $request->input('columns', $request->query('columns', [])))
            ->filter(fn ($c) => array_key_exists((string) $c, $this->columnasExport))
            ->values()
            ->all();
        if ($columns === []) {
            $columns = array_keys($this->columnasExport);
        }

        $fechaPagoDesde = trim((string) $request->input('fecha_pago_desde', $request->query('fecha_pago_desde', '')));
        $fechaPagoHasta = trim((string) $request->input('fecha_pago_hasta', $request->query('fecha_pago_hasta', '')));

        $ventas = $this->queryCobranzas($request)
            ->with([
                'cliente:id,nombre,company_name,telefono',
                'vendedor:id,name,first_name,last_name',
                'cobranzas' => fn ($q) => $q
                    ->with('cuentaCobro')
                    ->when($fechaPagoDesde !== '', fn ($sub) => $sub->whereDate('fecha', '>=', $fechaPagoDesde))
                    ->when($fechaPagoHasta !== '', fn ($sub) => $sub->whereDate('fecha', '<=', $fechaPagoHasta))
                    ->latest('fecha')
                    ->latest('id')
            ])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        $rows = [array_map(fn ($col) => $this->columnasExport[$col], $columns)];
        foreach ($ventas as $venta) {
            $rows[] = array_map(fn ($col) => $this->valorColumna($venta, $col), $columns);
        }

        $sheetXml = $this->buildXlsxSheetXml($rows);
        $files = $this->xlsxFiles($sheetXml, 'Cobranzas');
        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="cobranzas_export.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    public function exportarPdf(Request $request): Response
    {
        $columns = collect((array) $request->input('columns', []))
            ->filter(fn ($c) => array_key_exists((string) $c, $this->columnasExport))
            ->values()
            ->all();
        if ($columns === []) {
            $columns = array_keys($this->columnasExport);
        }

        $fechaPagoDesde = trim((string) $request->input('fecha_pago_desde', $request->query('fecha_pago_desde', '')));
        $fechaPagoHasta = trim((string) $request->input('fecha_pago_hasta', $request->query('fecha_pago_hasta', '')));

        $ventas = $this->queryCobranzas($request)
            ->with([
                'cliente:id,nombre,company_name,telefono',
                'vendedor:id,name,first_name,last_name',
                'cobranzas' => fn ($q) => $q
                    ->with('cuentaCobro')
                    ->when($fechaPagoDesde !== '', fn ($sub) => $sub->whereDate('fecha', '>=', $fechaPagoDesde))
                    ->when($fechaPagoHasta !== '', fn ($sub) => $sub->whereDate('fecha', '<=', $fechaPagoHasta))
                    ->latest('fecha')
                    ->latest('id')
            ])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get();

        return response()->view('ventas.cobranzas.export_pdf', [
            'ventas' => $ventas,
            'columns' => $columns,
            'columnasExport' => $this->columnasExport,
            'q' => trim((string) $request->input('q', $request->query('q', ''))),
            'estado' => trim((string) $request->input('estado', $request->query('estado', ''))),
            'tipo' => trim((string) $request->input('tipo', $request->query('tipo', ''))),
            'situacion' => trim((string) $request->input('situacion', $request->query('situacion', 'por_cobrar'))),
            'fechaVentaDesde' => trim((string) $request->input('fecha_venta_desde', $request->query('fecha_venta_desde', ''))),
            'fechaVentaHasta' => trim((string) $request->input('fecha_venta_hasta', $request->query('fecha_venta_hasta', ''))),
            'fechaPagoDesde' => $fechaPagoDesde,
            'fechaPagoHasta' => $fechaPagoHasta,
        ]);
    }

    public function store(Request $request, Venta $venta): RedirectResponse
    {
        if ($venta->estado !== 'confirmada') {
            return back()->with('warning', 'Solo se pueden registrar cobranzas en ventas confirmadas.');
        }

        if ((float) $venta->saldo <= 0) {
            return back()->with('warning', 'Esta venta ya no tiene saldo pendiente.');
        }

        $data = $this->validateCobranzaData($request);
        $metodo = trim((string) ($data['metodo'] ?? ''));
        $cuentaCobroId = (int) ($data['cuenta_cobro_id'] ?? 0);
        if (in_array($metodo, ['QR', 'TRANSFERENCIA', 'DEPOSITO'], true) && $cuentaCobroId <= 0) {
            return back()->with('warning', 'Cuando el cobro es por QR, transferencia o deposito debes indicar la cuenta de destino.')->withInput();
        }

        $monto = round((float) $data['monto'], 2);
        $saldoActual = round((float) $venta->saldo, 2);
        if ($monto > $saldoActual) {
            return back()->with('warning', 'El monto del cobro no puede superar el saldo pendiente de Bs ' . number_format($saldoActual, 2) . '.');
        }

        try {
            $cajaNombre = null;
            DB::transaction(function () use ($venta, $data, $monto, $saldoActual, $metodo, $cuentaCobroId, &$cajaNombre) {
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
                    throw new \RuntimeException('El monto del cobro no puede superar el saldo pendiente de Bs ' . number_format($saldoVigente, 2) . '.');
                }

                $this->aplicarCobranzaVenta($ventaActual, $data, $monto);
                $cajaNombre = $this->registrarIngresoCaja($monto, 'Cobranza venta ' . $ventaActual->numero);
            });
        } catch (Throwable $e) {
            return back()->with('warning', 'No se pudo registrar la cobranza: ' . $e->getMessage());
        }

        $message = 'Cobranza registrada correctamente.';
        if ($cajaNombre) {
            $message .= ' Ingreso registrado en caja: ' . $cajaNombre . '.';
        } else {
            $message .= ' No habia caja abierta para registrar el ingreso.';
        }

        return back()->with('success', $message);
    }

    public function storeCliente(Request $request, Cliente $cliente): RedirectResponse
    {
        $data = $this->validateCobranzaData($request);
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
            return back()->with('warning', 'Debes indicar las ventas del cliente a las que se aplicara el cobro.')->withInput();
        }

        $montosPorVenta = collect((array) $request->input('montos', []))
            ->mapWithKeys(fn ($montoItem, $ventaId) => [(int) $ventaId => round((float) $montoItem, 2)]);

        try {
            $cajaNombre = null;
            $ventasAplicadas = 0;
            $montoTotal = 0.0;

            DB::transaction(function () use ($cliente, $ventaIds, $montosPorVenta, $data, &$cajaNombre, &$ventasAplicadas, &$montoTotal) {
                $ventas = Venta::query()
                    ->whereIn('id', $ventaIds)
                    ->where('cliente_id', $cliente->id)
                    ->where('tipo', 'credito')
                    ->where('estado', 'confirmada')
                    ->where('saldo', '>', 0)
                    ->orderBy('fecha')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($ventas->isEmpty()) {
                    throw new \RuntimeException('El cliente no tiene ventas pendientes disponibles para cobrar con ese filtro.');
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

                    $this->aplicarCobranzaVenta($venta, $data, $montoAplicado);
                    $ventasAplicadas++;
                    $montoTotal = round($montoTotal + $montoAplicado, 2);
                }

                if ($ventasAplicadas === 0 || $montoTotal <= 0) {
                    throw new \RuntimeException('Debes indicar un monto mayor a cero en al menos una venta seleccionada.');
                }

                $cajaNombre = $this->registrarIngresoCaja(
                    $montoTotal,
                    'Cobranza cliente ' . ($cliente->nombre ?: ('#' . $cliente->id)) . ' (' . $ventasAplicadas . ' ventas)'
                );
            });
        } catch (Throwable $e) {
            return back()->with('warning', 'No se pudo registrar la cobranza del cliente: ' . $e->getMessage())->withInput();
        }

        $message = 'Cobranza del cliente registrada correctamente. Se distribuyo en ' . $ventasAplicadas . ' ventas.';
        if ($cajaNombre) {
            $message .= ' Ingreso registrado en caja: ' . $cajaNombre . '.';
        } else {
            $message .= ' No habia caja abierta para registrar el ingreso.';
        }

        return back()->with('success', $message);
    }

    public function storeCuentaCobro(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:120'],
            'detalle' => ['nullable', 'string', 'max:255'],
        ], [
            'nombre.required' => 'El nombre de la cuenta es obligatorio.',
        ]);

        CuentaCobro::create([
            'nombre' => trim((string) $data['nombre']),
            'detalle' => trim((string) ($data['detalle'] ?? '')) ?: null,
            'activo' => true,
        ]);

        return back()->with('success', 'Cuenta de cobro agregada correctamente.');
    }

    public function sugerencias(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $clientes = Venta::query()
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->where('ventas.tipo', 'credito')
            ->where('ventas.estado', 'confirmada')
            ->where(function ($query) use ($q) {
                $query->where('clientes.nombre', 'like', "%{$q}%")
                    ->orWhere('clientes.company_name', 'like', "%{$q}%")
                    ->orWhere('clientes.telefono', 'like', "%{$q}%");
            })
            ->groupBy('clientes.id', 'clientes.nombre', 'clientes.company_name', 'clientes.telefono')
            ->orderBy('clientes.nombre')
            ->limit(8)
            ->get([
                'clientes.id',
                'clientes.nombre',
                'clientes.company_name',
                'clientes.telefono',
            ]);

        return response()->json($clientes->map(function ($cliente) {
            return [
                'id' => (int) $cliente->id,
                'cliente' => (string) ($cliente->nombre ?? ''),
                'empresa' => (string) ($cliente->company_name ?? ''),
                'telefono' => (string) ($cliente->telefono ?? ''),
            ];
        })->values());
    }

    private function queryCobranzas(Request $request)
    {
        $q = trim((string) $request->input('q', $request->query('q', '')));
        $estado = trim((string) $request->input('estado', $request->query('estado', '')));
        $situacion = trim((string) $request->input('situacion', $request->query('situacion', '')));
        $fechaVentaDesde = trim((string) $request->input('fecha_venta_desde', $request->query('fecha_venta_desde', '')));
        $fechaVentaHasta = trim((string) $request->input('fecha_venta_hasta', $request->query('fecha_venta_hasta', '')));
        $fechaPagoDesde = trim((string) $request->input('fecha_pago_desde', $request->query('fecha_pago_desde', '')));
        $fechaPagoHasta = trim((string) $request->input('fecha_pago_hasta', $request->query('fecha_pago_hasta', '')));
        $vendedorId = (int) $request->input('vendedor_id', $request->query('vendedor_id', 0));
        $rutaId = (int) $request->input('ruta_id', $request->query('ruta_id', 0));

        return Venta::query()
            ->where('tipo', 'credito')
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('cliente', function ($clienteQuery) use ($q) {
                    $clienteQuery->where('nombre', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%")
                        ->orWhere('telefono', 'like', "%{$q}%");
                });
            })
            ->when(in_array($estado, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('estado', $estado))
            ->when($fechaVentaDesde !== '', fn ($query) => $query->whereDate('fecha', '>=', $fechaVentaDesde))
            ->when($fechaVentaHasta !== '', fn ($query) => $query->whereDate('fecha', '<=', $fechaVentaHasta))
            ->when($fechaPagoDesde !== '' || $fechaPagoHasta !== '', function ($query) use ($fechaPagoDesde, $fechaPagoHasta) {
                $query->whereHas('cobranzas', function ($cobranzaQuery) use ($fechaPagoDesde, $fechaPagoHasta) {
                    $cobranzaQuery
                        ->when($fechaPagoDesde !== '', fn ($sub) => $sub->whereDate('fecha', '>=', $fechaPagoDesde))
                        ->when($fechaPagoHasta !== '', fn ($sub) => $sub->whereDate('fecha', '<=', $fechaPagoHasta));
                });
            })
            ->when($vendedorId > 0, fn ($query) => $query->where('vendedor_id', $vendedorId))
            ->when($rutaId > 0, fn ($query) => $query->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $rutaId)))
            ->when($situacion !== '', function ($query) use ($situacion) {
                match ($situacion) {
                    'por_cobrar' => $query->where('saldo', '>', 0)->where('estado', 'confirmada'),
                    'pagadas' => $query->where('saldo', '<=', 0)->where('estado', 'confirmada'),
                    'anuladas' => $query->where('estado', 'anulada'),
                    default => null,
                };
            });
    }

    private function queryClientesCartera(Request $request)
    {
        $q = trim((string) $request->input('q', $request->query('q', '')));
        $vendedorId = (int) $request->input('vendedor_id', $request->query('vendedor_id', 0));
        $rutaId = (int) $request->input('ruta_id', $request->query('ruta_id', 0));

        return Venta::query()
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->leftJoin('rutas_ventas', 'rutas_ventas.id', '=', 'clientes.ruta_venta_id')
            ->leftJoin('users as vendedores', 'vendedores.id', '=', 'ventas.vendedor_id')
            ->where('ventas.estado', 'confirmada')
            ->where('ventas.tipo', 'credito')
            ->where('ventas.saldo', '>', 0)
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('ventas.numero', 'like', "%{$q}%")
                        ->orWhere('clientes.nombre', 'like', "%{$q}%")
                        ->orWhere('clientes.company_name', 'like', "%{$q}%")
                        ->orWhere('clientes.telefono', 'like', "%{$q}%");
                });
            })
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
            ->groupBy(
                'clientes.id',
                'clientes.nombre',
                'clientes.company_name',
                'clientes.telefono',
                'clientes.ruta_venta_id',
                'ventas.vendedor_id',
                'rutas_ventas.nombre',
                'vendedores.first_name',
                'vendedores.last_name',
                'vendedores.name'
            )
            ->selectRaw('
                clientes.id as cliente_id,
                clientes.nombre as cliente_nombre,
                clientes.company_name as cliente_empresa,
                clientes.telefono as cliente_telefono,
                ventas.vendedor_id as vendedor_id,
                clientes.ruta_venta_id as ruta_id,
                rutas_ventas.nombre as ruta_nombre,
                CONCAT_WS(" ", NULLIF(vendedores.first_name, ""), NULLIF(vendedores.last_name, "")) as vendedor_nombre_compuesto,
                vendedores.name as vendedor_nombre_base,
                COUNT(ventas.id) as ventas_pendientes,
                SUM(ventas.total) as monto_credito,
                SUM(ventas.monto_pagado) as monto_cobrado,
                SUM(ventas.saldo) as saldo_total,
                MIN(ventas.fecha) as fecha_credito,
                MAX(ventas.fecha) as ultima_venta,
                GROUP_CONCAT(ventas.numero ORDER BY ventas.fecha ASC SEPARATOR ", ") as ventas_numeros
            ');
    }

    private function valorColumna(Venta $venta, string $col): string
    {
        $ultima = $venta->cobranzas->first();
        return match ($col) {
            'numero' => (string) $venta->numero,
            'fecha' => (string) optional($venta->fecha)->format('Y-m-d'),
            'cliente' => (string) ($venta->cliente?->nombre ?? ''),
            'empresa' => (string) ($venta->cliente?->company_name ?? ''),
            'telefono' => (string) ($venta->cliente?->telefono ?? ''),
            'vendedor' => (string) ($venta->vendedor?->display_name ?? $venta->vendedor?->name ?? ''),
            'tipo' => (string) strtoupper((string) $venta->tipo),
            'estado' => (string) $venta->estado,
            'total' => number_format((float) $venta->total, 2, '.', ''),
            'monto_pagado' => number_format((float) $venta->monto_pagado, 2, '.', ''),
            'saldo' => number_format((float) $venta->saldo, 2, '.', ''),
            'ultima_cobranza_fecha' => (string) optional($ultima?->fecha)->format('Y-m-d'),
            'ultima_cobranza_monto' => number_format((float) ($ultima?->monto ?? 0), 2, '.', ''),
            default => '',
        };
    }

    private function validateCobranzaData(Request $request): array
    {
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

        return $data;
    }

    private function aplicarCobranzaVenta(Venta $venta, array $data, float $monto): void
    {
        $montoAplicado = round($monto, 2);
        $saldoVigente = round((float) $venta->saldo, 2);

        Cobranza::create([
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
    }

    private function registrarIngresoCaja(float $monto, string $concepto): ?string
    {
        $actorId = $this->actorId();

        $caja = Caja::query()
            ->where('estado', 'abierta')
            ->where(function ($q) use ($actorId) {
                $q->where('usuario_id', $actorId)
                    ->orWhereNull('usuario_id');
            })
            ->orderByRaw('CASE WHEN usuario_id = ? THEN 0 ELSE 1 END', [$actorId])
            ->orderByDesc('id')
            ->first();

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

    private function xlsxFiles(string $sheetXml, string $sheetName): array
    {
        return [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . htmlspecialchars($sheetName, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="1"><font><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="1"><fill><patternFill patternType="none"/></fill></fills>'
            . '<borders count="1"><border/></borders>'
            . '<cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="1"><xf xfId="0"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>',
            'xl/worksheets/sheet1.xml' => $sheetXml,
        ];
    }

    private function buildXlsxSheetXml(array $rows): string
    {
        $rowCount = count($rows);
        $colCount = 0;
        foreach ($rows as $row) {
            $colCount = max($colCount, count($row));
        }
        $lastCell = $this->columnLetter(max(1, $colCount)) . max(1, $rowCount);

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="A1:' . $lastCell . '"/>'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/>'
            . '<sheetData>';

        foreach ($rows as $rIndex => $row) {
            $r = $rIndex + 1;
            $xml .= '<row r="' . $r . '">';
            foreach ($row as $cIndex => $value) {
                $c = $cIndex + 1;
                $cellRef = $this->columnLetter($c) . $r;
                $safe = htmlspecialchars((string) $value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
                $xml .= '<c r="' . $cellRef . '" t="inlineStr"><is><t>' . $safe . '</t></is></c>';
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData></worksheet>';

        return $xml;
    }

    private function columnLetter(int $index): string
    {
        $letter = '';
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $index = intdiv($index - 1, 26);
        }
        return $letter;
    }

    private function buildZipWithoutExtension(array $files): string
    {
        $offset = 0;
        $localParts = '';
        $centralParts = '';

        [$dosTime, $dosDate] = $this->dosDateTime();
        foreach ($files as $name => $content) {
            $name = str_replace('\\', '/', (string) $name);
            $content = (string) $content;
            $crc = crc32($content);
            $size = strlen($content);

            $localHeader = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, $dosTime, $dosDate, $crc, $size, $size, strlen($name), 0);
            $localParts .= $localHeader . $name . $content;

            $centralHeader = pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, $dosTime, $dosDate, $crc, $size, $size, strlen($name), 0, 0, 0, 0, 0, $offset);
            $centralParts .= $centralHeader . $name;
            $offset += strlen($localHeader) + strlen($name) + $size;
        }

        $centralSize = strlen($centralParts);
        $end = pack('VvvvvVVv', 0x06054b50, 0, 0, count($files), count($files), $centralSize, $offset, 0);

        return $localParts . $centralParts . $end;
    }

    private function dosDateTime(): array
    {
        $dt = now();
        $year = max(1980, (int) $dt->format('Y'));
        $month = (int) $dt->format('n');
        $day = (int) $dt->format('j');
        $hour = (int) $dt->format('G');
        $minute = (int) $dt->format('i');
        $second = (int) $dt->format('s');

        $dosTime = ($hour << 11) | ($minute << 5) | intdiv($second, 2);
        $dosDate = (($year - 1980) << 9) | ($month << 5) | $day;

        return [$dosTime, $dosDate];
    }
}
