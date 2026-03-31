<?php

namespace App\Http\Controllers\Ventas;

use App\Http\Controllers\Concerns\InteractsWithSimpleSheets;
use App\Http\Controllers\Controller;
use App\Models\Caja\Caja;
use App\Models\Caja\MovimientoCaja;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Cobranza;
use App\Models\Ventas\CobranzaManualCliente;
use App\Models\Ventas\CuentaCobro;
use App\Models\Ventas\RutaVenta;
use App\Models\Ventas\Venta;
use App\Services\CobranzaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class CobranzaController extends Controller
{
    use InteractsWithSimpleSheets;

    public function __construct(
        private readonly CobranzaService $cobranzaService,
    ) {
    }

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
            || $estado !== ''
            || $situacion !== ''
            || $fechaVentaDesde !== ''
            || $fechaVentaHasta !== ''
            || $fechaPagoDesde !== ''
            || $fechaPagoHasta !== ''
            || $vendedorId > 0
            || $rutaId > 0;

        $ventasBase = $this->queryCobranzas($request);

        $ventas = collect();
        $clientesCobranza = collect();
        $resumen = [
            'clientes' => 0,
            'ventas_credito' => 0,
            'ventas_pendientes' => 0,
            'ventas_pagadas' => 0,
            'monto_total' => 0.0,
            'saldo_total' => 0.0,
            'cobrado_total' => 0.0,
        ];

        if ($mostrarDetalleClientes) {
            $ventas = (clone $ventasBase)
                ->with([
                    'cliente:id,nombre,company_name,telefono,ruta_venta_id,deuda_manual',
                    'cliente.rutaVenta:id,nombre,vendedor_id',
                    'cliente.cobranzasManual' => fn ($q2) => $q2
                        ->with('cuentaCobro')
                        ->when($fechaPagoDesde !== '', fn ($sub) => $sub->whereDate('fecha', '>=', $fechaPagoDesde))
                        ->when($fechaPagoHasta !== '', fn ($sub) => $sub->whereDate('fecha', '<=', $fechaPagoHasta))
                        ->latest('fecha')
                        ->latest('id'),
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
                'ventas_pendientes' => (int) $ventas->filter(fn ($venta) => (float) ($venta->saldo ?? 0) > 0.009)->count(),
                'ventas_pagadas' => (int) $ventas->filter(fn ($venta) => (float) ($venta->saldo ?? 0) <= 0.009)->count(),
                'monto_total' => (float) $ventas->sum('total'),
                'saldo_total' => (float) $ventas->sum('saldo'),
                'cobrado_total' => (float) $ventas->sum('monto_pagado'),
            ];

            $clientesCobranza = $ventas
                ->groupBy(fn ($venta) => (int) ($venta->cliente_id ?? 0))
                ->map(function ($ventasCliente) {
                    $cliente = $ventasCliente->first()?->cliente;

                    $historialPagosVentas = $ventasCliente
                        ->flatMap(function ($venta) {
                            return $venta->cobranzas->map(function ($cobranza) use ($venta) {
                                $fecha = $cobranza->fecha ? \Illuminate\Support\Carbon::parse($cobranza->fecha) : null;

                                return [
                                    'fecha' => $fecha,
                                    'fecha_label' => $fecha?->format('d/m/Y') ?? '-',
                                    'monto' => (float) $cobranza->monto,
                                    'tipo' => 'Venta',
                                    'metodo' => (string) ($cobranza->metodo ?? ''),
                                    'cuenta' => (string) ($cobranza->cuentaCobro?->nombre ?? ''),
                                    'observacion' => (string) ($cobranza->observacion ?? ''),
                                    'venta_numero' => (string) ($venta->numero ?? ''),
                                    'sort_key' => $fecha?->timestamp ?? 0,
                                    'id' => (int) $cobranza->id,
                                ];
                            });
                        });

                    $historialPagosManual = collect($cliente?->cobranzasManual ?? [])
                        ->map(function ($cobranza) {
                            $fecha = $cobranza->fecha ? \Illuminate\Support\Carbon::parse($cobranza->fecha) : null;

                            return [
                                'fecha' => $fecha,
                                'fecha_label' => $fecha?->format('d/m/Y') ?? '-',
                                'monto' => (float) $cobranza->monto,
                                'tipo' => 'Deuda manual',
                                'metodo' => (string) ($cobranza->metodo ?? ''),
                                'cuenta' => (string) ($cobranza->cuentaCobro?->nombre ?? ''),
                                'observacion' => (string) ($cobranza->observacion ?? ''),
                                'venta_numero' => '',
                                'sort_key' => $fecha?->timestamp ?? 0,
                                'id' => (int) $cobranza->id,
                            ];
                        });

                    $historialPagos = $historialPagosVentas
                        ->concat($historialPagosManual)
                        ->sortByDesc(fn ($item) => sprintf('%010d-%010d', $item['sort_key'], $item['id']))
                        ->values();

                    $deudaManual = (float) ($cliente?->deuda_manual ?? 0);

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
                        'deuda_manual' => $deudaManual,
                        'pendiente_total' => (float) $ventasCliente->sum('saldo') + $deudaManual,
                        'historial_pagos' => $historialPagos,
                    ];
                })
                ->keyBy(fn ($clienteItem) => (int) $clienteItem['cliente_id']);

            $clientesSoloManual = Cliente::query()
                ->with([
                    'rutaVenta:id,nombre,vendedor_id',
                    'cobranzasManual' => fn ($q2) => $q2
                        ->with('cuentaCobro')
                        ->when($fechaPagoDesde !== '', fn ($sub) => $sub->whereDate('fecha', '>=', $fechaPagoDesde))
                        ->when($fechaPagoHasta !== '', fn ($sub) => $sub->whereDate('fecha', '<=', $fechaPagoHasta))
                        ->latest('fecha')
                        ->latest('id'),
                ])
                ->where('deuda_manual', '>', 0)
                ->when(in_array($situacion, ['pagadas', 'anuladas'], true), fn ($query) => $query->whereRaw('1 = 0'))
                ->when($q !== '', function ($query) use ($q) {
                    $query->where(function ($sub) use ($q) {
                        $sub->where('nombre', 'like', "%{$q}%")
                            ->orWhere('company_name', 'like', "%{$q}%")
                            ->orWhere('telefono', 'like', "%{$q}%");
                    });
                })
                ->when($rutaId > 0, fn ($query) => $query->where('ruta_venta_id', $rutaId))
                ->when($vendedorId > 0, fn ($query) => $query->whereHas('rutaVenta', fn ($rutaQuery) => $rutaQuery->where('vendedor_id', $vendedorId)))
                ->when($fechaPagoDesde !== '' || $fechaPagoHasta !== '', function ($query) use ($fechaPagoDesde, $fechaPagoHasta) {
                    $query->whereHas('cobranzasManual', function ($manualQuery) use ($fechaPagoDesde, $fechaPagoHasta) {
                        $manualQuery
                            ->when($fechaPagoDesde !== '', fn ($sub) => $sub->whereDate('fecha', '>=', $fechaPagoDesde))
                            ->when($fechaPagoHasta !== '', fn ($sub) => $sub->whereDate('fecha', '<=', $fechaPagoHasta));
                    });
                })
                ->whereNotIn('id', $clientesCobranza->keys()->all())
                ->orderBy('nombre')
                ->get()
                ->map(function (Cliente $cliente) {
                    $historialPagos = collect($cliente->cobranzasManual ?? [])
                        ->map(function ($cobranza) {
                            $fecha = $cobranza->fecha ? \Illuminate\Support\Carbon::parse($cobranza->fecha) : null;

                            return [
                                'fecha' => $fecha,
                                'fecha_label' => $fecha?->format('d/m/Y') ?? '-',
                                'monto' => (float) $cobranza->monto,
                                'tipo' => 'Deuda manual',
                                'metodo' => (string) ($cobranza->metodo ?? ''),
                                'cuenta' => (string) ($cobranza->cuentaCobro?->nombre ?? ''),
                                'observacion' => (string) ($cobranza->observacion ?? ''),
                                'venta_numero' => '',
                                'sort_key' => $fecha?->timestamp ?? 0,
                                'id' => (int) $cobranza->id,
                            ];
                        })
                        ->sortByDesc(fn ($item) => sprintf('%010d-%010d', $item['sort_key'], $item['id']))
                        ->values();

                    return [
                        'cliente_id' => (int) $cliente->id,
                        'cliente_nombre' => (string) ($cliente->nombre ?? 'Sin cliente'),
                        'cliente_empresa' => (string) ($cliente->company_name ?? ''),
                        'cliente_telefono' => (string) ($cliente->telefono ?? ''),
                        'ruta_nombre' => (string) ($cliente->rutaVenta?->nombre ?? ''),
                        'ventas' => collect(),
                        'ventas_count' => 0,
                        'total_credito' => 0.0,
                        'total_cobrado' => 0.0,
                        'total_debe' => 0.0,
                        'deuda_manual' => (float) ($cliente->deuda_manual ?? 0),
                        'pendiente_total' => (float) ($cliente->deuda_manual ?? 0),
                        'historial_pagos' => $historialPagos,
                    ];
                });

            $clientesCobranza = $clientesCobranza
                ->concat($clientesSoloManual->keyBy(fn ($clienteItem) => (int) $clienteItem['cliente_id']))
                ->sortBy(fn ($clienteItem) => mb_strtolower($clienteItem['cliente_nombre']))
                ->values();

            $resumen['clientes'] = (int) $clientesCobranza->count();
            $resumen['saldo_total'] = (float) $clientesCobranza->sum('total_debe');
            $resumen['deuda_manual_total'] = (float) $clientesCobranza->sum('deuda_manual');
            $resumen['pendiente_total'] = (float) $clientesCobranza->sum('pendiente_total');
        }

        $resumen['deuda_manual_total'] = (float) ($resumen['deuda_manual_total'] ?? 0);
        $resumen['pendiente_total'] = (float) ($resumen['pendiente_total'] ?? ($resumen['saldo_total'] + $resumen['deuda_manual_total']));

        $cuentasCobro = CuentaCobro::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        $vendedores = User::query()
            ->where(function ($query) {
                $query->whereIn('user_type', ['VENDEDOR', 'DISTRIBUIDOR'])
                    ->orWhereIn('id', Venta::query()->select('vendedor_id')->whereNotNull('vendedor_id')->distinct())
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
        $data = $this->validateCobranzaData($request);

        try {
            $cajaNombre = $this->cobranzaService->registrarCobranzaVenta(
                $venta,
                $data,
                (float) $data['monto']
            );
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

        $ventaIds = collect((array) $request->input('venta_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->values()
            ->all();

        $montosPorVenta = collect((array) $request->input('montos', []))
            ->mapWithKeys(fn ($montoItem, $ventaId) => [(int) $ventaId => round((float) $montoItem, 2)]);

        try {
            $resultado = $this->cobranzaService->registrarCobranzaCliente(
                $cliente,
                $data,
                $ventaIds,
                $montosPorVenta->all()
            );
        } catch (Throwable $e) {
            return back()->with('warning', 'No se pudo registrar la cobranza del cliente: ' . $e->getMessage())->withInput();
        }

        $message = 'Cobranza del cliente registrada correctamente. Se distribuyo en ' . $resultado['ventas_aplicadas'] . ' ventas.';
        if ($resultado['caja_nombre']) {
            $message .= ' Ingreso registrado en caja: ' . $resultado['caja_nombre'] . '.';
        } else {
            $message .= ' No habia caja abierta para registrar el ingreso.';
        }

        return back()->with('success', $message);
    }

    public function storeManualCliente(Request $request, Cliente $cliente): RedirectResponse
    {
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

        $payload = [
            'fecha' => $data['fecha'],
            'monto' => (float) $data['monto_manual'],
            'metodo' => trim((string) ($data['metodo_manual'] ?? '')) ?: null,
            'cuenta_cobro_id' => (int) ($data['cuenta_cobro_id_manual'] ?? 0) > 0 ? (int) $data['cuenta_cobro_id_manual'] : null,
            'observacion' => trim((string) ($data['observacion_manual'] ?? '')) ?: null,
        ];

        try {
            $cajaNombre = $this->registrarCobranzaManualCliente($cliente, $payload);
        } catch (Throwable $e) {
            return back()->with('warning', 'No se pudo registrar la cobranza manual del cliente: ' . $e->getMessage())->withInput();
        }

        $message = 'Cobranza manual del cliente registrada correctamente.';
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

    private function registrarCobranzaManualCliente(Cliente $cliente, array $data): ?string
    {
        $this->cobranzaService->assertCuentaCobroRequerida($data);

        $monto = round((float) ($data['monto'] ?? 0), 2);
        $deudaManualActual = round((float) ($cliente->deuda_manual ?? 0), 2);

        if ($deudaManualActual <= 0) {
            throw new \RuntimeException('Este cliente no tiene deuda manual pendiente.');
        }

        if ($monto > $deudaManualActual) {
            throw new \RuntimeException('El cobro manual no puede superar la deuda manual pendiente de Bs ' . number_format($deudaManualActual, 2) . '.');
        }

        return DB::transaction(function () use ($cliente, $data, $monto) {
            $clienteActual = Cliente::query()
                ->whereKey($cliente->id)
                ->lockForUpdate()
                ->first();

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
                'metodo' => trim((string) ($data['metodo'] ?? '')) ?: null,
                'cuenta_cobro_id' => (int) ($data['cuenta_cobro_id'] ?? 0) > 0 ? (int) $data['cuenta_cobro_id'] : null,
                'observacion' => trim((string) ($data['observacion'] ?? '')) ?: null,
                'created_by' => auth()->id(),
            ]);

            $clienteActual->update([
                'deuda_manual' => round($deudaVigente - $monto, 2),
            ]);

            return $this->cobranzaService->registrarIngresoCaja(
                $monto,
                'Cobranza deuda manual cliente ' . ($clienteActual->nombre ?: ('#' . $clienteActual->id))
            );
        });
    }

}
