<?php

namespace App\Http\Controllers\Ventas;

use App\Exceptions\StockInsuficienteException;
use App\Http\Controllers\Concerns\InteractsWithSimpleSheets;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ventas\StoreClienteRequest;
use App\Models\Caja\Caja;
use App\Models\Caja\MovimientoCaja;
use App\Models\Inventario\Almacen;
use App\Models\Inventario\Producto;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Cobranza;
use App\Models\Ventas\CobranzaManualCliente;
use App\Models\Ventas\CuentaCobro;
use App\Models\Ventas\RutaClienteVisita;
use App\Models\Ventas\RutaClienteProgramacion;
use App\Models\Ventas\RutaVenta;
use App\Models\Ventas\Venta;
use App\Services\VentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class RutaMovilController extends Controller
{
    use InteractsWithSimpleSheets;

    public function __construct(
        private readonly VentaService $ventaService,
    ) {
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $ventasFechaDesde = trim((string) $request->query('ventas_fecha_desde', ''));
        $ventasFechaHasta = trim((string) $request->query('ventas_fecha_hasta', ''));
        $ventasQ = trim((string) $request->query('ventas_q', ''));
        $ventasEstado = trim((string) $request->query('ventas_estado', ''));
        $ventasTipo = trim((string) $request->query('ventas_tipo', ''));
        $visitaEstado = trim((string) $request->query('visita_estado', ''));
        $estadosProgramacion = RutaClienteProgramacion::estadosDisponibles();
        $labelsEstadosProgramacion = RutaClienteProgramacion::labelsEstados();
        $buscarVentasRuta = $request->query->has('ventas_buscar');
        $user = $request->user();
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        $rutaVendedor = $user ? RutaVenta::query()->where('vendedor_id', $user->id)->first() : null;

        $clientesQuery = Cliente::query()
            ->with('rutaVenta:id,codigo,nombre')
            ->withSum(['ventas as deuda_total' => function ($query) {
                $query->where('estado', 'confirmada')->where('saldo', '>', 0);
            }], 'saldo')
            ->withMax(['ventas as ultima_venta_fecha' => function ($query) {
                $this->aplicarScopeVentaRuta($query);
            }], 'fecha')
            ->select('clientes.*')
            ->selectSub(
                Venta::query()
                    ->select('numero')
                    ->whereColumn('cliente_id', 'clientes.id')
                    ->where(function ($query) {
                        $this->aplicarScopeVentaRuta($query);
                    })
                    ->orderByDesc('fecha')
                    ->orderByDesc('id')
                    ->limit(1),
                'ultima_venta_numero'
            )
            ->selectSub(
                Cobranza::query()
                    ->select('cobranzas.fecha')
                    ->join('ventas', 'ventas.id', '=', 'cobranzas.venta_id')
                    ->whereColumn('ventas.cliente_id', 'clientes.id')
                    ->where(function ($query) {
                        $this->aplicarScopeVentaRuta($query, 'ventas', 'venta.cliente');
                    })
                    ->orderByDesc('cobranzas.fecha')
                    ->orderByDesc('cobranzas.id')
                    ->limit(1),
                'ultima_cobranza_fecha'
            )
            ->selectSub(
                Cobranza::query()
                    ->select('cobranzas.monto')
                    ->join('ventas', 'ventas.id', '=', 'cobranzas.venta_id')
                    ->whereColumn('ventas.cliente_id', 'clientes.id')
                    ->where(function ($query) {
                        $this->aplicarScopeVentaRuta($query, 'ventas', 'venta.cliente');
                    })
                    ->orderByDesc('cobranzas.fecha')
                    ->orderByDesc('cobranzas.id')
                    ->limit(1),
                'ultima_cobranza_monto'
            )
            ->where('estado', 'activo')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nombre', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%")
                        ->orWhere('ci', 'like', "%{$q}%")
                        ->orWhere('nit', 'like', "%{$q}%")
                        ->orWhere('ruta_codigo', 'like', "%{$q}%")
                        ->orWhere('telefono', 'like', "%{$q}%");
                });
            });

        if (! $isAdmin) {
            if (! $rutaVendedor) {
                $clientesQuery->whereRaw('1=0');
            } else {
                $clientesQuery->where('ruta_venta_id', $rutaVendedor->id);
            }
        }

        if ($q === '') {
            $clientesQuery->whereRaw('1=0');
        }

        $clientes = $clientesQuery
            ->orderBy('nombre')
            ->paginate(5)
            ->withQueryString();
        $clientes->getCollection()->transform(function ($cliente) {
            $deudaVentas = (float) ($cliente->deuda_total ?? 0);
            $deudaManual = (float) ($cliente->deuda_manual ?? 0);
            $limiteCredito = (float) ($cliente->limite_credito ?? 0);
            $sinLimite = (bool) ($cliente->credito_sin_limite ?? false);
            $cliente->setAttribute('deuda_ventas_total', $deudaVentas);
            $cliente->setAttribute('deuda_total', $deudaVentas + $deudaManual);
            $cliente->setAttribute('credito_disponible', $sinLimite ? null : max(0, $limiteCredito - ($deudaVentas + $deudaManual)));
            return $cliente;
        });

        $checkin = (array) $request->session()->get('ruta_movil.checkin', []);
        $visitasProgramadasHoy = collect();
        $agendaOperativaRuta = collect();
        if ($this->rutaClienteProgramacionesHabilitadas()) {
            $baseAgendaQuery = RutaClienteProgramacion::query()
                ->with('cliente:id,nombre,company_name,telefono,ruta_codigo')
                ->when(! $isAdmin, function ($query) use ($rutaVendedor) {
                    if (! $rutaVendedor) {
                        $query->whereRaw('1=0');
                        return;
                    }

                    $query->where('ruta_venta_id', $rutaVendedor->id);
                })
                ->when($isAdmin && $rutaVendedor, fn ($query) => $query->where('ruta_venta_id', $rutaVendedor->id));

            $visitasProgramadasHoy = (clone $baseAgendaQuery)
                ->whereDate('programado_para', now()->toDateString())
                ->when(in_array($visitaEstado, $estadosProgramacion, true), fn ($query) => $query->where('estado', $visitaEstado))
                ->orderBy('orden')
                ->orderBy('hora_estimada')
                ->limit(12)
                ->get();

            $hoy = now()->startOfDay();
            $agendaOperativaItems = (clone $baseAgendaQuery)
                ->whereBetween('programado_para', [$hoy->copy()->subDays(30)->toDateString(), $hoy->copy()->addDay()->toDateString()])
                ->get();

            $agendaOperativaRuta = collect([
                [
                    'key' => 'atrasadas',
                    'label' => 'Atrasadas',
                    'badge' => 'badge-danger',
                    'items' => $agendaOperativaItems
                        ->filter(fn ($item) => optional($item->programado_para)->lt($hoy) && in_array((string) $item->estado, ['pendiente', 'en_progreso'], true))
                        ->values(),
                ],
                [
                    'key' => 'hoy',
                    'label' => 'Hoy',
                    'badge' => 'badge-warn',
                    'items' => $agendaOperativaItems
                        ->filter(fn ($item) => optional($item->programado_para)->isSameDay($hoy))
                        ->values(),
                ],
                [
                    'key' => 'manana',
                    'label' => 'Manana',
                    'badge' => 'badge-ok-soft',
                    'items' => $agendaOperativaItems
                        ->filter(fn ($item) => optional($item->programado_para)->isSameDay($hoy->copy()->addDay()))
                        ->values(),
                ],
            ])->map(function ($bucket) {
                $items = collect($bucket['items']);
                $bucket['total'] = (int) $items->count();
                $bucket['pendiente'] = (int) $items->where('estado', RutaClienteProgramacion::STATUS_PENDIENTE)->count();
                $bucket['en_progreso'] = (int) $items->where('estado', RutaClienteProgramacion::STATUS_EN_PROGRESO)->count();
                $bucket['realizada'] = (int) $items->where('estado', RutaClienteProgramacion::STATUS_REALIZADA)->count();
                $bucket['no_realizada'] = (int) $items->where('estado', RutaClienteProgramacion::STATUS_NO_REALIZADA)->count();
                $bucket['omitida'] = (int) $items->where('estado', RutaClienteProgramacion::STATUS_OMITIDA)->count();

                return $bucket;
            });
        }

        if ($ventasFechaDesde === '' && $ventasFechaHasta !== '') {
            $ventasFechaDesde = $ventasFechaHasta;
        }
        if ($ventasFechaHasta === '' && $ventasFechaDesde !== '') {
            $ventasFechaHasta = $ventasFechaDesde;
        }

        $ventasRuta = collect();
        $resumenVentasRuta = null;
        $cierreRuta = null;
        if ($buscarVentasRuta && $ventasFechaDesde !== '' && $ventasFechaHasta !== '') {
            $ventasRuta = $this->queryVentasRutaReporte(
                $ventasFechaDesde,
                $ventasFechaHasta,
                $ventasQ,
                $ventasEstado,
                $ventasTipo,
                $isAdmin,
                $rutaVendedor
            )->get();
            $resumenVentasRuta = [
                'cantidad' => (int) $ventasRuta->count(),
                'clientes' => (int) $ventasRuta->pluck('cliente_id')->filter()->unique()->count(),
                'total' => (float) $ventasRuta->sum('total'),
                'cobrado' => (float) $ventasRuta->sum('monto_pagado'),
                'saldo' => (float) $ventasRuta->sum('saldo'),
            ];

            $cobranzasPeriodo = Cobranza::query()
                ->join('ventas', 'ventas.id', '=', 'cobranzas.venta_id')
                ->when(! $isAdmin, function ($query) use ($rutaVendedor) {
                    if (! $rutaVendedor) {
                        $query->whereRaw('1=0');
                        return;
                    }

                    $query->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
                        ->where('clientes.ruta_venta_id', $rutaVendedor->id);
                })
                ->where(function ($query) {
                    $this->aplicarScopeVentaRuta($query, 'ventas', 'venta.cliente');
                })
                ->whereBetween('cobranzas.fecha', [$ventasFechaDesde, $ventasFechaHasta])
                ->sum('cobranzas.monto');

            $cierreRuta = [
                'etiqueta' => $ventasFechaDesde === $ventasFechaHasta ? 'Cierre del dia' : 'Cierre del rango',
                'periodo' => [$ventasFechaDesde, $ventasFechaHasta],
                'ventas_confirmadas' => (int) $ventasRuta->where('estado', 'confirmada')->count(),
                'ventas_borrador' => (int) $ventasRuta->where('estado', 'borrador')->count(),
                'ventas_credito' => (int) $ventasRuta->where('tipo', 'credito')->count(),
                'ventas_contado' => (int) $ventasRuta->where('tipo', 'contado')->count(),
                'clientes_atendidos' => (int) $ventasRuta->pluck('cliente_id')->filter()->unique()->count(),
                'monto_vendido' => (float) $ventasRuta->sum('total'),
                'monto_cobrado_en_ventas' => (float) $ventasRuta->sum('monto_pagado'),
                'cobranzas_periodo' => (float) $cobranzasPeriodo,
                'saldo_pendiente' => (float) $ventasRuta->sum('saldo'),
            ];
        }

        return view('ventas.ruta_movil.index', compact(
            'clientes',
            'q',
            'checkin',
            'visitasProgramadasHoy',
            'agendaOperativaRuta',
            'visitaEstado',
            'labelsEstadosProgramacion',
            'rutaVendedor',
            'isAdmin',
            'ventasRuta',
            'ventasFechaDesde',
            'ventasFechaHasta',
            'ventasQ',
            'ventasEstado',
            'ventasTipo',
            'buscarVentasRuta',
            'resumenVentasRuta',
            'cierreRuta'
        ));
    }

    public function createClienteRuta(Request $request): View|RedirectResponse
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);

        if (! $isAdmin && ! $rutaVendedor) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'No tienes una ruta asignada para registrar clientes.');
        }

        $q = trim((string) $request->query('q', ''));
        $mostrarFormulario = $request->boolean('nuevo') && $q !== '';
        $clientesEncontrados = collect();
        $cliente = new Cliente();

        if ($q !== '') {
            $clientesEncontrados = Cliente::query()
                ->with('rutaVenta:id,codigo,nombre')
                ->where('estado', 'activo')
                ->where(function ($query) use ($q) {
                    $query->where('nombre', 'like', "%{$q}%")
                        ->orWhere('first_name', 'like', "%{$q}%")
                        ->orWhere('last_name', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%")
                        ->orWhere('ci', 'like', "%{$q}%")
                        ->orWhere('nit', 'like', "%{$q}%")
                        ->orWhere('telefono', 'like', "%{$q}%");
                })
                ->when(! $isAdmin, fn ($query) => $query->where('ruta_venta_id', $rutaVendedor->id))
                ->orderBy('nombre')
                ->limit(8)
                ->get();

            if ($request->boolean('nuevo')) {
                [$firstName, $lastName] = $this->separarNombreCliente($q);
                $cliente->first_name = $firstName;
                $cliente->last_name = $lastName;
                $cliente->nombre = trim($firstName . ' ' . $lastName);
            }
        }

        return view('ventas.ruta_movil.clientes_create', [
            'cliente' => $cliente,
            'rutasVenta' => $isAdmin
                ? RutaVenta::query()->where('activo', true)->orderBy('nombre')->get()
                : collect([$rutaVendedor])->filter(),
            'rutaVendedor' => $rutaVendedor,
            'isAdmin' => $isAdmin,
            'q' => $q,
            'mostrarFormulario' => $mostrarFormulario,
            'clientesEncontrados' => $clientesEncontrados,
        ]);
    }

    public function storeClienteRuta(StoreClienteRequest $request): RedirectResponse
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);

        if (! $isAdmin && ! $rutaVendedor) {
            return redirect()->route('ventas.ruta.index')->with('warning', 'No tienes una ruta asignada para registrar clientes.');
        }

        $data = $request->validated();
        if (! $isAdmin) {
            $data['ruta_venta_id'] = (int) $rutaVendedor->id;
            $data['ruta_codigo'] = (string) $rutaVendedor->codigo;
        }

        $data = $this->resolverRutaClienteDesdeCodigo($data);
        $cliente = Cliente::create($data);

        if ($request->input('after_save') === 'venta' && ($cliente->estado ?? 'activo') === 'activo' && ! $this->clienteBloqueadoPorCredito($cliente)) {
            $this->abrirCheckinRuta(
                $request,
                $cliente,
                isset($data['gps_lat']) ? (float) $data['gps_lat'] : null,
                isset($data['gps_lng']) ? (float) $data['gps_lng'] : null,
                $rutaVendedor,
                'cliente_nuevo'
            );

            return redirect()->route('ventas.ruta.create', $cliente)->with('success', 'Cliente creado. Continua con la venta en ruta.');
        }

        return redirect()->route('ventas.ruta-clientes.show', $cliente)->with('success', 'Cliente en ruta creado correctamente.');
    }

    public function showClienteRuta(Cliente $cliente, Request $request): View|RedirectResponse
    {
        if ($redirect = $this->validarAccesoClienteRuta($cliente, $request)) {
            return $redirect;
        }

        $cliente = $this->cargarIndicadoresClienteRuta($cliente);

        $ventasRecientes = Venta::query()
            ->with('almacen:id,nombre')
            ->where('cliente_id', $cliente->id)
            ->where(function ($query) {
                $this->aplicarScopeVentaRuta($query);
            })
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $cobranzasRecientes = Cobranza::query()
            ->with(['venta:id,numero,cliente_id,almacen_id', 'venta.almacen:id,nombre'])
            ->whereHas('venta', function ($query) use ($cliente) {
                $query->where('cliente_id', $cliente->id)
                    ->where(function ($ventaQuery) {
                        $this->aplicarScopeVentaRuta($ventaQuery);
                    });
            })
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->limit(4)
            ->get();

        $visitasRecientes = collect();
        if ($this->rutaClienteVisitasHabilitadas()) {
            $visitasRecientes = RutaClienteVisita::query()
                ->with('user:id,name,first_name,last_name')
                ->where('cliente_id', $cliente->id)
                ->orderByDesc('checkin_at')
                ->limit(5)
                ->get();
        }

        $programacionesProximas = collect();
        if ($this->rutaClienteProgramacionesHabilitadas()) {
            $programacionesProximas = RutaClienteProgramacion::query()
                ->where('cliente_id', $cliente->id)
                ->whereDate('programado_para', '>=', now()->toDateString())
                ->orderBy('programado_para')
                ->orderBy('hora_estimada')
                ->limit(5)
                ->get();
        }

        return view('ventas.ruta_movil.clientes_show', [
            'cliente' => $cliente,
            'clienteBloqueadoCredito' => $this->clienteBloqueadoPorCredito($cliente),
            'ventasRecientes' => $ventasRecientes,
            'cobranzasRecientes' => $cobranzasRecientes,
            'visitasRecientes' => $visitasRecientes,
            'programacionesProximas' => $programacionesProximas,
        ]);
    }

    public function editClienteRuta(Cliente $cliente, Request $request): View|RedirectResponse
    {
        if ($redirect = $this->validarAccesoClienteRuta($cliente, $request)) {
            return $redirect;
        }

        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        $cliente = $this->cargarIndicadoresClienteRuta($cliente);

        return view('ventas.ruta_movil.clientes_edit', [
            'cliente' => $cliente,
            'rutasVenta' => $isAdmin
                ? RutaVenta::query()->where('activo', true)->orderBy('nombre')->get()
                : collect([$rutaVendedor])->filter(),
            'rutaVendedor' => $rutaVendedor,
            'isAdmin' => $isAdmin,
        ]);
    }

    public function updateClienteRuta(StoreClienteRequest $request, Cliente $cliente): RedirectResponse
    {
        if ($redirect = $this->validarAccesoClienteRuta($cliente, $request)) {
            return $redirect;
        }

        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        $data = $request->validated();
        if (! $isAdmin) {
            $data['ruta_venta_id'] = (int) $rutaVendedor->id;
            $data['ruta_codigo'] = (string) $rutaVendedor->codigo;
        }

        $cliente->update($this->resolverRutaClienteDesdeCodigo($data));

        return redirect()->route('ventas.ruta-clientes.show', $cliente)->with('success', 'Cliente en ruta actualizado correctamente.');
    }

    public function exportarVentasRutaXlsx(Request $request): Response
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        $desde = trim((string) $request->query('ventas_fecha_desde', ''));
        $hasta = trim((string) $request->query('ventas_fecha_hasta', ''));
        $q = trim((string) $request->query('ventas_q', ''));
        $estado = trim((string) $request->query('ventas_estado', ''));
        $tipo = trim((string) $request->query('ventas_tipo', ''));

        $ventas = $this->queryVentasRutaReporte($desde, $hasta, $q, $estado, $tipo, $isAdmin, $rutaVendedor)->get();
        $rows = [[
            'NUMERO', 'FECHA', 'CLIENTE', 'EMPRESA', 'ALMACEN', 'TIPO', 'ESTADO', 'TOTAL', 'COBRADO', 'SALDO',
        ]];
        foreach ($ventas as $venta) {
            $rows[] = [
                (string) $venta->numero,
                (string) optional($venta->fecha)->format('Y-m-d'),
                (string) ($venta->cliente?->nombre ?? ''),
                (string) ($venta->cliente?->company_name ?? ''),
                (string) ($venta->almacen?->nombre ?? ''),
                (string) strtoupper((string) $venta->tipo),
                (string) strtoupper((string) $venta->estado),
                number_format((float) $venta->total, 2, '.', ''),
                number_format((float) $venta->monto_pagado, 2, '.', ''),
                number_format((float) $venta->saldo, 2, '.', ''),
            ];
        }

        $sheetXml = $this->buildXlsxSheetXml($rows);
        $files = $this->xlsxFiles($sheetXml, 'VentasRuta');
        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="ventas_ruta.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    public function exportarVentasRutaPdf(Request $request): Response
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        $desde = trim((string) $request->query('ventas_fecha_desde', ''));
        $hasta = trim((string) $request->query('ventas_fecha_hasta', ''));
        $q = trim((string) $request->query('ventas_q', ''));
        $estado = trim((string) $request->query('ventas_estado', ''));
        $tipo = trim((string) $request->query('ventas_tipo', ''));

        $ventas = $this->queryVentasRutaReporte($desde, $hasta, $q, $estado, $tipo, $isAdmin, $rutaVendedor)->get();

        return response()->view('ventas.ruta_movil.ventas_export_pdf', [
            'ventas' => $ventas,
            'desde' => $desde,
            'hasta' => $hasta,
            'q' => $q,
            'estado' => $estado,
            'tipo' => $tipo,
        ]);
    }

    public function indexCobranzas(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $cobranzaFechaDesde = trim((string) $request->query('cobranza_fecha_desde', ''));
        $cobranzaFechaHasta = trim((string) $request->query('cobranza_fecha_hasta', ''));
        $buscarCobranzasRealizadas = $request->query->has('cobranza_buscar');
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);

        $ventasQuery = $this->queryCobranzasRuta($q, $isAdmin, $rutaVendedor);

        if ($q === '') {
            $ventasQuery->whereRaw('1=0');
        }

        $resumenCobranzasRuta = [
            'ventas' => (clone $ventasQuery)->count(),
            'clientes' => (clone $ventasQuery)->distinct('cliente_id')->count('cliente_id'),
            'total' => (float) (clone $ventasQuery)->sum('total'),
            'cobrado' => (float) (clone $ventasQuery)->sum('monto_pagado'),
            'saldo' => (float) (clone $ventasQuery)->sum('saldo'),
            'deuda_manual' => 0.0,
            'pendiente_total' => 0.0,
        ];

        $clienteIdsCobranzas = (clone $ventasQuery)
            ->select('cliente_id')
            ->pluck('cliente_id')
            ->filter()
            ->unique()
            ->values();

        $deudaManualRuta = $clienteIdsCobranzas->isEmpty()
            ? 0.0
            : (float) Cliente::query()
                ->whereIn('id', $clienteIdsCobranzas)
                ->sum('deuda_manual');

        $resumenCobranzasRuta['deuda_manual'] = $deudaManualRuta;
        $resumenCobranzasRuta['pendiente_total'] = (float) $resumenCobranzasRuta['saldo'] + $deudaManualRuta;

        $ventas = $ventasQuery
            ->orderByDesc('saldo')
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(5)
            ->withQueryString();

        $clientesCobranza = $ventas->getCollection()
            ->groupBy(fn ($venta) => (int) ($venta->cliente_id ?? 0))
            ->map(function ($ventasCliente) {
                $cliente = $ventasCliente->first()?->cliente;
                $deudaManual = (float) ($cliente?->deuda_manual ?? 0);
                $saldoVentas = (float) $ventasCliente->sum('saldo');

                return [
                    'cliente' => $cliente,
                    'ventas' => $ventasCliente->values(),
                    'ventas_count' => (int) $ventasCliente->count(),
                    'total_credito' => (float) $ventasCliente->sum('total'),
                    'total_cobrado' => (float) $ventasCliente->sum('monto_pagado'),
                    'saldo_ventas' => $saldoVentas,
                    'deuda_manual' => $deudaManual,
                    'pendiente_total' => $saldoVentas + $deudaManual,
                ];
            })
            ->values();

        $clientesSoloManual = collect();
        if ($q !== '') {
            $clientesManualBase = Cliente::query()
                ->with('rutaVenta:id,codigo,nombre')
                ->where('estado', 'activo')
                ->where('deuda_manual', '>', 0)
                ->where(function ($sub) use ($q) {
                    $sub->where('nombre', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%")
                        ->orWhere('ci', 'like', "%{$q}%")
                        ->orWhere('nit', 'like', "%{$q}%")
                        ->orWhere('ruta_codigo', 'like', "%{$q}%")
                        ->orWhere('telefono', 'like', "%{$q}%");
                })
                ->when(! $isAdmin, function ($query) use ($rutaVendedor) {
                    if (! $rutaVendedor) {
                        $query->whereRaw('1=0');
                        return;
                    }

                    $query->where('ruta_venta_id', $rutaVendedor->id);
                })
                ->whereDoesntHave('ventas', function ($ventaQuery) {
                    $this->aplicarScopeVentaRuta($ventaQuery);
                    $ventaQuery->where('estado', 'confirmada')->where('saldo', '>', 0);
                });

            $deudaManualSolo = (float) (clone $clientesManualBase)->sum('deuda_manual');
            $resumenCobranzasRuta['deuda_manual'] = (float) $resumenCobranzasRuta['deuda_manual'] + $deudaManualSolo;
            $resumenCobranzasRuta['pendiente_total'] = (float) $resumenCobranzasRuta['saldo'] + (float) $resumenCobranzasRuta['deuda_manual'];
            $resumenCobranzasRuta['clientes'] = (int) (clone $clientesManualBase)->count() + (int) ($resumenCobranzasRuta['clientes'] ?? 0);

            $clientesSoloManual = $clientesManualBase
                ->orderByDesc('deuda_manual')
                ->limit(10)
                ->get()
                ->map(fn ($cliente) => [
                    'cliente' => $cliente,
                    'ventas' => collect(),
                    'ventas_count' => 0,
                    'total_credito' => 0.0,
                    'total_cobrado' => 0.0,
                    'saldo_ventas' => 0.0,
                    'deuda_manual' => (float) ($cliente->deuda_manual ?? 0),
                    'pendiente_total' => (float) ($cliente->deuda_manual ?? 0),
                ]);
        }

        $clientesCobranza = $clientesCobranza
            ->concat($clientesSoloManual)
            ->sortByDesc(fn ($clienteItem) => (float) ($clienteItem['pendiente_total'] ?? 0))
            ->values();

        if ($cobranzaFechaDesde === '' && $cobranzaFechaHasta !== '') {
            $cobranzaFechaDesde = $cobranzaFechaHasta;
        }
        if ($cobranzaFechaHasta === '' && $cobranzaFechaDesde !== '') {
            $cobranzaFechaHasta = $cobranzaFechaDesde;
        }

        $cobranzasRealizadas = collect();
        $reporteCobranzasRealizadas = null;
        if ($buscarCobranzasRealizadas && $cobranzaFechaDesde !== '' && $cobranzaFechaHasta !== '') {
            $cobranzasRealizadas = $this->buildHistorialCobranzasRuta(
                $cobranzaFechaDesde,
                $cobranzaFechaHasta,
                $isAdmin,
                $rutaVendedor
            );

            $reporteCobranzasRealizadas = [
                'cobranzas' => (int) $cobranzasRealizadas->count(),
                'ventas' => (int) $cobranzasRealizadas->where('origen', 'venta')->pluck('venta_id')->filter()->unique()->count(),
                'clientes' => (int) $cobranzasRealizadas->pluck('cliente_id')->filter()->unique()->count(),
                'monto' => (float) $cobranzasRealizadas->sum('monto'),
            ];
        }

        $cuentasCobro = CuentaCobro::query()
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();

        return view('ventas.ruta_movil.cobranzas_index', compact(
            'ventas',
            'q',
            'rutaVendedor',
            'isAdmin',
            'resumenCobranzasRuta',
            'cobranzaFechaDesde',
            'cobranzaFechaHasta',
            'buscarCobranzasRealizadas',
            'cobranzasRealizadas',
            'reporteCobranzasRealizadas',
            'cuentasCobro',
            'clientesCobranza'
        ));
    }

    public function exportarCobranzasRutaXlsx(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        $ventas = $this->queryCobranzasRuta($q, $isAdmin, $rutaVendedor)->orderByDesc('saldo')->orderByDesc('fecha')->orderByDesc('id')->get();

        $rows = [[
            'CLIENTE', 'RUTA', 'EMPRESA', 'TELEFONO', 'VENTA', 'FECHA', 'ALMACEN', 'TOTAL', 'COBRADO', 'SALDO',
        ]];
        foreach ($ventas as $venta) {
            $rows[] = [
                (string) ($venta->cliente?->nombre ?? ''),
                (string) ($venta->cliente?->ruta_codigo ?? ''),
                (string) ($venta->cliente?->company_name ?? ''),
                (string) ($venta->cliente?->telefono ?? ''),
                (string) $venta->numero,
                (string) optional($venta->fecha)->format('Y-m-d'),
                (string) ($venta->almacen?->nombre ?? ''),
                number_format((float) $venta->total, 2, '.', ''),
                number_format((float) $venta->monto_pagado, 2, '.', ''),
                number_format((float) $venta->saldo, 2, '.', ''),
            ];
        }

        $sheetXml = $this->buildXlsxSheetXml($rows);
        $files = $this->xlsxFiles($sheetXml, 'CobranzasRuta');
        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="cobranzas_ruta.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    public function exportarCobranzasRutaPdf(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        $ventas = $this->queryCobranzasRuta($q, $isAdmin, $rutaVendedor)->orderByDesc('saldo')->orderByDesc('fecha')->orderByDesc('id')->get();

        return response()->view('ventas.ruta_movil.cobranzas_export_pdf', [
            'ventas' => $ventas,
            'q' => $q,
        ]);
    }

    public function exportarHistorialCobranzasRutaXlsx(Request $request): Response
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        $desde = trim((string) $request->query('cobranza_fecha_desde', ''));
        $hasta = trim((string) $request->query('cobranza_fecha_hasta', ''));

        $cobranzas = $this->buildHistorialCobranzasRuta($desde, $hasta, $isAdmin, $rutaVendedor);
        $rows = [[
            'FECHA_COBRANZA', 'CLIENTE', 'RUTA', 'EMPRESA', 'TELEFONO', 'TIPO', 'VENTA', 'ALMACEN', 'METODO', 'MONTO', 'OBSERVACION',
        ]];
        foreach ($cobranzas as $cobranza) {
            $rows[] = [
                (string) optional($cobranza->fecha)->format('Y-m-d'),
                (string) ($cobranza->cliente_nombre ?? ''),
                (string) ($cobranza->ruta_codigo ?? ''),
                (string) ($cobranza->empresa ?? ''),
                (string) ($cobranza->telefono ?? ''),
                (string) ($cobranza->tipo_label ?? ''),
                (string) ($cobranza->venta_numero ?? ''),
                (string) ($cobranza->almacen_nombre ?? ''),
                (string) ($cobranza->metodo ?? ''),
                number_format((float) $cobranza->monto, 2, '.', ''),
                (string) ($cobranza->observacion ?? ''),
            ];
        }

        $sheetXml = $this->buildXlsxSheetXml($rows);
        $files = $this->xlsxFiles($sheetXml, 'HistorialCobranzaRuta');
        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="historial_cobranzas_ruta.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    public function exportarHistorialCobranzasRutaPdf(Request $request): Response
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);
        $desde = trim((string) $request->query('cobranza_fecha_desde', ''));
        $hasta = trim((string) $request->query('cobranza_fecha_hasta', ''));

        $cobranzas = $this->buildHistorialCobranzasRuta($desde, $hasta, $isAdmin, $rutaVendedor);

        return response()->view('ventas.ruta_movil.cobranzas_historial_export_pdf', [
            'cobranzas' => $cobranzas,
            'desde' => $desde,
            'hasta' => $hasta,
        ]);
    }

    public function sugerenciasClientes(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return response()->json([]);
        }

        $user = $request->user();
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        $rutaVendedor = $user ? RutaVenta::query()->where('vendedor_id', $user->id)->first() : null;

        $query = Cliente::query()
            ->where('estado', 'activo')
            ->where(function ($sub) use ($q) {
                $sub->where('nombre', 'like', "%{$q}%")
                    ->orWhere('company_name', 'like', "%{$q}%")
                    ->orWhere('ci', 'like', "%{$q}%")
                    ->orWhere('nit', 'like', "%{$q}%");
            });

        if (! $isAdmin) {
            if (! $rutaVendedor) {
                $query->whereRaw('1=0');
            } else {
                $query->where('ruta_venta_id', $rutaVendedor->id);
            }
        }

        $clientes = $query->orderBy('nombre')->limit(8)->get(['id', 'nombre']);

        return response()->json($clientes->map(fn ($cliente) => [
            'id' => $cliente->id,
            'nombre' => (string) $cliente->nombre,
        ])->values());
    }

    public function checkin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'gps_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $cliente = Cliente::query()->find((int) $data['cliente_id']);
        if (! $cliente || ($cliente->estado ?? 'activo') !== 'activo') {
            return back()->with('warning', 'Cliente inactivo o no encontrado.');
        }

        $user = $request->user();
        $isAdmin = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        if (! $isAdmin) {
            $rutaVendedor = $user ? RutaVenta::query()->where('vendedor_id', $user->id)->first() : null;
            if (! $rutaVendedor || (int) ($cliente->ruta_venta_id ?? 0) !== (int) $rutaVendedor->id) {
                return back()->with('warning', 'No puedes hacer check-in a clientes fuera de tu ruta.');
            }
        }

        if ($this->clienteBloqueadoPorCredito($cliente)) {
            return back()->with('warning', 'No puedes iniciar venta: el cliente tiene el credito bloqueado por deuda.');
        }

        $this->abrirCheckinRuta(
            $request,
            $cliente,
            isset($data['gps_lat']) ? (float) $data['gps_lat'] : null,
            isset($data['gps_lng']) ? (float) $data['gps_lng'] : null,
            $rutaVendedor ?? null,
            'ruta_movil'
        );

        return redirect()->route('ventas.ruta.create', $cliente)->with('success', 'Check-in registrado.');
    }

    public function checkout(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'gps_lat' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $checkin = (array) $request->session()->get('ruta_movil.checkin', []);
        if ($this->rutaClienteProgramacionesHabilitadas()) {
            $programacionId = (int) ($checkin['programacion_id'] ?? 0);
            if ($programacionId > 0) {
                $programacion = RutaClienteProgramacion::query()->find($programacionId);
                if ($programacion && ! in_array($programacion->estado, [RutaClienteProgramacion::STATUS_REALIZADA, RutaClienteProgramacion::STATUS_OMITIDA], true)) {
                    $programacion->update(['estado' => RutaClienteProgramacion::STATUS_NO_REALIZADA]);
                }
            }
        }

        if ($this->rutaClienteVisitasHabilitadas()) {
            $visitId = (int) ($checkin['visit_id'] ?? 0);
            if ($visitId > 0) {
                $visita = RutaClienteVisita::query()->find($visitId);
                if ($visita && is_null($visita->checkout_at)) {
                    $visita->update([
                        'checkout_at' => now(),
                        'checkout_lat' => isset($data['gps_lat']) ? round((float) $data['gps_lat'], 7) : null,
                        'checkout_lng' => isset($data['gps_lng']) ? round((float) $data['gps_lng'], 7) : null,
                        'checkout_source' => 'ruta_movil',
                    ]);
                }
            }
        }

        $request->session()->forget('ruta_movil.checkin');
        return redirect()->route('ventas.ruta.index')->with('success', 'Check-in cerrado.');
    }

    private function validarAccesoClienteRuta(Cliente $cliente, Request $request): ?RedirectResponse
    {
        [$isAdmin, $rutaVendedor] = $this->resolverContextoRuta($request);

        if (! $isAdmin) {
            if (! $rutaVendedor) {
                return redirect()->route('ventas.ruta.index')->with('warning', 'No tienes una ruta asignada.');
            }

            if ((int) ($cliente->ruta_venta_id ?? 0) !== (int) $rutaVendedor->id) {
                return redirect()->route('ventas.ruta.index')->with('warning', 'No puedes gestionar clientes fuera de tu ruta.');
            }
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


    private function queryVentasRutaReporte(
        string $desde,
        string $hasta,
        string $q,
        string $estado,
        string $tipo,
        bool $isAdmin,
        ?RutaVenta $rutaVendedor
    ) {
        return Venta::query()
            ->with(['cliente:id,nombre,company_name,ruta_codigo,telefono', 'almacen:id,nombre'])
            ->where(function ($query) {
                $this->aplicarScopeVentaRuta($query);
            })
            ->when(! $isAdmin, function ($query) use ($rutaVendedor) {
                if (! $rutaVendedor) {
                    $query->whereRaw('1=0');
                    return;
                }

                $query->whereHas('cliente', function ($clienteQuery) use ($rutaVendedor) {
                    $clienteQuery->where('ruta_venta_id', $rutaVendedor->id);
                });
            })
            ->when($desde !== '' && $hasta !== '', fn ($query) => $query->whereBetween('fecha', [$desde, $hasta]))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('numero', 'like', "%{$q}%")
                        ->orWhereHas('cliente', function ($clienteQuery) use ($q) {
                            $clienteQuery->where('nombre', 'like', "%{$q}%")
                                ->orWhere('company_name', 'like', "%{$q}%")
                                ->orWhere('ruta_codigo', 'like', "%{$q}%")
                                ->orWhere('telefono', 'like', "%{$q}%");
                        });
                });
            })
            ->when(in_array($estado, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('estado', $estado))
            ->when(in_array($tipo, ['contado', 'credito'], true), fn ($query) => $query->where('tipo', $tipo))
            ->orderByDesc('fecha')
            ->orderByDesc('id');
    }

    private function queryCobranzasRuta(string $q, bool $isAdmin, ?RutaVenta $rutaVendedor)
    {
        return Venta::query()
            ->with(['cliente:id,nombre,company_name,telefono,ruta_codigo,deuda_manual', 'almacen:id,nombre'])
            ->where(function ($query) {
                $this->aplicarScopeVentaRuta($query);
            })
            ->where('estado', 'confirmada')
            ->where('saldo', '>', 0)
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('cliente', function ($clienteQuery) use ($q) {
                    $clienteQuery->where('nombre', 'like', "%{$q}%")
                        ->orWhere('ruta_codigo', 'like', "%{$q}%")
                        ->orWhere('company_name', 'like', "%{$q}%")
                        ->orWhere('ci', 'like', "%{$q}%")
                        ->orWhere('nit', 'like', "%{$q}%")
                        ->orWhere('telefono', 'like', "%{$q}%");
                });
            })
            ->when(! $isAdmin, function ($query) use ($rutaVendedor) {
                if (! $rutaVendedor) {
                    $query->whereRaw('1=0');
                    return;
                }

                $query->whereHas('cliente', function ($clienteQuery) use ($rutaVendedor) {
                    $clienteQuery->where('ruta_venta_id', $rutaVendedor->id);
                });
            });
    }

    private function queryHistorialCobranzasRuta(string $desde, string $hasta, bool $isAdmin, ?RutaVenta $rutaVendedor)
    {
        return Cobranza::query()
            ->with(['venta.cliente:id,nombre,company_name,ruta_codigo,telefono', 'venta.almacen:id,nombre'])
            ->whereHas('venta', function ($ventaQuery) use ($isAdmin, $rutaVendedor) {
                $this->aplicarScopeVentaRuta($ventaQuery);

                if (! $isAdmin) {
                    if (! $rutaVendedor) {
                        $ventaQuery->whereRaw('1=0');
                        return;
                    }

                    $ventaQuery->whereHas('cliente', function ($clienteQuery) use ($rutaVendedor) {
                        $clienteQuery->where('ruta_venta_id', $rutaVendedor->id);
                    });
                }
            })
            ->whereBetween('fecha', [$desde, $hasta])
            ->orderByDesc('fecha')
            ->orderByDesc('id');
    }

    private function buildHistorialCobranzasRuta(string $desde, string $hasta, bool $isAdmin, ?RutaVenta $rutaVendedor)
    {
        $cobranzasVenta = $this->queryHistorialCobranzasRuta($desde, $hasta, $isAdmin, $rutaVendedor)
            ->get()
            ->map(function ($cobranza) {
                return (object) [
                    'origen' => 'venta',
                    'fecha' => $cobranza->fecha,
                    'cliente_id' => (int) ($cobranza->venta?->cliente?->id ?? 0),
                    'cliente_nombre' => (string) ($cobranza->venta?->cliente?->nombre ?? ''),
                    'ruta_codigo' => (string) ($cobranza->venta?->cliente?->ruta_codigo ?? ''),
                    'empresa' => (string) ($cobranza->venta?->cliente?->company_name ?? ''),
                    'telefono' => (string) ($cobranza->venta?->cliente?->telefono ?? ''),
                    'tipo_label' => 'Venta',
                    'venta_id' => (int) ($cobranza->venta_id ?? 0),
                    'venta_numero' => (string) ($cobranza->venta?->numero ?? ''),
                    'almacen_nombre' => (string) ($cobranza->venta?->almacen?->nombre ?? ''),
                    'metodo' => (string) ($cobranza->metodo ?? ''),
                    'monto' => (float) $cobranza->monto,
                    'observacion' => (string) ($cobranza->observacion ?? ''),
                    'sort_fecha' => optional($cobranza->fecha)?->timestamp ?? 0,
                    'sort_id' => (int) ($cobranza->id ?? 0),
                ];
            });

        $cobranzasManual = CobranzaManualCliente::query()
            ->with(['cliente:id,nombre,company_name,telefono,ruta_codigo,ruta_venta_id'])
            ->when(! $isAdmin, function ($query) use ($rutaVendedor) {
                if (! $rutaVendedor) {
                    $query->whereRaw('1=0');
                    return;
                }

                $query->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $rutaVendedor->id));
            })
            ->whereBetween('fecha', [$desde, $hasta])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->get()
            ->map(function ($cobranza) {
                return (object) [
                    'origen' => 'manual',
                    'fecha' => $cobranza->fecha,
                    'cliente_id' => (int) ($cobranza->cliente?->id ?? 0),
                    'cliente_nombre' => (string) ($cobranza->cliente?->nombre ?? ''),
                    'ruta_codigo' => (string) ($cobranza->cliente?->ruta_codigo ?? ''),
                    'empresa' => (string) ($cobranza->cliente?->company_name ?? ''),
                    'telefono' => (string) ($cobranza->cliente?->telefono ?? ''),
                    'tipo_label' => 'Deuda manual',
                    'venta_id' => null,
                    'venta_numero' => '',
                    'almacen_nombre' => '',
                    'metodo' => (string) ($cobranza->metodo ?? ''),
                    'monto' => (float) $cobranza->monto,
                    'observacion' => (string) ($cobranza->observacion ?? ''),
                    'sort_fecha' => optional($cobranza->fecha)?->timestamp ?? 0,
                    'sort_id' => (int) ($cobranza->id ?? 0),
                ];
            });

        return $cobranzasVenta
            ->concat($cobranzasManual)
            ->sortByDesc(fn ($item) => sprintf('%010d-%010d', (int) ($item->sort_fecha ?? 0), (int) ($item->sort_id ?? 0)))
            ->values();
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

    private function clienteBloqueadoPorCredito(Cliente $cliente): bool
    {
        return $this->ventaService->clienteBloqueadoPorCredito($cliente);
    }

    private function cargarIndicadoresClienteRuta(Cliente $cliente): Cliente
    {
        $cliente->loadMissing('rutaVenta:id,codigo,nombre');
        $cliente->loadSum(['ventas as deuda_total' => function ($query) {
            $query->where('estado', 'confirmada')->where('saldo', '>', 0);
        }], 'saldo');

        $deudaVentas = (float) ($cliente->deuda_total ?? 0);
        $deudaManual = (float) ($cliente->deuda_manual ?? 0);
        $deudaTotal = $deudaVentas + $deudaManual;
        $limiteCredito = (float) ($cliente->limite_credito ?? 0);
        $sinLimite = (bool) ($cliente->credito_sin_limite ?? false);

        $cliente->setAttribute('deuda_ventas_total', $deudaVentas);
        $cliente->setAttribute('deuda_total', $deudaTotal);
        $cliente->setAttribute('credito_disponible', $sinLimite ? null : max(0, $limiteCredito - $deudaTotal));

        return $cliente;
    }

    private function abrirCheckinRuta(
        Request $request,
        Cliente $cliente,
        ?float $lat,
        ?float $lng,
        ?RutaVenta $rutaVendedor,
        string $source
    ): void {
        $actorId = $this->actorId();
        $visitId = null;
        $programacionId = null;
        if ($this->rutaClienteProgramacionesHabilitadas()) {
            $programacion = RutaClienteProgramacion::query()
                ->where('cliente_id', $cliente->id)
                ->whereDate('programado_para', now()->toDateString())
                ->whereIn('estado', [
                    RutaClienteProgramacion::STATUS_PENDIENTE,
                    RutaClienteProgramacion::STATUS_EN_PROGRESO,
                    RutaClienteProgramacion::STATUS_NO_REALIZADA,
                ])
                ->orderBy('orden')
                ->orderBy('hora_estimada')
                ->first();

            if ($programacion) {
                $programacion->update(['estado' => RutaClienteProgramacion::STATUS_EN_PROGRESO]);
                $programacionId = (int) $programacion->id;
            }
        }

        if ($this->rutaClienteVisitasHabilitadas()) {
            $visita = RutaClienteVisita::create([
                'cliente_id' => $cliente->id,
                'ruta_venta_id' => $cliente->ruta_venta_id ?: ($rutaVendedor?->id),
                'user_id' => $actorId,
                'checkin_at' => now(),
                'checkin_lat' => is_null($lat) ? null : round($lat, 7),
                'checkin_lng' => is_null($lng) ? null : round($lng, 7),
                'checkin_source' => $source,
            ]);
            $visitId = (int) $visita->id;
        }

        $request->session()->put('ruta_movil.checkin', [
            'cliente_id' => (int) $cliente->id,
            'cliente_nombre' => (string) $cliente->nombre,
            'lat' => is_null($lat) ? null : round($lat, 7),
            'lng' => is_null($lng) ? null : round($lng, 7),
            'fecha' => now()->toDateTimeString(),
            'user_id' => $actorId,
            'visit_id' => $visitId,
            'programacion_id' => $programacionId,
        ]);
    }

    private function rutaClienteVisitasHabilitadas(): bool
    {
        static $enabled = null;

        if ($enabled === null) {
            $enabled = Schema::hasTable('ruta_cliente_visitas');
        }

        return $enabled;
    }

    private function rutaClienteProgramacionesHabilitadas(): bool
    {
        static $enabled = null;

        if ($enabled === null) {
            $enabled = Schema::hasTable('ruta_cliente_programaciones');
        }

        return $enabled;
    }

    private function separarNombreCliente(string $texto): array
    {
        $texto = trim(preg_replace('/\s+/', ' ', $texto) ?? '');
        if ($texto === '') {
            return ['', ''];
        }

        $partes = explode(' ', $texto, 2);

        return [
            trim((string) ($partes[0] ?? '')),
            trim((string) ($partes[1] ?? '')),
        ];
    }

    private function resolverRutaClienteDesdeCodigo(array $data): array
    {
        $codigo = strtoupper(trim((string) ($data['ruta_codigo'] ?? '')));
        $rutaId = (int) ($data['ruta_venta_id'] ?? 0);

        if ($codigo !== '') {
            $ruta = RutaVenta::query()->where('codigo', $codigo)->first();
            if ($ruta) {
                $data['ruta_venta_id'] = (int) $ruta->id;
                $data['ruta_codigo'] = (string) $ruta->codigo;
                return $data;
            }
        }

        if ($rutaId > 0) {
            $ruta = RutaVenta::query()->find($rutaId);
            if ($ruta) {
                $data['ruta_venta_id'] = (int) $ruta->id;
                $data['ruta_codigo'] = (string) $ruta->codigo;
                return $data;
            }
        }

        $data['ruta_venta_id'] = null;
        $data['ruta_codigo'] = null;

        return $data;
    }

}
