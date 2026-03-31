<?php

namespace App\Http\Controllers\Reportes;

use App\Http\Controllers\Concerns\InteractsWithSimpleSheets;
use App\Http\Controllers\Controller;
use App\Models\Compras\Compra;
use App\Models\Compras\PagoProveedor;
use App\Models\Compras\Proveedor;
use App\Models\Contabilidad\Asiento;
use App\Models\Caja\Arqueo;
use App\Models\Inventario\Lote;
use App\Models\Inventario\Kardex;
use App\Models\Inventario\Producto;
use App\Models\Inventario\StockAlmacen;
use App\Models\Inventario\Transferencia;
use App\Models\Pedidos\Pedido;
use App\Models\User;
use App\Models\Ventas\Cliente;
use App\Models\Ventas\Cobranza;
use App\Models\Ventas\CobranzaManualCliente;
use App\Models\Ventas\DetalleVenta;
use App\Models\Ventas\MetaVenta;
use App\Models\Ventas\RutaClienteProgramacion;
use App\Models\Ventas\RutaVenta;
use App\Models\Ventas\Venta;
use Illuminate\Support\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ReporteController extends Controller
{
    use InteractsWithSimpleSheets;

    public function index(Request $request): View
    {
        $tipos = [
            'global' => 'Global - Todos los Modulos',
            'inventario' => 'Inventarios',
            'productos' => 'Productos',
            'kardex' => 'Kardex',
            'compras' => 'Compras',
            'transferencias' => 'Transferencias',
            'ventas' => 'Ventas',
            'cobranzas' => 'Cobranzas',
            'clientes' => 'Clientes',
            'proveedores' => 'Proveedores',
            'caja' => 'Caja - Movimientos',
            'arqueos' => 'Caja - Arqueos',
            'pedidos' => 'Pedidos',
            'contabilidad' => 'Contabilidad - Asientos',
            'usuarios' => 'Usuarios',
            'rutas' => 'Ventas - Rutas',
            'pagos_proveedores' => 'Pagos a Proveedores',
        ];
        $tipo = strtolower(trim((string) $request->query('tipo', 'inventario')));
        if (! array_key_exists($tipo, $tipos)) {
            $tipo = 'inventario';
        }

        [$title, $headers, $rows, $datasetError] = $this->resolveDatasetSafe($tipo);

        $previewRows = array_slice($rows, 0, 50);
        $totalRows = count($rows);

        $aiPrompt = trim((string) $request->query('ai_prompt', ''));
        $aiSpec = null;
        $aiTitle = null;
        $aiHeaders = [];
        $aiPreviewRows = [];
        $aiTotalRows = 0;
        $aiError = null;
        if ($aiPrompt !== '') {
            try {
                $aiSpec = $this->inferAiSpec($aiPrompt);
                [$aiTitle, $aiHeaders, $aiRows, $aiDatasetError] = $this->resolveDatasetSafe($aiSpec['tipo']);
                [$aiHeaders, $aiRows] = $this->applyAiSpecToDataset($aiHeaders, $aiRows, $aiSpec);
                $aiPreviewRows = array_slice($aiRows, 0, 50);
                $aiTotalRows = count($aiRows);
                $aiError = $aiDatasetError;
            } catch (\Throwable $e) {
                report($e);
                $aiError = 'No se pudo procesar la solicitud asistida en este momento.';
                $aiSpec = [
                    'tipo' => $tipo,
                    'date_from' => null,
                    'date_to' => null,
                    'explicacion' => 'No se pudo interpretar la solicitud por un error interno.',
                ];
                $aiTitle = 'Reporte asistido';
                $aiHeaders = [];
                $aiPreviewRows = [];
                $aiTotalRows = 0;
            }
        }

        $reportCards = [
            [
                'title' => 'Gerencial',
                'subtitle' => 'Resultado, flujo de caja, cartera, riesgo y alertas ejecutivas.',
                'route' => route('reportes.gerencial'),
                'kpi' => 'Tablero de direccion',
            ],
            [
                'title' => 'Ventas',
                'subtitle' => 'Ingresos, cobranzas, metas, rutas y alertas comerciales.',
                'route' => route('reportes.ventas'),
                'kpi' => 'Tablero operativo y gerencial',
            ],
            [
                'title' => 'Inventario',
                'subtitle' => 'Reposicion, vencimientos, valorizacion y productos sin movimiento.',
                'route' => route('reportes.inventario'),
                'kpi' => 'Control de stock y rotacion',
            ],
            [
                'title' => 'Clientes',
                'subtitle' => 'Cartera, antiguedad de deuda, top deudores y actividad comercial.',
                'route' => route('reportes.clientes'),
                'kpi' => 'Cartera y riesgo comercial',
            ],
            [
                'title' => 'Caja',
                'subtitle' => 'Ingresos, egresos, arqueos y medios de cobro.',
                'route' => route('reportes.caja'),
                'kpi' => 'Liquidez operativa',
            ],
            [
                'title' => 'Proveedores',
                'subtitle' => 'Compras, pagos, saldo pendiente y concentracion de compras.',
                'route' => route('reportes.proveedores'),
                'kpi' => 'Abastecimiento y CxP',
            ],
        ];

        return view('reportes.index', compact(
            'tipos',
            'tipo',
            'title',
            'headers',
            'previewRows',
            'totalRows',
            'datasetError',
            'aiPrompt',
            'aiSpec',
            'aiTitle',
            'aiHeaders',
            'aiPreviewRows',
            'aiTotalRows',
            'aiError',
            'reportCards'
        ));
    }

    public function create(): RedirectResponse
    {
        return $this->redirectUnavailableAction();
    }

    public function store(): RedirectResponse
    {
        return $this->redirectUnavailableAction();
    }

    public function show($id = null): RedirectResponse
    {
        return $this->redirectUnavailableAction();
    }

    public function edit($id = null): RedirectResponse
    {
        return $this->redirectUnavailableAction();
    }

    public function update($id = null): RedirectResponse
    {
        return $this->redirectUnavailableAction();
    }

    public function destroy($id = null): RedirectResponse
    {
        return $this->redirectUnavailableAction();
    }

    public function ventas(Request $request): View
    {
        return view('reportes.ventas', $this->buildVentasDashboardData($request));
    }

    public function exportarVentasXlsx(Request $request): Response
    {
        $data = $this->buildVentasDashboardData($request);
        $files = $this->buildWorkbookFiles([
            'Resumen' => $this->ventasDashboardExportRows($data),
            'Detalle Ventas' => $this->ventasDashboardDetalleVentasRows($data),
            'Utilidad Productos' => $this->ventasDashboardUtilidadProductosRows($data),
            'Rutas' => $this->ventasDashboardRutasRows($data),
            'Presentaciones' => $this->ventasDashboardPresentacionesRows($data),
        ]);

        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="tablero_ventas.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    public function exportarVentasPdf(Request $request): Response
    {
        $data = $this->buildVentasDashboardData($request);

        return response()->view('reportes.ventas_export_pdf', $data);
    }

    public function gerencial(Request $request): View
    {
        return view('reportes.gerencial', $this->buildGerencialDashboardData($request));
    }

    public function exportarGerencialXlsx(Request $request): Response
    {
        $data = $this->buildGerencialDashboardData($request);
        $files = $this->buildWorkbookFiles([
            'Resumen' => $this->gerencialDashboardExportRows($data),
            'Top Deudores' => $this->gerencialDashboardTopDeudoresRows($data),
            'Categorias' => $this->gerencialDashboardCategoriasRows($data),
        ]);
        $xlsx = $this->buildZipWithoutExtension($files);

        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="tablero_gerencial.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    public function exportarGerencialPdf(Request $request): Response
    {
        $data = $this->buildGerencialDashboardData($request);

        return response()->view('reportes.gerencial_export_pdf', $data);
    }

    private function redirectUnavailableAction(): RedirectResponse
    {
        return redirect()
            ->route('reportes.index')
            ->with('warning', 'La accion solicitada no esta disponible en el modulo de reportes.');
    }

    private function buildGerencialDashboardData(Request $request): array
    {
        $fechaDesde = trim((string) $request->query('fecha_desde', now()->startOfMonth()->toDateString()));
        $fechaHasta = trim((string) $request->query('fecha_hasta', now()->toDateString()));
        if ($fechaDesde > $fechaHasta) {
            [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
        }

        $desde = Carbon::parse($fechaDesde)->startOfDay();
        $hasta = Carbon::parse($fechaHasta)->endOfDay();
        $dias = max(1, $desde->diffInDays($hasta) + 1);

        $periodoAnteriorDesde = $desde->copy()->subDays($dias)->toDateString();
        $periodoAnteriorHasta = $desde->copy()->subDay()->toDateString();

        $ventasActual = Venta::query()
            ->where('estado', 'confirmada')
            ->whereDate('fecha', '>=', $fechaDesde)
            ->whereDate('fecha', '<=', $fechaHasta);
        $ventasAnterior = Venta::query()
            ->where('estado', 'confirmada')
            ->whereDate('fecha', '>=', $periodoAnteriorDesde)
            ->whereDate('fecha', '<=', $periodoAnteriorHasta);

        $montoVentas = (float) (clone $ventasActual)->sum('total');
        $montoVentasAnterior = (float) (clone $ventasAnterior)->sum('total');
        $cantidadVentas = (int) (clone $ventasActual)->count();
        $ticketPromedio = $cantidadVentas > 0 ? round($montoVentas / $cantidadVentas, 2) : 0.0;

        $costoVentas = (float) abs((float) Kardex::query()
            ->join('ventas', 'ventas.id', '=', 'kardex.documento_id')
            ->where('kardex.tipo', 'OUT')
            ->where('kardex.documento_tipo', 'venta')
            ->where('ventas.estado', 'confirmada')
            ->whereDate('ventas.fecha', '>=', $fechaDesde)
            ->whereDate('ventas.fecha', '<=', $fechaHasta)
            ->sum('kardex.costo_total'));
        $margenBruto = round($montoVentas - $costoVentas, 2);
        $margenBrutoPct = $montoVentas > 0 ? round(($margenBruto / $montoVentas) * 100, 2) : 0.0;

        $cobranzas = (float) Cobranza::query()
            ->whereDate('fecha', '>=', $fechaDesde)
            ->whereDate('fecha', '<=', $fechaHasta)
            ->sum('monto');
        $pagosProveedores = (float) PagoProveedor::query()
            ->whereDate('fecha', '>=', $fechaDesde)
            ->whereDate('fecha', '<=', $fechaHasta)
            ->sum('monto');

        $ingresosCaja = (float) DB::table('movimientos_caja')
            ->where('tipo', 'ingreso')
            ->whereDate('created_at', '>=', $fechaDesde)
            ->whereDate('created_at', '<=', $fechaHasta)
            ->sum('monto');
        $egresosCaja = (float) DB::table('movimientos_caja')
            ->where('tipo', 'egreso')
            ->whereDate('created_at', '>=', $fechaDesde)
            ->whereDate('created_at', '<=', $fechaHasta)
            ->sum('monto');

        $utilidadOperativaEstimada = round($margenBruto - $egresosCaja, 2);
        $flujoCajaNeto = round($ingresosCaja - $egresosCaja, 2);
        $flujoComercialNeto = round($cobranzas - $pagosProveedores, 2);

        $cobranzasAnterior = (float) Cobranza::query()
            ->whereDate('fecha', '>=', $periodoAnteriorDesde)
            ->whereDate('fecha', '<=', $periodoAnteriorHasta)
            ->sum('monto');
        $flujoCajaNetoAnterior = round(
            (float) DB::table('movimientos_caja')->where('tipo', 'ingreso')->whereDate('created_at', '>=', $periodoAnteriorDesde)->whereDate('created_at', '<=', $periodoAnteriorHasta)->sum('monto')
            - (float) DB::table('movimientos_caja')->where('tipo', 'egreso')->whereDate('created_at', '>=', $periodoAnteriorDesde)->whereDate('created_at', '<=', $periodoAnteriorHasta)->sum('monto'),
            2
        );

        $carteraBuckets = Venta::query()
            ->where('estado', 'confirmada')
            ->where('saldo', '>', 0)
            ->selectRaw("
                SUM(CASE WHEN DATEDIFF(CURDATE(), fecha) BETWEEN 0 AND 30 THEN saldo ELSE 0 END) AS b_0_30,
                SUM(CASE WHEN DATEDIFF(CURDATE(), fecha) BETWEEN 31 AND 60 THEN saldo ELSE 0 END) AS b_31_60,
                SUM(CASE WHEN DATEDIFF(CURDATE(), fecha) BETWEEN 61 AND 90 THEN saldo ELSE 0 END) AS b_61_90,
                SUM(CASE WHEN DATEDIFF(CURDATE(), fecha) > 90 THEN saldo ELSE 0 END) AS b_90_plus,
                SUM(saldo) AS total
            ")
            ->first();

        $topDeudores = Cliente::query()
            ->join('ventas', 'ventas.cliente_id', '=', 'clientes.id')
            ->where('ventas.estado', 'confirmada')
            ->where('ventas.saldo', '>', 0)
            ->groupBy('clientes.id', 'clientes.nombre', 'clientes.company_name')
            ->selectRaw('clientes.id, clientes.nombre, clientes.company_name, SUM(ventas.saldo) as deuda_total, COUNT(ventas.id) as facturas')
            ->orderByDesc('deuda_total')
            ->limit(10)
            ->get();

        $valorInventario = (float) StockAlmacen::query()
            ->join('productos', 'productos.id', '=', 'stock_almacenes.producto_id')
            ->selectRaw('SUM(stock_almacenes.stock_actual * COALESCE(stock_almacenes.costo_promedio, productos.precio_compra, 0)) as total')
            ->value('total');

        $stockCritico = (int) StockAlmacen::query()
            ->join('productos', 'productos.id', '=', 'stock_almacenes.producto_id')
            ->whereRaw('stock_almacenes.stock_actual <= COALESCE(productos.stock_minimo, 0)')
            ->count();

        $diasInventario = $costoVentas > 0
            ? round(($valorInventario / $costoVentas) * $dias, 1)
            : null;
        $rotacionInventario = $valorInventario > 0
            ? round($costoVentas / $valorInventario, 3)
            : 0.0;

        $ventasPorCategoria = DB::table('detalle_ventas')
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->join('productos', 'productos.id', '=', 'detalle_ventas.producto_id')
            ->leftJoin('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->where('ventas.estado', 'confirmada')
            ->whereDate('ventas.fecha', '>=', $fechaDesde)
            ->whereDate('ventas.fecha', '<=', $fechaHasta)
            ->groupBy('categorias.id', 'categorias.nombre')
            ->selectRaw('COALESCE(categorias.nombre, \'SIN CATEGORIA\') as categoria, SUM(detalle_ventas.subtotal) as monto, SUM(detalle_ventas.cantidad) as unidades')
            ->orderByDesc('monto')
            ->limit(12)
            ->get();

        $alertas = collect();
        if ($margenBrutoPct < 15) {
            $alertas->push(['nivel' => 'alto', 'mensaje' => 'Margen bruto bajo (menor a 15%). Revisar precios y costos.']);
        }
        if ($this->calcularVariacion($montoVentasAnterior, $montoVentas) < -10) {
            $alertas->push(['nivel' => 'alto', 'mensaje' => 'Caida de ventas superior al 10% versus periodo anterior.']);
        }
        if ((float) ($carteraBuckets->b_90_plus ?? 0) > ((float) ($carteraBuckets->total ?? 0) * 0.25)) {
            $alertas->push(['nivel' => 'alto', 'mensaje' => 'Cartera vencida mayor a 90 dias supera 25% del total.']);
        }
        if ($stockCritico > 15) {
            $alertas->push(['nivel' => 'medio', 'mensaje' => 'Stock critico elevado. Revisar reposicion urgente.']);
        }
        if ($flujoCajaNeto < 0) {
            $alertas->push(['nivel' => 'alto', 'mensaje' => 'Flujo neto de caja negativo en el periodo analizado.']);
        }
        if ($alertas->isEmpty()) {
            $alertas->push(['nivel' => 'ok', 'mensaje' => 'Sin alertas criticas para el periodo seleccionado.']);
        }

        $proyeccion30 = [
            'ventas' => round(($montoVentas / $dias) * 30, 2),
            'cobranzas' => round(($cobranzas / $dias) * 30, 2),
            'flujo_caja' => round(($flujoCajaNeto / $dias) * 30, 2),
            'utilidad_operativa' => round(($utilidadOperativaEstimada / $dias) * 30, 2),
        ];

        return [
            'fechaDesde' => $fechaDesde,
            'fechaHasta' => $fechaHasta,
            'periodoAnteriorDesde' => $periodoAnteriorDesde,
            'periodoAnteriorHasta' => $periodoAnteriorHasta,
            'kpis' => [
                'ventas' => $montoVentas,
                'costo' => $costoVentas,
                'margen_bruto' => $margenBruto,
                'margen_bruto_pct' => $margenBrutoPct,
                'utilidad_operativa' => $utilidadOperativaEstimada,
                'ticket_promedio' => $ticketPromedio,
                'cobranzas' => $cobranzas,
                'pagos_proveedores' => $pagosProveedores,
                'flujo_caja_neto' => $flujoCajaNeto,
                'flujo_comercial_neto' => $flujoComercialNeto,
                'valor_inventario' => $valorInventario,
                'stock_critico' => $stockCritico,
                'rotacion_inventario' => $rotacionInventario,
                'dias_inventario' => $diasInventario,
            ],
            'variaciones' => [
                'ventas' => $this->calcularVariacion($montoVentasAnterior, $montoVentas),
                'cobranzas' => $this->calcularVariacion($cobranzasAnterior, $cobranzas),
                'flujo_caja_neto' => $this->calcularVariacion($flujoCajaNetoAnterior, $flujoCajaNeto),
            ],
            'cartera' => [
                'b_0_30' => (float) ($carteraBuckets->b_0_30 ?? 0),
                'b_31_60' => (float) ($carteraBuckets->b_31_60 ?? 0),
                'b_61_90' => (float) ($carteraBuckets->b_61_90 ?? 0),
                'b_90_plus' => (float) ($carteraBuckets->b_90_plus ?? 0),
                'total' => (float) ($carteraBuckets->total ?? 0),
            ],
            'topDeudores' => $topDeudores,
            'ventasPorCategoria' => $ventasPorCategoria,
            'alertas' => $alertas,
            'proyeccion30' => $proyeccion30,
        ];
    }

    private function buildVentasDashboardData(Request $request): array
    {
        $fechaDesde = trim((string) $request->query('fecha_desde', ''));
        $fechaHasta = trim((string) $request->query('fecha_hasta', ''));
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $rutaId = (int) $request->query('ruta_id', 0);
        $tipoVenta = trim((string) $request->query('tipo', ''));
        $estadoVenta = trim((string) $request->query('estado', ''));
        $periodoMeta = trim((string) $request->query('periodo_meta', now()->format('Y-m')));
        $rangoCompleto = $fechaDesde !== '' && $fechaHasta !== '';

        if ($rangoCompleto && $fechaDesde > $fechaHasta) {
            [$fechaDesde, $fechaHasta] = [$fechaHasta, $fechaDesde];
        }

        [$metaAnio, $metaMes] = $this->resolverPeriodoMeta($periodoMeta);
        $periodoMeta = sprintf('%04d-%02d', $metaAnio, $metaMes);
        $vendedores = User::query()
            ->whereIn('user_type', ['VENDEDOR', 'DISTRIBUIDOR'])
            ->orWhereIn('id', Venta::query()->select('vendedor_id')->whereNotNull('vendedor_id')->distinct())
            ->orWhereIn('id', RutaVenta::query()->select('vendedor_id')->whereNotNull('vendedor_id')->distinct())
            ->orderBy('name')
            ->get(['id', 'name', 'first_name', 'last_name']);
        $rutas = RutaVenta::query()->with('vendedor:id,name,first_name,last_name')->orderBy('nombre')->get(['id', 'nombre', 'vendedor_id']);

        if (! $rangoCompleto) {
            return [
                'fechaDesde' => $fechaDesde,
                'fechaHasta' => $fechaHasta,
                'vendedorId' => $vendedorId,
                'rutaId' => $rutaId,
                'tipoVenta' => $tipoVenta,
                'estadoVenta' => $estadoVenta,
                'periodoMeta' => $periodoMeta,
                'rangoCompleto' => false,
                'kpis' => [],
                'comparativo' => [
                    'label_actual' => 'Mes actual',
                    'label_anterior' => 'Mes anterior',
                    'actual' => [],
                    'anterior' => [],
                    'variacion' => [],
                ],
                'alertas' => [],
                'ventasPorDia' => collect(),
                'rendimientoVendedores' => collect(),
                'rendimientoRutas' => collect(),
                'ventasRecientes' => collect(),
                'utilidadPorProducto' => collect(),
                'ventasPorPresentacion' => collect(),
                'ventasPorDiaMax' => 1.0,
                'metas' => collect(),
                'cumplimientoMetas' => collect(),
                'rankingVendedoresTop' => collect(),
                'rankingVendedoresBottom' => collect(),
                'comparativoVendedores' => collect(),
                'vendedores' => $vendedores,
                'rutas' => $rutas,
            ];
        }

        $baseVentas = Venta::query()
            ->with(['cliente.rutaVenta', 'vendedor'])
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('ventas.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('ventas.fecha', '<=', $fechaHasta))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when(in_array($tipoVenta, ['contado', 'credito'], true), fn ($query) => $query->where('ventas.tipo', $tipoVenta))
            ->when(in_array($estadoVenta, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('ventas.estado', $estadoVenta))
            ->when($rutaId > 0, function ($query) use ($rutaId) {
                $query->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $rutaId));
            });

        $ventasConfirmadas = (clone $baseVentas)->where('ventas.estado', 'confirmada');
        $ventasBorrador = (clone $baseVentas)->where('ventas.estado', 'borrador');
        $bonificacionesConfirmadas = $this->buildBonificacionesQuery($fechaDesde, $fechaHasta, $vendedorId, $rutaId, $tipoVenta, $estadoVenta);

        $kpis = [
            'ventas_confirmadas' => (int) (clone $ventasConfirmadas)->count(),
            'monto_confirmado' => (float) (clone $ventasConfirmadas)->sum('total'),
            'ticket_promedio' => (float) ((clone $ventasConfirmadas)->avg('total') ?? 0),
            'ventas_borrador' => (int) (clone $ventasBorrador)->count(),
            'saldo_pendiente' => (float) (clone $ventasConfirmadas)->sum('saldo'),
            'ventas_con_bonificacion' => (int) (clone $bonificacionesConfirmadas)->distinct('detalle_ventas.venta_id')->count('detalle_ventas.venta_id'),
            'unidades_bonificadas' => (float) (clone $bonificacionesConfirmadas)->sum('detalle_ventas.cantidad'),
        ];

        $baseCobranzas = Cobranza::query()
            ->join('ventas', 'ventas.id', '=', 'cobranzas.venta_id')
            ->leftJoin('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('cobranzas.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('cobranzas.fecha', '<=', $fechaHasta))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId));

        $kpis['cobranzas_registradas'] = (int) (clone $baseCobranzas)->count();
        $kpis['monto_cobrado'] = (float) (clone $baseCobranzas)->sum('cobranzas.monto');
        $kpis['efectividad_cobro'] = $kpis['monto_confirmado'] > 0
            ? round(($kpis['monto_cobrado'] / $kpis['monto_confirmado']) * 100, 2)
            : 0.0;
        $kpis['monto_costo_vendido'] = (float) (clone $ventasConfirmadas)
            ->join('detalle_ventas', 'detalle_ventas.venta_id', '=', 'ventas.id')
            ->leftJoin('productos', 'productos.id', '=', 'detalle_ventas.producto_id')
            ->sum(DB::raw('COALESCE(detalle_ventas.costo_total_historico, detalle_ventas.cantidad * COALESCE(productos.precio_compra, 0))'));
        $kpis['utilidad_bruta'] = round($kpis['monto_confirmado'] - $kpis['monto_costo_vendido'], 2);
        $kpis['ganancia_estimada'] = $kpis['utilidad_bruta'];
        $kpis['margen_ganancia'] = $kpis['monto_confirmado'] > 0
            ? round(($kpis['utilidad_bruta'] / $kpis['monto_confirmado']) * 100, 2)
            : 0.0;
        $comparativo = $this->buildComparativoMensual($request, $tipoVenta, $estadoVenta);

        $ventasPorDia = (clone $ventasConfirmadas)
            ->selectRaw('DATE(ventas.fecha) as fecha, COUNT(*) as cantidad, SUM(ventas.total) as total')
            ->groupBy(DB::raw('DATE(ventas.fecha)'))
            ->orderBy('fecha')
            ->get();

        $rendimientoVendedores = (clone $ventasConfirmadas)
            ->selectRaw('ventas.vendedor_id, COUNT(*) as ventas_count, SUM(ventas.total) as monto_total, SUM(ventas.saldo) as saldo_total')
            ->groupBy('ventas.vendedor_id')
            ->orderByDesc('monto_total')
            ->with('vendedor:id,name,first_name,last_name')
            ->get();

        $rendimientoRutas = (clone $ventasConfirmadas)
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->leftJoin('rutas_ventas', 'rutas_ventas.id', '=', 'clientes.ruta_venta_id')
            ->selectRaw('clientes.ruta_venta_id, rutas_ventas.nombre as ruta_nombre, COUNT(*) as ventas_count, SUM(ventas.total) as monto_total, SUM(ventas.saldo) as saldo_total')
            ->groupBy('clientes.ruta_venta_id', 'rutas_ventas.nombre')
            ->orderByDesc('monto_total')
            ->get();

        $ventasPorPresentacion = DetalleVenta::query()
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->leftJoin('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('ventas.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('ventas.fecha', '<=', $fechaHasta))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when(in_array($tipoVenta, ['contado', 'credito'], true), fn ($query) => $query->where('ventas.tipo', $tipoVenta))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
            ->where('ventas.estado', 'confirmada')
            ->selectRaw("
                COALESCE(NULLIF(TRIM(detalle_ventas.presentacion_nombre), ''), UPPER(COALESCE(detalle_ventas.presentacion_codigo, 'UND'))) as presentacion,
                COUNT(*) as lineas,
                SUM(COALESCE(detalle_ventas.cantidad_presentacion, 0)) as cantidad_presentacion_total,
                SUM(COALESCE(detalle_ventas.cantidad, 0)) as cantidad_unidades_total,
                SUM(COALESCE(detalle_ventas.subtotal, 0)) as monto_total,
                SUM(CASE WHEN COALESCE(detalle_ventas.es_bonificacion, 0) = 1 THEN COALESCE(detalle_ventas.cantidad_presentacion, 0) ELSE 0 END) as bonificacion_presentacion_total,
                SUM(CASE WHEN COALESCE(detalle_ventas.es_bonificacion, 0) = 1 THEN COALESCE(detalle_ventas.cantidad, 0) ELSE 0 END) as bonificacion_unidades_total
            ")
            ->groupBy('presentacion')
            ->orderByDesc('monto_total')
            ->get();

        $utilidadPorProducto = DetalleVenta::query()
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->leftJoin('productos', 'productos.id', '=', 'detalle_ventas.producto_id')
            ->leftJoin('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('ventas.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('ventas.fecha', '<=', $fechaHasta))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when(in_array($tipoVenta, ['contado', 'credito'], true), fn ($query) => $query->where('ventas.tipo', $tipoVenta))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
            ->where('ventas.estado', 'confirmada')
            ->selectRaw("
                detalle_ventas.producto_id,
                productos.codigo as codigo,
                productos.nombre,
                SUM(COALESCE(detalle_ventas.cantidad, 0)) as cantidad_unidades,
                SUM(COALESCE(detalle_ventas.subtotal, 0)) as monto_vendido,
                CASE
                    WHEN SUM(COALESCE(detalle_ventas.cantidad, 0)) > 0
                    THEN SUM(COALESCE(detalle_ventas.costo_total_historico, COALESCE(detalle_ventas.cantidad, 0) * COALESCE(productos.precio_compra, 0))) / SUM(COALESCE(detalle_ventas.cantidad, 0))
                    ELSE 0
                END as costo_unitario_promedio,
                SUM(COALESCE(detalle_ventas.costo_total_historico, COALESCE(detalle_ventas.cantidad, 0) * COALESCE(productos.precio_compra, 0))) as costo_total,
                SUM(COALESCE(detalle_ventas.subtotal, 0) - COALESCE(detalle_ventas.costo_total_historico, COALESCE(detalle_ventas.cantidad, 0) * COALESCE(productos.precio_compra, 0))) as utilidad_total
            ")
            ->groupBy('detalle_ventas.producto_id', 'productos.codigo', 'productos.nombre')
            ->orderByDesc('utilidad_total')
            ->get();

        $alertas = [
            'borradores_antiguos' => Venta::query()
                ->where('estado', 'borrador')
                ->whereDate('fecha', '<=', now()->subDays(2)->toDateString())
                ->count(),
            'creditos_sin_abono' => Venta::query()
                ->where('estado', 'confirmada')
                ->where('tipo', 'credito')
                ->where('saldo', '>', 0)
                ->whereDate('fecha', '<=', now()->subDays(7)->toDateString())
                ->whereDoesntHave('cobranzas')
                ->when($vendedorId > 0, fn ($query) => $query->where('vendedor_id', $vendedorId))
                ->when($rutaId > 0, function ($query) use ($rutaId) {
                    $query->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $rutaId));
                })
                ->count(),
            'clientes_sobre_limite' => DB::table('clientes')
                ->leftJoinSub(
                    Venta::query()
                        ->selectRaw('cliente_id, SUM(saldo) as deuda_total')
                        ->where('estado', 'confirmada')
                        ->where('saldo', '>', 0)
                        ->groupBy('cliente_id'),
                    'dv',
                    fn ($join) => $join->on('dv.cliente_id', '=', 'clientes.id')
                )
                ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
                ->where(function ($query) {
                    $query->whereNull('clientes.credito_sin_limite')
                        ->orWhere('clientes.credito_sin_limite', false);
                })
                ->whereRaw('COALESCE(clientes.limite_credito, 0) > 0')
                ->whereRaw('COALESCE(dv.deuda_total, 0) > clientes.limite_credito')
                ->count(),
            'visitas_atrasadas' => RutaClienteProgramacion::query()
                ->whereDate('programado_para', '<', now()->toDateString())
                ->whereIn('estado', ['pendiente', 'en_progreso'])
                ->when($rutaId > 0, fn ($query) => $query->where('ruta_venta_id', $rutaId))
                ->when($vendedorId > 0, function ($query) use ($vendedorId) {
                    $query->whereHas('rutaVenta', fn ($rutaQuery) => $rutaQuery->where('vendedor_id', $vendedorId));
                })
                ->count(),
        ];

        $metas = MetaVenta::query()
            ->with(['vendedor:id,name,first_name,last_name', 'ruta:id,nombre,vendedor_id'])
            ->where('anio', $metaAnio)
            ->where('mes', $metaMes)
            ->orderBy('scope_type')
            ->orderBy('id')
            ->get();

        $cumplimientoMetas = $metas->map(function (MetaVenta $meta) use ($metaAnio, $metaMes) {
            $desde = Carbon::create($metaAnio, $metaMes, 1)->startOfMonth()->toDateString();
            $hasta = Carbon::create($metaAnio, $metaMes, 1)->endOfMonth()->toDateString();

            $ventasQuery = Venta::query()
                ->where('estado', 'confirmada')
                ->whereDate('fecha', '>=', $desde)
                ->whereDate('fecha', '<=', $hasta);
            $cobranzasQuery = Cobranza::query()
                ->join('ventas', 'ventas.id', '=', 'cobranzas.venta_id')
                ->leftJoin('clientes', 'clientes.id', '=', 'ventas.cliente_id')
                ->whereDate('cobranzas.fecha', '>=', $desde)
                ->whereDate('cobranzas.fecha', '<=', $hasta);
            $visitasQuery = RutaClienteProgramacion::query()
                ->whereDate('programado_para', '>=', $desde)
                ->whereDate('programado_para', '<=', $hasta)
                ->where('estado', RutaClienteProgramacion::STATUS_REALIZADA);

            if ($meta->scope_type === 'vendedor' && $meta->user_id) {
                $ventasQuery->where('vendedor_id', $meta->user_id);
                $cobranzasQuery->where('ventas.vendedor_id', $meta->user_id);
                $visitasQuery->whereHas('rutaVenta', fn ($rutaQuery) => $rutaQuery->where('vendedor_id', $meta->user_id));
            }

            if ($meta->scope_type === 'ruta' && $meta->ruta_venta_id) {
                $ventasQuery->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $meta->ruta_venta_id));
                $cobranzasQuery->where('clientes.ruta_venta_id', $meta->ruta_venta_id);
                $visitasQuery->where('ruta_venta_id', $meta->ruta_venta_id);
            }

            $montoVentas = (float) $ventasQuery->sum('total');
            $montoCobranzas = (float) $cobranzasQuery->sum('cobranzas.monto');
            $clientesVisitados = (int) $visitasQuery->distinct('cliente_id')->count('cliente_id');

            return [
                'meta' => $meta,
                'monto_ventas_real' => $montoVentas,
                'monto_cobranzas_real' => $montoCobranzas,
                'clientes_visitados_real' => $clientesVisitados,
                'avance_ventas' => $meta->meta_monto_ventas > 0 ? round(($montoVentas / (float) $meta->meta_monto_ventas) * 100, 1) : null,
                'avance_cobranzas' => $meta->meta_monto_cobranzas > 0 ? round(($montoCobranzas / (float) $meta->meta_monto_cobranzas) * 100, 1) : null,
                'avance_visitas' => $meta->meta_clientes_visitados > 0 ? round(($clientesVisitados / (float) $meta->meta_clientes_visitados) * 100, 1) : null,
                'status_ventas' => $this->resolverSemaforoMeta($meta->meta_monto_ventas > 0 ? round(($montoVentas / (float) $meta->meta_monto_ventas) * 100, 1) : null),
                'status_cobranzas' => $this->resolverSemaforoMeta($meta->meta_monto_cobranzas > 0 ? round(($montoCobranzas / (float) $meta->meta_monto_cobranzas) * 100, 1) : null),
                'status_visitas' => $this->resolverSemaforoMeta($meta->meta_clientes_visitados > 0 ? round(($clientesVisitados / (float) $meta->meta_clientes_visitados) * 100, 1) : null),
            ];
        });

        $ventasRecientes = (clone $baseVentas)
            ->with(['cliente.rutaVenta', 'vendedor', 'detalles'])
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->limit(12)
            ->get();

        $ventasPorDiaMax = max(1, (float) ($ventasPorDia->max('total') ?? 0));

        $rankingVendedores = $rendimientoVendedores
            ->filter(fn ($fila) => (float) ($fila->monto_total ?? 0) > 0)
            ->values();
        $comparativoVendedores = $this->buildComparativoVendedores($request, $tipoVenta, $estadoVenta);

        return [
            'fechaDesde' => $fechaDesde,
            'fechaHasta' => $fechaHasta,
            'vendedorId' => $vendedorId,
            'rutaId' => $rutaId,
            'tipoVenta' => $tipoVenta,
            'estadoVenta' => $estadoVenta,
            'periodoMeta' => $periodoMeta,
            'rangoCompleto' => true,
            'kpis' => $kpis,
            'comparativo' => $comparativo,
            'alertas' => $alertas,
            'ventasPorDia' => $ventasPorDia,
            'rendimientoVendedores' => $rendimientoVendedores,
            'rendimientoRutas' => $rendimientoRutas,
            'utilidadPorProducto' => $utilidadPorProducto,
            'ventasPorPresentacion' => $ventasPorPresentacion,
            'ventasRecientes' => $ventasRecientes,
            'ventasPorDiaMax' => $ventasPorDiaMax,
            'metas' => $metas,
            'cumplimientoMetas' => $cumplimientoMetas,
            'rankingVendedoresTop' => $rankingVendedores->take(3),
            'rankingVendedoresBottom' => $rankingVendedores->sortBy('monto_total')->take(3)->values(),
            'comparativoVendedores' => $comparativoVendedores,
            'vendedores' => $vendedores,
            'rutas' => $rutas,
        ];
    }

    public function storeMetaVenta(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'periodo_meta' => ['required', 'date_format:Y-m'],
            'scope_type' => ['required', 'in:vendedor,ruta'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'ruta_venta_id' => ['nullable', 'integer', 'exists:rutas_ventas,id'],
            'meta_monto_ventas' => ['nullable', 'numeric', 'min:0'],
            'meta_monto_cobranzas' => ['nullable', 'numeric', 'min:0'],
            'meta_clientes_visitados' => ['nullable', 'integer', 'min:0'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        [$anio, $mes] = $this->resolverPeriodoMeta((string) $data['periodo_meta']);
        $scopeType = (string) $data['scope_type'];
        $userId = $scopeType === 'vendedor' ? (int) ($data['user_id'] ?? 0) : null;
        $rutaVentaId = $scopeType === 'ruta' ? (int) ($data['ruta_venta_id'] ?? 0) : null;

        if ($scopeType === 'vendedor' && ! $userId) {
            return back()->with('warning', 'Selecciona un vendedor para guardar la meta.');
        }

        if ($scopeType === 'ruta' && ! $rutaVentaId) {
            return back()->with('warning', 'Selecciona una ruta para guardar la meta.');
        }

        MetaVenta::query()->updateOrCreate(
            [
                'anio' => $anio,
                'mes' => $mes,
                'scope_type' => $scopeType,
                'user_id' => $scopeType === 'vendedor' ? $userId : null,
                'ruta_venta_id' => $scopeType === 'ruta' ? $rutaVentaId : null,
            ],
            [
                'meta_monto_ventas' => (float) ($data['meta_monto_ventas'] ?? 0),
                'meta_monto_cobranzas' => (float) ($data['meta_monto_cobranzas'] ?? 0),
                'meta_clientes_visitados' => (int) ($data['meta_clientes_visitados'] ?? 0),
                'observacion' => trim((string) ($data['observacion'] ?? '')) ?: null,
                'created_by' => $this->actorId(),
            ]
        );

        return redirect()
            ->route('reportes.ventas', ['periodo_meta' => sprintf('%04d-%02d', $anio, $mes)])
            ->with('success', 'Meta comercial guardada.');
    }

    public function inventario(Request $request): View
    {
        $almacenId = (int) $request->query('almacen_id', 0);
        $diasSinMovimiento = max(15, (int) $request->query('dias_sin_movimiento', 30));
        $diasVencimiento = max(7, (int) $request->query('dias_vencimiento', 30));

        $stockBase = StockAlmacen::query()
            ->join('productos', 'productos.id', '=', 'stock_almacenes.producto_id')
            ->leftJoin('almacenes', 'almacenes.id', '=', 'stock_almacenes.almacen_id')
            ->when($almacenId > 0, fn ($query) => $query->where('stock_almacenes.almacen_id', $almacenId));

        $resumen = [
            'skus_con_stock' => (int) (clone $stockBase)->where('stock_almacenes.stock_actual', '>', 0)->count(),
            'unidades' => (float) (clone $stockBase)->sum('stock_almacenes.stock_actual'),
            'valor_costo' => (float) (clone $stockBase)->selectRaw('SUM(stock_almacenes.stock_actual * COALESCE(stock_almacenes.costo_promedio, productos.precio_compra, 0)) as total')->value('total'),
            'bajo_minimo' => (int) (clone $stockBase)->whereRaw('stock_almacenes.stock_actual <= COALESCE(productos.stock_minimo, 0)')->count(),
            'sobre_maximo' => (int) (clone $stockBase)->whereRaw('COALESCE(productos.stock_maximo, 0) > 0 AND stock_almacenes.stock_actual >= productos.stock_maximo')->count(),
        ];

        $productosCriticos = (clone $stockBase)
            ->whereRaw('stock_almacenes.stock_actual <= COALESCE(productos.stock_minimo, 0)')
            ->orderBy('stock_almacenes.stock_actual')
            ->limit(12)
            ->get([
                'productos.nombre as producto',
                DB::raw('productos.codigo as codigo'),
                'almacenes.nombre as almacen',
                'stock_almacenes.stock_actual',
                'productos.stock_minimo',
                'productos.stock_maximo',
            ]);

        $sinMovimiento = Producto::query()
            ->leftJoinSub(
                Kardex::query()
                    ->selectRaw('producto_id, MAX(fecha) as ultima_fecha')
                    ->groupBy('producto_id'),
                'km',
                fn ($join) => $join->on('km.producto_id', '=', 'productos.id')
            )
            ->leftJoinSub(
                DB::table('stock_almacenes')
                    ->selectRaw('producto_id, SUM(stock_actual) as stock_total')
                    ->groupBy('producto_id'),
                'sx',
                fn ($join) => $join->on('sx.producto_id', '=', 'productos.id')
            )
            ->when($almacenId > 0, function ($query) use ($almacenId) {
                $query->whereExists(function ($sub) use ($almacenId) {
                    $sub->selectRaw('1')
                        ->from('stock_almacenes')
                        ->whereColumn('stock_almacenes.producto_id', 'productos.id')
                        ->where('stock_almacenes.almacen_id', $almacenId);
                });
            })
            ->whereRaw('COALESCE(sx.stock_total, 0) > 0')
            ->where(function ($query) use ($diasSinMovimiento) {
                $query->whereNull('km.ultima_fecha')
                    ->orWhereDate('km.ultima_fecha', '<=', now()->subDays($diasSinMovimiento)->toDateString());
            })
            ->orderByRaw("COALESCE(km.ultima_fecha, '1900-01-01') asc")
            ->limit(12)
            ->get([
                'productos.nombre',
                DB::raw('productos.codigo as codigo'),
                DB::raw('COALESCE(sx.stock_total, 0) as stock_total'),
                'km.ultima_fecha',
            ]);

        $proximosVencer = Lote::query()
            ->with(['producto:id,nombre,codigo', 'almacen:id,nombre'])
            ->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '>=', now()->toDateString())
            ->whereDate('fecha_vencimiento', '<=', now()->addDays($diasVencimiento)->toDateString())
            ->when($almacenId > 0, fn ($query) => $query->where('almacen_id', $almacenId))
            ->orderBy('fecha_vencimiento')
            ->limit(12)
            ->get();

        $valorPorAlmacen = StockAlmacen::query()
            ->join('productos', 'productos.id', '=', 'stock_almacenes.producto_id')
            ->join('almacenes', 'almacenes.id', '=', 'stock_almacenes.almacen_id')
            ->when($almacenId > 0, fn ($query) => $query->where('stock_almacenes.almacen_id', $almacenId))
            ->selectRaw('almacenes.nombre as almacen, SUM(stock_almacenes.stock_actual * COALESCE(stock_almacenes.costo_promedio, productos.precio_compra, 0)) as valor_total, SUM(stock_almacenes.stock_actual) as unidades')
            ->groupBy('almacenes.id', 'almacenes.nombre')
            ->orderByDesc('valor_total')
            ->get();

        return view('reportes.inventario', [
            'almacenId' => $almacenId,
            'diasSinMovimiento' => $diasSinMovimiento,
            'diasVencimiento' => $diasVencimiento,
            'almacenes' => DB::table('almacenes')->orderBy('nombre')->get(['id', 'nombre']),
            'resumen' => $resumen,
            'productosCriticos' => $productosCriticos,
            'sinMovimiento' => $sinMovimiento,
            'proximosVencer' => $proximosVencer,
            'valorPorAlmacen' => $valorPorAlmacen,
        ]);
    }

    public function caja(Request $request): View
    {
        $fechaDesde = trim((string) $request->query('fecha_desde', now()->startOfMonth()->toDateString()));
        $fechaHasta = trim((string) $request->query('fecha_hasta', now()->toDateString()));
        $cajaId = (int) $request->query('caja_id', 0);

        $movimientos = DB::table('movimientos_caja')
            ->join('cajas', 'cajas.id', '=', 'movimientos_caja.caja_id')
            ->leftJoin('users', 'users.id', '=', 'cajas.usuario_id')
            ->when($cajaId > 0, fn ($query) => $query->where('movimientos_caja.caja_id', $cajaId))
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('movimientos_caja.created_at', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('movimientos_caja.created_at', '<=', $fechaHasta));

        $arqueos = DB::table('arqueos')
            ->join('cajas', 'cajas.id', '=', 'arqueos.caja_id')
            ->leftJoin('users', 'users.id', '=', 'cajas.usuario_id')
            ->when($cajaId > 0, fn ($query) => $query->where('arqueos.caja_id', $cajaId))
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('arqueos.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('arqueos.fecha', '<=', $fechaHasta));

        $cobranzas = Cobranza::query()
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('fecha', '<=', $fechaHasta))
            ->when($cajaId > 0, fn ($query) => $query->whereHas('venta', fn ($ventaQuery) => $ventaQuery->where('caja_id', $cajaId)));

        $cobranzasManual = CobranzaManualCliente::query()
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('fecha', '<=', $fechaHasta))
            ->when($cajaId > 0, function ($query) use ($cajaId) {
                $query->whereExists(function ($sub) use ($cajaId) {
                    $sub->selectRaw('1')
                        ->from('movimientos_caja')
                        ->whereColumn('movimientos_caja.created_by', 'cobranzas_manual_cliente.created_by')
                        ->where('movimientos_caja.caja_id', $cajaId)
                        ->whereColumn('movimientos_caja.created_at', 'cobranzas_manual_cliente.created_at');
                });
            });

        $ventasContado = Venta::query()
            ->where('estado', 'confirmada')
            ->where('tipo', 'contado')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('fecha', '<=', $fechaHasta))
            ->when($cajaId > 0, fn ($query) => $query->where('caja_id', $cajaId));

        $resumen = [
            'cajas_abiertas' => (int) DB::table('cajas')->where('estado', 'abierta')->count(),
            'saldo_cajas_abiertas' => (float) DB::table('cajas')->where('estado', 'abierta')->sum('saldo_actual'),
            'ingresos' => (float) (clone $movimientos)->where('movimientos_caja.tipo', 'ingreso')->sum('movimientos_caja.monto'),
            'egresos' => (float) (clone $movimientos)->where('movimientos_caja.tipo', 'egreso')->sum('movimientos_caja.monto'),
            'diferencia_absoluta' => (float) abs((float) (clone $arqueos)->sum('arqueos.diferencia')),
            'cobrado' => (float) (clone $cobranzas)->sum('monto')
                + (float) (clone $cobranzasManual)->sum('monto')
                + (float) (clone $ventasContado)->sum('total'),
        ];

        $movimientosPorTipo = (clone $movimientos)
            ->selectRaw('movimientos_caja.tipo, SUM(movimientos_caja.monto) as monto_total, COUNT(*) as cantidad')
            ->groupBy('movimientos_caja.tipo')
            ->get();

        $cobrosPorMetodo = (clone $cobranzas)
            ->get(['metodo', 'monto'])
            ->map(fn ($fila) => ['metodo' => (string) ($fila->metodo ?: 'SIN_METODO'), 'monto' => (float) $fila->monto])
            ->concat(
                (clone $cobranzasManual)
                    ->get(['metodo', 'monto'])
                    ->map(fn ($fila) => ['metodo' => (string) ($fila->metodo ?: 'SIN_METODO'), 'monto' => (float) $fila->monto])
            )
            ->concat(
                (clone $ventasContado)
                    ->get(['metodo_pago', 'total'])
                    ->map(fn ($fila) => ['metodo' => (string) ($fila->metodo_pago ?: 'EFECTIVO'), 'monto' => (float) $fila->total])
            )
            ->groupBy('metodo')
            ->map(fn ($items, $metodo) => (object) [
                'metodo' => $metodo,
                'cantidad' => (int) $items->count(),
                'monto_total' => (float) $items->sum('monto'),
            ])
            ->sortByDesc('monto_total')
            ->values();

        $arqueosRecientes = (clone $arqueos)
            ->select([
                'arqueos.fecha',
                'arqueos.saldo_sistema',
                'arqueos.saldo_fisico',
                'arqueos.diferencia',
                'cajas.nombre as caja',
                DB::raw("COALESCE(CONCAT(users.first_name, ' ', users.last_name), users.name, 'Sin usuario') as usuario"),
            ])
            ->orderByDesc('arqueos.fecha')
            ->orderByDesc('arqueos.id')
            ->limit(12)
            ->get();

        $movimientosRecientes = (clone $movimientos)
            ->select([
                'movimientos_caja.created_at',
                'movimientos_caja.tipo',
                'movimientos_caja.monto',
                'movimientos_caja.concepto',
                'cajas.nombre as caja',
                DB::raw("COALESCE(CONCAT(users.first_name, ' ', users.last_name), users.name, 'Sin usuario') as usuario"),
            ])
            ->orderByDesc('movimientos_caja.id')
            ->limit(20)
            ->get();

        $cajas = DB::table('cajas')
            ->orderBy('nombre')
            ->get(['id', 'nombre']);

        return view('reportes.caja', compact(
            'fechaDesde',
            'fechaHasta',
            'cajaId',
            'resumen',
            'movimientosPorTipo',
            'cobrosPorMetodo',
            'arqueosRecientes',
            'movimientosRecientes',
            'cajas'
        ));
    }

    public function clientes(Request $request): View
    {
        $rutaId = (int) $request->query('ruta_id', 0);
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $fechaDesde = trim((string) $request->query('fecha_desde', now()->startOfMonth()->toDateString()));
        $fechaHasta = trim((string) $request->query('fecha_hasta', now()->toDateString()));

        $ventasCartera = Venta::query()
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->leftJoin('rutas_ventas', 'rutas_ventas.id', '=', 'clientes.ruta_venta_id')
            ->where('ventas.estado', 'confirmada')
            ->where('ventas.saldo', '>', 0)
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId));

        $ventasRango = Venta::query()
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->where('ventas.estado', 'confirmada')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('ventas.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('ventas.fecha', '<=', $fechaHasta))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId));

        $cobranzasRango = Cobranza::query()
            ->join('ventas', 'ventas.id', '=', 'cobranzas.venta_id')
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('cobranzas.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('cobranzas.fecha', '<=', $fechaHasta))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId));

        $resumen = [
            'clientes_activos' => (int) Cliente::query()
                ->where('estado', 'activo')
                ->when($rutaId > 0, fn ($query) => $query->where('ruta_venta_id', $rutaId))
                ->count(),
            'clientes_con_deuda' => (int) (clone $ventasCartera)->distinct('ventas.cliente_id')->count('ventas.cliente_id'),
            'cartera_total' => (float) (clone $ventasCartera)->sum('ventas.saldo'),
            'ventas_rango' => (float) (clone $ventasRango)->sum('ventas.total'),
            'cobrado_rango' => (float) (clone $cobranzasRango)->sum('cobranzas.monto'),
        ];

        $resumen['efectividad_cobro'] = $resumen['ventas_rango'] > 0
            ? round(($resumen['cobrado_rango'] / $resumen['ventas_rango']) * 100, 2)
            : 0.0;

        $topDeudores = (clone $ventasCartera)
            ->selectRaw('clientes.id, clientes.nombre, clientes.company_name, rutas_ventas.nombre as ruta, SUM(ventas.saldo) as saldo_total, COUNT(*) as ventas_pendientes, MAX(ventas.fecha) as ultima_venta')
            ->groupBy('clientes.id', 'clientes.nombre', 'clientes.company_name', 'rutas_ventas.nombre')
            ->orderByDesc('saldo_total')
            ->limit(12)
            ->get();

        $aging = [
            '0_7' => (float) (clone $ventasCartera)->whereBetween('ventas.fecha', [now()->subDays(7)->toDateString(), now()->toDateString()])->sum('ventas.saldo'),
            '8_15' => (float) (clone $ventasCartera)->whereBetween('ventas.fecha', [now()->subDays(15)->toDateString(), now()->subDays(8)->toDateString()])->sum('ventas.saldo'),
            '16_30' => (float) (clone $ventasCartera)->whereBetween('ventas.fecha', [now()->subDays(30)->toDateString(), now()->subDays(16)->toDateString()])->sum('ventas.saldo'),
            '31_plus' => (float) (clone $ventasCartera)->whereDate('ventas.fecha', '<=', now()->subDays(31)->toDateString())->sum('ventas.saldo'),
        ];

        $clientesInactivos = Cliente::query()
            ->leftJoinSub(
                Venta::query()
                    ->selectRaw('cliente_id, MAX(fecha) as ultima_venta')
                    ->where('estado', 'confirmada')
                    ->groupBy('cliente_id'),
                'vv',
                fn ($join) => $join->on('vv.cliente_id', '=', 'clientes.id')
            )
            ->leftJoin('rutas_ventas', 'rutas_ventas.id', '=', 'clientes.ruta_venta_id')
            ->where('clientes.estado', 'activo')
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
            ->where(function ($query) {
                $query->whereNull('vv.ultima_venta')
                    ->orWhereDate('vv.ultima_venta', '<=', now()->subDays(30)->toDateString());
            })
            ->orderByRaw("COALESCE(vv.ultima_venta, '1900-01-01') asc")
            ->limit(12)
            ->get([
                'clientes.nombre',
                'clientes.company_name',
                'rutas_ventas.nombre as ruta',
                'vv.ultima_venta',
            ]);

        $rutaResumen = Venta::query()
            ->join('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->leftJoin('rutas_ventas', 'rutas_ventas.id', '=', 'clientes.ruta_venta_id')
            ->where('ventas.estado', 'confirmada')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('ventas.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('ventas.fecha', '<=', $fechaHasta))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->selectRaw('rutas_ventas.nombre as ruta, SUM(ventas.total) as monto_total, SUM(ventas.saldo) as saldo_total, COUNT(DISTINCT ventas.cliente_id) as clientes')
            ->groupBy('rutas_ventas.nombre')
            ->orderByDesc('monto_total')
            ->get();

        return view('reportes.clientes', [
            'rutaId' => $rutaId,
            'vendedorId' => $vendedorId,
            'fechaDesde' => $fechaDesde,
            'fechaHasta' => $fechaHasta,
            'rutas' => RutaVenta::query()->orderBy('nombre')->get(['id', 'nombre']),
            'vendedores' => User::query()
                ->whereIn('user_type', ['VENDEDOR', 'DISTRIBUIDOR'])
                ->orWhereIn('id', Venta::query()->select('vendedor_id')->whereNotNull('vendedor_id')->distinct())
                ->orWhereIn('id', RutaVenta::query()->select('vendedor_id')->whereNotNull('vendedor_id')->distinct())
                ->orderBy('name')
                ->get(['id', 'name', 'first_name', 'last_name']),
            'resumen' => $resumen,
            'aging' => $aging,
            'topDeudores' => $topDeudores,
            'clientesInactivos' => $clientesInactivos,
            'rutaResumen' => $rutaResumen,
        ]);
    }

    public function proveedores(Request $request): View
    {
        $fechaDesde = trim((string) $request->query('fecha_desde', now()->startOfMonth()->toDateString()));
        $fechaHasta = trim((string) $request->query('fecha_hasta', now()->toDateString()));

        $pagosPorCompra = PagoProveedor::query()
            ->selectRaw('compra_id, SUM(monto) as total_pagado')
            ->groupBy('compra_id');

        $comprasBase = Compra::query()
            ->join('proveedores', 'proveedores.id', '=', 'compras.proveedor_id')
            ->leftJoinSub($pagosPorCompra, 'pp', fn ($join) => $join->on('pp.compra_id', '=', 'compras.id'))
            ->where('compras.estado', 'confirmada')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('compras.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('compras.fecha', '<=', $fechaHasta));

        $pagosBase = PagoProveedor::query()
            ->join('proveedores', 'proveedores.id', '=', 'pagos_proveedores.proveedor_id')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('pagos_proveedores.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('pagos_proveedores.fecha', '<=', $fechaHasta));

        $resumen = [
            'comprado' => (float) (clone $comprasBase)->sum('compras.total'),
            'pagado' => (float) (clone $pagosBase)->sum('pagos_proveedores.monto'),
            'proveedores_con_compra' => (int) (clone $comprasBase)->distinct('compras.proveedor_id')->count('compras.proveedor_id'),
            'ticket_promedio' => (float) ((clone $comprasBase)->avg('compras.total') ?? 0),
        ];
        $resumen['pendiente'] = (float) (clone $comprasBase)->selectRaw('SUM(GREATEST(compras.total - COALESCE(pp.total_pagado, 0), 0)) as pendiente')->value('pendiente');

        $topProveedores = (clone $comprasBase)
            ->selectRaw('proveedores.id, proveedores.nombre, COUNT(compras.id) as compras, SUM(compras.total) as total_comprado, SUM(GREATEST(compras.total - COALESCE(pp.total_pagado, 0), 0)) as saldo_pendiente')
            ->groupBy('proveedores.id', 'proveedores.nombre')
            ->orderByDesc('total_comprado')
            ->limit(12)
            ->get();

        $proveedoresPendientes = (clone $comprasBase)
            ->selectRaw('proveedores.nombre, SUM(GREATEST(compras.total - COALESCE(pp.total_pagado, 0), 0)) as saldo_pendiente, MAX(compras.fecha) as ultima_compra')
            ->groupBy('proveedores.id', 'proveedores.nombre')
            ->havingRaw('SUM(GREATEST(compras.total - COALESCE(pp.total_pagado, 0), 0)) > 0')
            ->orderByDesc('saldo_pendiente')
            ->limit(12)
            ->get();

        $proveedoresInactivos = Proveedor::query()
            ->leftJoinSub(
                Compra::query()
                    ->selectRaw('proveedor_id, MAX(fecha) as ultima_compra')
                    ->where('estado', 'confirmada')
                    ->groupBy('proveedor_id'),
                'uc',
                fn ($join) => $join->on('uc.proveedor_id', '=', 'proveedores.id')
            )
            ->where(function ($query) {
                $query->whereNull('uc.ultima_compra')
                    ->orWhereDate('uc.ultima_compra', '<=', now()->subDays(45)->toDateString());
            })
            ->orderByRaw("COALESCE(uc.ultima_compra, '1900-01-01') asc")
            ->limit(12)
            ->get(['proveedores.nombre', 'uc.ultima_compra']);

        $pagosPorMetodo = (clone $pagosBase)
            ->selectRaw("COALESCE(pagos_proveedores.metodo, 'SIN_METODO') as metodo, SUM(pagos_proveedores.monto) as monto_total, COUNT(*) as cantidad")
            ->groupBy('pagos_proveedores.metodo')
            ->orderByDesc('monto_total')
            ->get();

        return view('reportes.proveedores', compact(
            'fechaDesde',
            'fechaHasta',
            'resumen',
            'topProveedores',
            'proveedoresPendientes',
            'proveedoresInactivos',
            'pagosPorMetodo'
        ));
    }

    public function exportar(Request $request, string $tipo, string $formato): Response
    {
        $tipo = strtolower(trim($tipo));
        $formato = strtolower(trim($formato));
        if (! in_array($tipo, ['global', 'inventario', 'productos', 'kardex', 'compras', 'transferencias', 'ventas', 'cobranzas', 'clientes', 'proveedores', 'caja', 'arqueos', 'pedidos', 'contabilidad', 'usuarios', 'rutas', 'pagos_proveedores'], true)) {
            abort(404);
        }
        if (! in_array($formato, ['pdf', 'xlsx'], true)) {
            abort(404);
        }

        $aiPrompt = trim((string) $request->query('ai_prompt', ''));
        $aiSpec = null;
        if ($aiPrompt !== '') {
            $aiSpec = $this->inferAiSpec($aiPrompt);
            $tipo = $aiSpec['tipo'];
        }

        try {
            [$title, $headers, $rows] = $this->resolveDataset($tipo);
        } catch (\Throwable $e) {
            report($e);
            return redirect()
                ->route('reportes.index', ['tipo' => $tipo, 'ai_prompt' => $aiPrompt])
                ->with('error', 'No se pudo generar el reporte solicitado. Verifica los datos del modulo.');
        }
        if ($aiSpec) {
            [$headers, $rows] = $this->applyAiSpecToDataset($headers, $rows, $aiSpec);
        }

        if ($formato === 'pdf') {
            return response()->view('reportes.export_table_pdf', [
                'title' => $title,
                'headers' => $headers,
                'rows' => $rows,
            ]);
        }

        $sheetXml = $this->buildXlsxSheetXml(array_merge([$headers], $rows));
        $files = [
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
            . '<sheets><sheet name="' . htmlspecialchars($title, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '" sheetId="1" r:id="rId1"/></sheets>'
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

        $xlsx = $this->buildZipWithoutExtension($files);
        return response($xlsx, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $tipo . '_reporte.xlsx"',
            'Content-Length' => (string) strlen($xlsx),
        ]);
    }

    private function datasetInventario(): array
    {
        $rows = Producto::query()
            ->leftJoinSub(
                DB::table('stock_almacenes')
                    ->selectRaw('producto_id, SUM(stock_actual) as stock_actual')
                    ->groupBy('producto_id'),
                'sx',
                fn ($j) => $j->on('sx.producto_id', '=', 'productos.id')
            )
            ->leftJoin('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->leftJoin('unidades_medida', 'unidades_medida.id', '=', 'productos.unidad_medida_id')
            ->orderBy('productos.nombre')
            ->get([
                DB::raw('productos.codigo as codigo'),
                'productos.nombre',
                'categorias.nombre as categoria',
                'unidades_medida.abreviatura as unidad',
                DB::raw('COALESCE(sx.stock_actual,0) as stock_actual'),
                'productos.precio_compra',
                'productos.precio_venta_minorista',
            ])
            ->map(fn ($r) => [
                (string) ($r->codigo ?? '-'),
                (string) $r->nombre,
                (string) ($r->categoria ?? '-'),
                (string) ($r->unidad ?? '-'),
                number_format((float) $r->stock_actual, 4, '.', ''),
                number_format((float) $r->precio_compra, 2, '.', ''),
                number_format((float) $r->precio_venta_minorista, 2, '.', ''),
            ])->all();

        return ['Inventario', ['CODIGO', 'PRODUCTO', 'CATEGORIA', 'UNIDAD', 'STOCK_ACTUAL', 'PRECIO_COMPRA', 'PRECIO_VENTA'], $rows];
    }

    private function resolveDataset(string $tipo): array
    {
        return match ($tipo) {
            'global' => $this->datasetGlobal(),
            'inventario' => $this->datasetInventario(),
            'productos' => $this->datasetProductos(),
            'kardex' => $this->datasetKardex(),
            'compras' => $this->datasetCompras(),
            'transferencias' => $this->datasetTransferencias(),
            'ventas' => $this->datasetVentas(),
            'cobranzas' => $this->datasetCobranzas(),
            'clientes' => $this->datasetClientes(),
            'proveedores' => $this->datasetProveedores(),
            'caja' => $this->datasetCajaMovimientos(),
            'arqueos' => $this->datasetArqueos(),
            'pedidos' => $this->datasetPedidos(),
            'contabilidad' => $this->datasetContabilidadAsientos(),
            'usuarios' => $this->datasetUsuarios(),
            'rutas' => $this->datasetRutasVentas(),
            'pagos_proveedores' => $this->datasetPagosProveedores(),
        };
    }

    private function resolveDatasetSafe(string $tipo): array
    {
        try {
            [$title, $headers, $rows] = $this->resolveDataset($tipo);
            return [$title, $headers, $rows, null];
        } catch (\Throwable $e) {
            report($e);
            return [
                'Reporte no disponible',
                ['ERROR'],
                [['No se pudo cargar el dataset de tipo "' . $tipo . '".']],
                'No se pudo cargar el dataset seleccionado en este momento.',
            ];
        }
    }

    private function inferAiSpec(string $prompt): array
    {
        $originalPrompt = trim($prompt);
        $text = Str::of($originalPrompt)->lower()->ascii()->value();

        $tipo = 'inventario';
        if ((str_contains($text, 'todos') && (str_contains($text, 'modulos') || str_contains($text, 'modulo')))
            || str_contains($text, 'global')) {
            $tipo = 'global';
        } elseif (str_contains($text, 'asiento') || str_contains($text, 'contabilidad') || str_contains($text, 'diario')) {
            $tipo = 'contabilidad';
        } elseif (str_contains($text, 'pedido')) {
            $tipo = 'pedidos';
        } elseif (str_contains($text, 'usuario') || str_contains($text, 'vendedores')) {
            $tipo = 'usuarios';
        } elseif (str_contains($text, 'arqueo')) {
            $tipo = 'arqueos';
        } elseif (str_contains($text, 'ruta')) {
            $tipo = 'rutas';
        } elseif (str_contains($text, 'kardex') || str_contains($text, 'movimiento')) {
            $tipo = 'kardex';
        } elseif (str_contains($text, 'cobranza') || str_contains($text, 'cobro')) {
            $tipo = 'cobranzas';
        } elseif (str_contains($text, 'pago') && str_contains($text, 'proveedor')) {
            $tipo = 'pagos_proveedores';
        } elseif (str_contains($text, 'caja')) {
            $tipo = 'caja';
        } elseif (str_contains($text, 'venta')) {
            $tipo = 'ventas';
        } elseif (str_contains($text, 'cliente')) {
            $tipo = 'clientes';
        } elseif (str_contains($text, 'proveedor')) {
            $tipo = 'proveedores';
        } elseif (str_contains($text, 'transfer')) {
            $tipo = 'transferencias';
        } elseif (str_contains($text, 'compra')) {
            $tipo = 'compras';
        } elseif (str_contains($text, 'producto')) {
            $tipo = 'productos';
        }

        $dateFrom = null;
        $dateTo = null;
        $dateMode = null;
        if (str_contains($text, 'hoy')) {
            $dateFrom = now()->toDateString();
            $dateTo = now()->toDateString();
            $dateMode = 'today';
        } elseif (str_contains($text, 'ayer')) {
            $dateFrom = now()->subDay()->toDateString();
            $dateTo = $dateFrom;
            $dateMode = 'yesterday';
        } elseif (str_contains($text, 'semana')) {
            $dateFrom = now()->startOfWeek()->toDateString();
            $dateTo = now()->toDateString();
            $dateMode = 'week';
        } elseif (str_contains($text, 'mes')) {
            $dateFrom = now()->startOfMonth()->toDateString();
            $dateTo = now()->toDateString();
            $dateMode = 'month';
        } elseif (preg_match('/(\d+)\s*dias?/', $text, $m)) {
            $days = max(1, (int) ($m[1] ?? 1));
            $dateFrom = now()->subDays($days)->toDateString();
            $dateTo = now()->toDateString();
            $dateMode = 'days';
        }

        $limit = 200;
        if (preg_match('/\b(top|primeros?|ultimos?)\s+(\d{1,4})\b/', $text, $mLimit)) {
            $limit = max(1, min(1000, (int) ($mLimit[2] ?? 200)));
        }

        $sort = null;
        if ((str_contains($text, 'mayor') || str_contains($text, 'mas alto') || str_contains($text, 'maximo'))
            && (str_contains($text, 'monto') || str_contains($text, 'total') || str_contains($text, 'saldo'))) {
            $sort = ['field' => 'monto', 'direction' => 'desc'];
        } elseif ((str_contains($text, 'menor') || str_contains($text, 'mas bajo') || str_contains($text, 'minimo'))
            && (str_contains($text, 'monto') || str_contains($text, 'total') || str_contains($text, 'saldo'))) {
            $sort = ['field' => 'monto', 'direction' => 'asc'];
        } elseif (str_contains($text, 'reciente') || str_contains($text, 'ultimas') || str_contains($text, 'ultimos')) {
            $sort = ['field' => 'fecha', 'direction' => 'desc'];
        } elseif (str_contains($text, 'antigu')) {
            $sort = ['field' => 'fecha', 'direction' => 'asc'];
        }

        $fieldFilters = [];
        foreach (['cliente', 'producto', 'proveedor', 'ruta', 'vendedor', 'estado', 'tipo', 'metodo', 'almacen', 'categoria', 'modulo', 'dataset'] as $field) {
            if (preg_match('/\b' . preg_quote($field, '/') . '\s*[:=]\s*("?)([a-z0-9\-\s\.]{2,80})\1/i', $text, $match)) {
                $value = trim((string) ($match[2] ?? ''));
                if ($value !== '') {
                    $fieldFilters[] = ['field' => $field, 'value' => $value];
                }
            }
        }

        $groupByField = $this->extractAiGroupByField($text);
        $selectFields = $this->extractAiSelectFields($text);
        $aggregateFields = $this->extractAiAggregateFields($text);
        $countRequested = str_contains($text, 'conteo') || str_contains($text, 'cantidad') || str_contains($text, 'cuantos');

        $searchTerms = $this->extractAiSearchTerms($text, $tipo, $fieldFilters);
        $criterios = $this->buildAiCriteriaSummary(
            $dateFrom,
            $dateTo,
            $searchTerms,
            $fieldFilters,
            $sort,
            $limit,
            $groupByField,
            $selectFields,
            $aggregateFields,
            $countRequested
        );

        return [
            'tipo' => $tipo,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'date_mode' => $dateMode,
            'search_terms' => $searchTerms,
            'field_filters' => $fieldFilters,
            'group_by' => $groupByField,
            'select_fields' => $selectFields,
            'aggregate_fields' => $aggregateFields,
            'count_requested' => $countRequested,
            'sort' => $sort,
            'limit' => $limit,
            'criterios' => $criterios,
            'explicacion' => $this->buildAiExplanation($tipo, $dateFrom, $dateTo, $criterios),
            'prompt' => $originalPrompt,
        ];
    }

    private function buildAiExplanation(string $tipo, ?string $from, ?string $to, array $criterios = []): string
    {
        $label = match ($tipo) {
            'global' => 'Global',
            'inventario' => 'Inventarios',
            'productos' => 'Productos',
            'kardex' => 'Kardex',
            'compras' => 'Compras',
            'transferencias' => 'Transferencias',
            'ventas' => 'Ventas',
            'cobranzas' => 'Cobranzas',
            'clientes' => 'Clientes',
            'proveedores' => 'Proveedores',
            'caja' => 'Caja',
            'arqueos' => 'Arqueos de Caja',
            'pedidos' => 'Pedidos',
            'contabilidad' => 'Contabilidad',
            'usuarios' => 'Usuarios',
            'rutas' => 'Rutas de Venta',
            'pagos_proveedores' => 'Pagos a Proveedores',
        };

        $base = '';
        if (! $from || ! $to) {
            $base = 'Interpretado como reporte de ' . $label . ' sin filtro de fechas.';
        } else {
            $base = 'Interpretado como reporte de ' . $label . ' desde ' . $from . ' hasta ' . $to . '.';
        }

        if ($criterios === []) {
            return $base;
        }

        return $base . ' Criterios: ' . implode(' | ', $criterios) . '.';
    }

    private function applyAiSpecToDataset(array $headers, array $rows, array $spec): array
    {
        $tipo = (string) ($spec['tipo'] ?? '');
        $dateFrom = $spec['date_from'] ?? null;
        $dateTo = $spec['date_to'] ?? null;
        $dateMode = (string) ($spec['date_mode'] ?? '');

        $baseRows = $rows;
        $rows = $this->filterRowsByDate(
            $rows,
            $tipo,
            $dateFrom,
            $dateTo
        );

        // "Hoy" puede fallar por desfase de zona horaria/cierre de jornada.
        // Si no hay resultados, amplía a ayer+hoy para evitar falsos vacíos.
        if ($rows === [] && $dateMode === 'today' && $dateFrom && $dateTo) {
            $fallbackFrom = Carbon::parse($dateFrom)->subDay()->toDateString();
            $rows = $this->filterRowsByDate($baseRows, $tipo, $fallbackFrom, $dateTo);
        }

        $rows = $this->filterRowsByFieldFilters($headers, $rows, (array) ($spec['field_filters'] ?? []));
        $rows = $this->filterRowsBySearchTerms($rows, (array) ($spec['search_terms'] ?? []));
        [$headers, $rows] = $this->applyAiProjectionAndGrouping($headers, $rows, $spec);
        $rows = $this->sortRowsByAiSpec($headers, $rows, $spec['sort'] ?? null);

        $limit = (int) ($spec['limit'] ?? 200);
        $limit = max(1, min(1000, $limit));
        if (count($rows) > $limit) {
            $rows = array_slice($rows, 0, $limit);
        }

        return [$headers, array_values($rows)];
    }

    private function applyAiProjectionAndGrouping(array $headers, array $rows, array $spec): array
    {
        if ($rows === []) {
            return [$headers, $rows];
        }

        $headerMap = $this->buildHeaderIndexMap($headers);
        $groupBy = (string) ($spec['group_by'] ?? '');
        $selectFields = array_values(array_filter((array) ($spec['select_fields'] ?? []), fn ($v) => is_string($v) && trim($v) !== ''));
        $aggregateFields = array_values(array_filter((array) ($spec['aggregate_fields'] ?? []), fn ($v) => is_string($v) && trim($v) !== ''));
        $countRequested = (bool) ($spec['count_requested'] ?? false);

        if ($groupBy !== '') {
            $groupIndex = $this->findHeaderIndexForHint($headerMap, $groupBy);
            if ($groupIndex === null) {
                return [$headers, $rows];
            }

            $aggregateIndexes = [];
            foreach ($aggregateFields as $field) {
                $idx = $this->findHeaderIndexForHint($headerMap, $field);
                if ($idx !== null) {
                    $aggregateIndexes[$idx] = $headers[$idx] ?? ('COL_' . $idx);
                }
            }
            if ($aggregateIndexes === []) {
                foreach ($headers as $idx => $header) {
                    $normalized = $this->normalizeHeaderKey((string) $header);
                    if (preg_match('/(monto|total|saldo|deuda|cantidad|stock|costo|precio)/', $normalized)) {
                        $aggregateIndexes[$idx] = $header;
                    }
                }
            }

            $grouped = [];
            foreach ($rows as $row) {
                $key = trim((string) ($row[$groupIndex] ?? ''));
                if ($key === '') {
                    $key = 'SIN_DATO';
                }
                if (! array_key_exists($key, $grouped)) {
                    $grouped[$key] = [
                        '_key' => $key,
                        '_count' => 0,
                        '_sums' => array_fill_keys(array_keys($aggregateIndexes), 0.0),
                    ];
                }
                $grouped[$key]['_count']++;
                foreach ($aggregateIndexes as $idx => $_label) {
                    $grouped[$key]['_sums'][$idx] += (float) ($this->parseSortableNumber((string) ($row[$idx] ?? '')) ?? 0.0);
                }
            }

            $newHeaders = [(string) ($headers[$groupIndex] ?? strtoupper($groupBy))];
            $newRows = [];
            if ($countRequested || $aggregateIndexes === []) {
                $newHeaders[] = 'REGISTROS';
            }
            foreach ($aggregateIndexes as $idx => $label) {
                $newHeaders[] = 'SUM_' . strtoupper((string) $label);
            }

            foreach ($grouped as $item) {
                $newRow = [(string) $item['_key']];
                if ($countRequested || $aggregateIndexes === []) {
                    $newRow[] = (string) $item['_count'];
                }
                foreach ($aggregateIndexes as $idx => $_label) {
                    $newRow[] = number_format((float) ($item['_sums'][$idx] ?? 0.0), 2, '.', '');
                }
                $newRows[] = $newRow;
            }

            return [$newHeaders, $newRows];
        }

        if ($selectFields !== []) {
            $indexes = [];
            foreach ($selectFields as $field) {
                $idx = $this->findHeaderIndexForHint($headerMap, $field);
                if ($idx !== null) {
                    $indexes[$idx] = true;
                }
            }
            $indexes = array_keys($indexes);
            if ($indexes !== []) {
                $newHeaders = array_values(array_map(fn ($idx) => (string) ($headers[$idx] ?? ''), $indexes));
                $newRows = array_map(function (array $row) use ($indexes) {
                    return array_values(array_map(fn ($idx) => (string) ($row[$idx] ?? ''), $indexes));
                }, $rows);

                return [$newHeaders, $newRows];
            }
        }

        return [$headers, $rows];
    }

    private function filterRowsByFieldFilters(array $headers, array $rows, array $fieldFilters): array
    {
        if ($fieldFilters === []) {
            return $rows;
        }

        $headerMap = $this->buildHeaderIndexMap($headers);
        foreach ($fieldFilters as $filter) {
            $field = (string) ($filter['field'] ?? '');
            $value = $this->normalizeAiText((string) ($filter['value'] ?? ''));
            if ($field === '' || $value === '') {
                continue;
            }

            $index = $this->findHeaderIndexForHint($headerMap, $field);
            if ($index === null) {
                continue;
            }

            $rows = array_values(array_filter($rows, function (array $row) use ($index, $value) {
                $cell = $this->normalizeAiText((string) ($row[$index] ?? ''));
                return $cell !== '' && str_contains($cell, $value);
            }));
        }

        return $rows;
    }

    private function filterRowsBySearchTerms(array $rows, array $searchTerms): array
    {
        if ($searchTerms === []) {
            return $rows;
        }

        $terms = array_values(array_filter(array_map(
            fn ($term) => $this->normalizeAiText((string) $term),
            $searchTerms
        ), fn ($term) => $term !== ''));

        if ($terms === []) {
            return $rows;
        }

        return array_values(array_filter($rows, function (array $row) use ($terms) {
            $haystack = $this->normalizeAiText(implode(' ', array_map(fn ($v) => (string) $v, $row)));
            foreach ($terms as $term) {
                if (! str_contains($haystack, $term)) {
                    return false;
                }
            }
            return true;
        }));
    }

    private function sortRowsByAiSpec(array $headers, array $rows, mixed $sort): array
    {
        if (! is_array($sort) || $rows === []) {
            return $rows;
        }

        $field = (string) ($sort['field'] ?? '');
        $direction = strtolower((string) ($sort['direction'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        if ($field === '') {
            return $rows;
        }

        $headerMap = $this->buildHeaderIndexMap($headers);
        $index = $this->findHeaderIndexForHint($headerMap, $field);
        if ($index === null) {
            return $rows;
        }

        usort($rows, function (array $a, array $b) use ($index, $direction) {
            $aRaw = (string) ($a[$index] ?? '');
            $bRaw = (string) ($b[$index] ?? '');

            $aNum = $this->parseSortableNumber($aRaw);
            $bNum = $this->parseSortableNumber($bRaw);
            if ($aNum !== null && $bNum !== null) {
                $cmp = $aNum <=> $bNum;
            } else {
                $aDate = $this->toDateStringSafe($aRaw);
                $bDate = $this->toDateStringSafe($bRaw);
                if ($aDate !== null && $bDate !== null) {
                    $cmp = strcmp($aDate, $bDate);
                } else {
                    $cmp = strcmp($this->normalizeAiText($aRaw), $this->normalizeAiText($bRaw));
                }
            }

            return $direction === 'asc' ? $cmp : -$cmp;
        });

        return $rows;
    }

    private function buildHeaderIndexMap(array $headers): array
    {
        $map = [];
        foreach ($headers as $index => $header) {
            $normalized = $this->normalizeHeaderKey((string) $header);
            if ($normalized !== '' && ! array_key_exists($normalized, $map)) {
                $map[$normalized] = (int) $index;
            }
        }
        return $map;
    }

    private function findHeaderIndexForHint(array $headerMap, string $hint): ?int
    {
        $hint = $this->normalizeHeaderKey($hint);
        if ($hint === '') {
            return null;
        }

        $aliases = [
            'modulo' => ['modulo', 'module'],
            'dataset' => ['dataset', 'reporte'],
            'cliente' => ['cliente', 'razon_social', 'company_name'],
            'producto' => ['producto', 'nombre', 'codigo'],
            'proveedor' => ['proveedor', 'nombre'],
            'ruta' => ['ruta', 'ruta_nombre'],
            'vendedor' => ['vendedor', 'usuario'],
            'estado' => ['estado'],
            'tipo' => ['tipo'],
            'metodo' => ['metodo', 'medio_pago'],
            'almacen' => ['almacen'],
            'categoria' => ['categoria'],
            'reporte' => ['dataset', 'reporte'],
            'fecha' => ['fecha', 'created_at'],
            'monto' => ['monto', 'total', 'saldo', 'subtotal', 'deuda', 'comprado_total', 'pagado_total', 'pendiente'],
        ];

        $candidates = $aliases[$hint] ?? [$hint];
        foreach ($candidates as $candidate) {
            if (array_key_exists($candidate, $headerMap)) {
                return (int) $headerMap[$candidate];
            }
        }

        foreach ($candidates as $candidate) {
            foreach ($headerMap as $header => $index) {
                if (str_contains($header, $candidate)) {
                    return (int) $index;
                }
            }
        }

        return null;
    }

    private function normalizeHeaderKey(string $value): string
    {
        $value = Str::of($value)->lower()->ascii()->value();
        $value = preg_replace('/[^a-z0-9]+/', '_', $value) ?? '';
        return trim($value, '_');
    }

    private function normalizeAiText(string $value): string
    {
        $value = Str::of($value)->lower()->ascii()->value();
        $value = preg_replace('/\s+/', ' ', $value) ?? '';
        return trim($value);
    }

    private function parseSortableNumber(string $value): ?float
    {
        $clean = preg_replace('/[^0-9\.\-]/', '', $value) ?? '';
        if ($clean === '' || $clean === '-' || $clean === '.') {
            return null;
        }
        return is_numeric($clean) ? (float) $clean : null;
    }

    private function extractAiSearchTerms(string $text, string $tipo, array $fieldFilters): array
    {
        $quotedTerms = [];
        if (preg_match_all('/"([^"]{2,80})"/', $text, $quotedMatches)) {
            $quotedTerms = array_map(
                fn ($term) => $this->normalizeAiText((string) $term),
                $quotedMatches[1] ?? []
            );
        }

        $block = $text;
        foreach ($fieldFilters as $filter) {
            $field = preg_quote((string) ($filter['field'] ?? ''), '/');
            $value = preg_quote((string) ($filter['value'] ?? ''), '/');
            if ($field !== '' && $value !== '') {
                $block = preg_replace('/\b' . $field . '\s*[:=]\s*("?)' . $value . '\1/i', ' ', $block) ?? $block;
            }
        }

        $stopWords = [
            'de', 'del', 'la', 'el', 'los', 'las', 'y', 'o', 'en', 'con', 'sin', 'para', 'por', 'que',
            'reporte', 'mostrar', 'ver', 'datos', 'dato', 'modulo', 'modulos', 'detalle', 'detallado',
            'hoy', 'ayer', 'semana', 'mes', 'dias', 'dia', 'top', 'primeros', 'ultimos', 'mayor', 'menor',
            'inventario', 'productos', 'kardex', 'compras', 'transferencias', 'ventas', 'cobranzas', 'clientes',
            'proveedores', 'caja', 'arqueos', 'pedidos', 'contabilidad', 'usuarios', 'rutas', 'global',
            'pagos', 'proveedor', 'cliente', 'producto', 'ruta', 'vendedor', 'estado',
            'tipo', 'metodo', 'almacen', 'categoria', 'dataset',
        ];
        $stopWords[] = $tipo;

        $tokens = preg_split('/[^a-z0-9]+/', $block) ?: [];
        $tokenTerms = [];
        foreach ($tokens as $token) {
            $token = trim((string) $token);
            if ($token === '' || strlen($token) < 3) {
                continue;
            }
            if (in_array($token, $stopWords, true)) {
                continue;
            }
            $tokenTerms[] = $token;
            if (count($tokenTerms) >= 4) {
                break;
            }
        }

        $terms = array_values(array_unique(array_filter(array_merge($quotedTerms, $tokenTerms))));
        return array_slice($terms, 0, 6);
    }

    private function extractAiSelectFields(string $text): array
    {
        if (! preg_match('/\bmostrar\s+(.+?)(?:\bpor\b|\bdonde\b|\bcon\b|\btop\b|\borden\b|$)/', $text, $match)) {
            return [];
        }

        $segment = trim((string) ($match[1] ?? ''));
        if ($segment === '') {
            return [];
        }

        $segment = str_replace([' y ', ';'], [',', ','], $segment);
        $raw = array_map('trim', explode(',', $segment));
        $fields = [];
        foreach ($raw as $part) {
            $value = $this->normalizeHeaderKey($part);
            if ($value !== '') {
                $fields[] = $value;
            }
        }

        return array_values(array_unique($fields));
    }

    private function extractAiGroupByField(string $text): ?string
    {
        if (preg_match('/\bpor\s+(cliente|producto|proveedor|ruta|vendedor|estado|tipo|metodo|almacen|categoria|modulo|dataset)\b/', $text, $match)) {
            return $this->normalizeHeaderKey((string) ($match[1] ?? ''));
        }

        if (preg_match('/\bagrupar\s+por\s+(cliente|producto|proveedor|ruta|vendedor|estado|tipo|metodo|almacen|categoria|modulo|dataset)\b/', $text, $match)) {
            return $this->normalizeHeaderKey((string) ($match[1] ?? ''));
        }

        return null;
    }

    private function extractAiAggregateFields(string $text): array
    {
        $fields = [];
        if (preg_match('/\b(total|monto|saldo|deuda|cantidad|stock|costo|precio)\b/', $text)) {
            preg_match_all('/\b(total|monto|saldo|deuda|cantidad|stock|costo|precio)\b/', $text, $matches);
            foreach (($matches[1] ?? []) as $field) {
                $fields[] = $this->normalizeHeaderKey((string) $field);
            }
        }
        return array_values(array_unique(array_filter($fields)));
    }

    private function buildAiCriteriaSummary(
        ?string $dateFrom,
        ?string $dateTo,
        array $searchTerms,
        array $fieldFilters,
        ?array $sort,
        int $limit,
        ?string $groupByField = null,
        array $selectFields = [],
        array $aggregateFields = [],
        bool $countRequested = false
    ): array {
        $criteria = [];

        if ($dateFrom && $dateTo) {
            $criteria[] = 'Periodo: ' . $dateFrom . ' a ' . $dateTo;
        }
        foreach ($fieldFilters as $filter) {
            $field = (string) ($filter['field'] ?? '');
            $value = (string) ($filter['value'] ?? '');
            if ($field !== '' && $value !== '') {
                $criteria[] = ucfirst($field) . ': ' . $value;
            }
        }
        if ($searchTerms !== []) {
            $criteria[] = 'Texto: ' . implode(', ', $searchTerms);
        }
        if ($selectFields !== []) {
            $criteria[] = 'Columnas: ' . implode(', ', $selectFields);
        }
        if (! empty($groupByField)) {
            $criteria[] = 'Agrupado por: ' . $groupByField;
        }
        if ($aggregateFields !== []) {
            $criteria[] = 'Sumas: ' . implode(', ', $aggregateFields);
        }
        if ($countRequested) {
            $criteria[] = 'Incluye conteo';
        }
        if (is_array($sort) && ! empty($sort['field'])) {
            $criteria[] = 'Orden: ' . (string) $sort['field'] . ' ' . strtoupper((string) ($sort['direction'] ?? 'DESC'));
        }
        if ($limit > 0) {
            $criteria[] = 'Limite: ' . $limit . ' filas';
        }

        return $criteria;
    }

    private function resolverPeriodoMeta(string $periodo): array
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $periodo, $matches)) {
            return [(int) now()->format('Y'), (int) now()->format('m')];
        }

        return [(int) $matches[1], max(1, min(12, (int) $matches[2]))];
    }

    private function resolverSemaforoMeta(?float $avance): array
    {
        if (is_null($avance)) {
            return ['class' => 'meta-neutral', 'label' => 'Sin meta'];
        }
        if ($avance >= 100) {
            return ['class' => 'meta-ok', 'label' => 'Cumplida'];
        }
        if ($avance >= 70) {
            return ['class' => 'meta-warn', 'label' => 'En curso'];
        }

        return ['class' => 'meta-danger', 'label' => 'Rezago'];
    }

    private function buildComparativoMensual(Request $request, string $tipoVenta, string $estadoVenta): array
    {
        $actual = Carbon::now();
        $anterior = Carbon::now()->subMonthNoOverflow();

        $actualData = $this->comparativoPeriodo($request, $actual->copy()->startOfMonth()->toDateString(), $actual->copy()->endOfMonth()->toDateString(), $tipoVenta, $estadoVenta);
        $anteriorData = $this->comparativoPeriodo($request, $anterior->copy()->startOfMonth()->toDateString(), $anterior->copy()->endOfMonth()->toDateString(), $tipoVenta, $estadoVenta);

        return [
            'label_actual' => $actual->translatedFormat('F Y'),
            'label_anterior' => $anterior->translatedFormat('F Y'),
            'actual' => $actualData,
            'anterior' => $anteriorData,
            'variacion' => [
                'ventas_confirmadas' => $this->calcularVariacion((float) $anteriorData['ventas_confirmadas'], (float) $actualData['ventas_confirmadas']),
                'monto_confirmado' => $this->calcularVariacion((float) $anteriorData['monto_confirmado'], (float) $actualData['monto_confirmado']),
                'monto_cobrado' => $this->calcularVariacion((float) $anteriorData['monto_cobrado'], (float) $actualData['monto_cobrado']),
                'unidades_bonificadas' => $this->calcularVariacion((float) $anteriorData['unidades_bonificadas'], (float) $actualData['unidades_bonificadas']),
            ],
        ];
    }

    private function comparativoPeriodo(Request $request, string $desde, string $hasta, string $tipoVenta, string $estadoVenta): array
    {
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $rutaId = (int) $request->query('ruta_id', 0);

        $ventas = Venta::query()
            ->whereDate('ventas.fecha', '>=', $desde)
            ->whereDate('ventas.fecha', '<=', $hasta)
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when(in_array($tipoVenta, ['contado', 'credito'], true), fn ($query) => $query->where('ventas.tipo', $tipoVenta))
            ->when(in_array($estadoVenta, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('ventas.estado', $estadoVenta))
            ->when($rutaId > 0, function ($query) use ($rutaId) {
                $query->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $rutaId));
            });

        $ventasConfirmadas = (clone $ventas)->where('ventas.estado', 'confirmada');
        $bonificaciones = $this->buildBonificacionesQuery($desde, $hasta, $vendedorId, $rutaId, $tipoVenta, $estadoVenta);

        $cobranzas = Cobranza::query()
            ->join('ventas', 'ventas.id', '=', 'cobranzas.venta_id')
            ->leftJoin('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->whereDate('cobranzas.fecha', '>=', $desde)
            ->whereDate('cobranzas.fecha', '<=', $hasta)
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when(in_array($tipoVenta, ['contado', 'credito'], true), fn ($query) => $query->where('ventas.tipo', $tipoVenta))
            ->when(in_array($estadoVenta, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('ventas.estado', $estadoVenta))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId));

        $resultado = [
            'ventas_confirmadas' => (int) (clone $ventasConfirmadas)->count(),
            'monto_confirmado' => (float) (clone $ventasConfirmadas)->sum('total'),
            'monto_cobrado' => (float) (clone $cobranzas)->sum('cobranzas.monto'),
            'ventas_con_bonificacion' => (int) (clone $bonificaciones)->distinct('detalle_ventas.venta_id')->count('detalle_ventas.venta_id'),
            'unidades_bonificadas' => (float) (clone $bonificaciones)->sum('detalle_ventas.cantidad'),
        ];

        return $resultado;
    }

    private function buildBonificacionesQuery(
        string $fechaDesde,
        string $fechaHasta,
        int $vendedorId,
        int $rutaId,
        string $tipoVenta,
        string $estadoVenta
    )
    {
        return DetalleVenta::query()
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->leftJoin('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->where('detalle_ventas.es_bonificacion', true)
            ->where('ventas.estado', 'confirmada')
            ->when($fechaDesde !== '', fn ($query) => $query->whereDate('ventas.fecha', '>=', $fechaDesde))
            ->when($fechaHasta !== '', fn ($query) => $query->whereDate('ventas.fecha', '<=', $fechaHasta))
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when(in_array($tipoVenta, ['contado', 'credito'], true), fn ($query) => $query->where('ventas.tipo', $tipoVenta))
            ->when(in_array($estadoVenta, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('ventas.estado', $estadoVenta))
            ->when($rutaId > 0, fn ($query) => $query->where('clientes.ruta_venta_id', $rutaId));
    }

    private function calcularVariacion(float $anterior, float $actual): ?float
    {
        if ($anterior == 0.0) {
            return $actual == 0.0 ? 0.0 : null;
        }

        return round((($actual - $anterior) / $anterior) * 100, 2);
    }

    private function formatComparativoValor(?float $valor): string
    {
        if (is_null($valor)) {
            return 'N/A';
        }

        return number_format($valor, 2, '.', '');
    }

    private function buildComparativoVendedores(Request $request, string $tipoVenta, string $estadoVenta)
    {
        $rutaId = (int) $request->query('ruta_id', 0);
        $vendedorId = (int) $request->query('vendedor_id', 0);
        $actual = Carbon::now();
        $anterior = Carbon::now()->subMonthNoOverflow();

        $actualRows = Venta::query()
            ->selectRaw('vendedor_id, COUNT(*) as ventas_count, SUM(total) as monto_total')
            ->where('ventas.estado', 'confirmada')
            ->whereDate('ventas.fecha', '>=', $actual->copy()->startOfMonth()->toDateString())
            ->whereDate('ventas.fecha', '<=', $actual->copy()->endOfMonth()->toDateString())
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when(in_array($tipoVenta, ['contado', 'credito'], true), fn ($query) => $query->where('ventas.tipo', $tipoVenta))
            ->when(in_array($estadoVenta, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('ventas.estado', $estadoVenta))
            ->when($rutaId > 0, function ($query) use ($rutaId) {
                $query->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $rutaId));
            })
            ->groupBy('ventas.vendedor_id')
            ->get()
            ->keyBy('vendedor_id');

        $anteriorRows = Venta::query()
            ->selectRaw('vendedor_id, COUNT(*) as ventas_count, SUM(total) as monto_total')
            ->where('ventas.estado', 'confirmada')
            ->whereDate('ventas.fecha', '>=', $anterior->copy()->startOfMonth()->toDateString())
            ->whereDate('ventas.fecha', '<=', $anterior->copy()->endOfMonth()->toDateString())
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->when(in_array($tipoVenta, ['contado', 'credito'], true), fn ($query) => $query->where('ventas.tipo', $tipoVenta))
            ->when(in_array($estadoVenta, ['borrador', 'confirmada', 'anulada'], true), fn ($query) => $query->where('ventas.estado', $estadoVenta))
            ->when($rutaId > 0, function ($query) use ($rutaId) {
                $query->whereHas('cliente', fn ($clienteQuery) => $clienteQuery->where('ruta_venta_id', $rutaId));
            })
            ->groupBy('ventas.vendedor_id')
            ->get()
            ->keyBy('vendedor_id');

        $vendedorIds = $actualRows->keys()->merge($anteriorRows->keys())->filter()->unique()->values();
        $vendedores = User::query()
            ->whereIn('id', $vendedorIds)
            ->get(['id', 'name', 'first_name', 'last_name'])
            ->keyBy('id');

        return $vendedorIds->map(function ($id) use ($actualRows, $anteriorRows, $vendedores) {
            $actualRow = $actualRows->get($id);
            $anteriorRow = $anteriorRows->get($id);
            $actualMonto = (float) ($actualRow->monto_total ?? 0);
            $anteriorMonto = (float) ($anteriorRow->monto_total ?? 0);

            return [
                'vendedor' => $vendedores->get($id),
                'actual_ventas' => (int) ($actualRow->ventas_count ?? 0),
                'anterior_ventas' => (int) ($anteriorRow->ventas_count ?? 0),
                'actual_monto' => $actualMonto,
                'anterior_monto' => $anteriorMonto,
                'variacion_monto' => $this->calcularVariacion($anteriorMonto, $actualMonto),
            ];
        })->sortByDesc('actual_monto')->values();
    }

    private function ventasDashboardExportRows(array $data): array
    {
        $variacion = [
            'ventas_confirmadas' => $this->calcularVariacion((float) ($data['comparativo']['anterior']['ventas_confirmadas'] ?? 0), (float) ($data['comparativo']['actual']['ventas_confirmadas'] ?? 0)),
            'monto_confirmado' => $this->calcularVariacion((float) ($data['comparativo']['anterior']['monto_confirmado'] ?? 0), (float) ($data['comparativo']['actual']['monto_confirmado'] ?? 0)),
            'monto_cobrado' => $this->calcularVariacion((float) ($data['comparativo']['anterior']['monto_cobrado'] ?? 0), (float) ($data['comparativo']['actual']['monto_cobrado'] ?? 0)),
            'unidades_bonificadas' => $this->calcularVariacion((float) ($data['comparativo']['anterior']['unidades_bonificadas'] ?? 0), (float) ($data['comparativo']['actual']['unidades_bonificadas'] ?? 0)),
        ];

        $rows = [
            ['TABLERO COMERCIAL DE VENTAS'],
            ['Rango', ($data['fechaDesde'] ?: '-') . ' a ' . ($data['fechaHasta'] ?: '-')],
            ['Tipo', $data['tipoVenta'] ?: 'Todos'],
            ['Estado', $data['estadoVenta'] ?: 'Todos'],
            ['Periodo metas', $data['periodoMeta'] ?: '-'],
            [''],
            ['KPIS'],
            ['METRICA', 'VALOR'],
            ['Monto confirmado', number_format((float) ($data['kpis']['monto_confirmado'] ?? 0), 2, '.', '')],
            ['Costo productos vendidos', number_format((float) ($data['kpis']['monto_costo_vendido'] ?? 0), 2, '.', '')],
            ['Utilidad bruta', number_format((float) ($data['kpis']['utilidad_bruta'] ?? $data['kpis']['ganancia_estimada'] ?? 0), 2, '.', '')],
            ['Margen ganancia %', number_format((float) ($data['kpis']['margen_ganancia'] ?? 0), 2, '.', '')],
            ['Ventas confirmadas', (string) (int) ($data['kpis']['ventas_confirmadas'] ?? 0)],
            ['Monto cobrado', number_format((float) ($data['kpis']['monto_cobrado'] ?? 0), 2, '.', '')],
            ['Saldo pendiente', number_format((float) ($data['kpis']['saldo_pendiente'] ?? 0), 2, '.', '')],
            ['Ticket promedio', number_format((float) ($data['kpis']['ticket_promedio'] ?? 0), 2, '.', '')],
            ['Efectividad cobro %', number_format((float) ($data['kpis']['efectividad_cobro'] ?? 0), 2, '.', '')],
            ['Ventas con bonificacion', (string) (int) ($data['kpis']['ventas_con_bonificacion'] ?? 0)],
            ['Unidades bonificadas', number_format((float) ($data['kpis']['unidades_bonificadas'] ?? 0), 4, '.', '')],
            [''],
            ['COMPARATIVO MENSUAL'],
            ['METRICA', $data['comparativo']['label_actual'] ?? 'Actual', $data['comparativo']['label_anterior'] ?? 'Anterior', 'VARIACION %'],
            ['Ventas confirmadas', (string) (int) ($data['comparativo']['actual']['ventas_confirmadas'] ?? 0), (string) (int) ($data['comparativo']['anterior']['ventas_confirmadas'] ?? 0), $this->formatComparativoValor($variacion['ventas_confirmadas'])],
            ['Monto confirmado', number_format((float) ($data['comparativo']['actual']['monto_confirmado'] ?? 0), 2, '.', ''), number_format((float) ($data['comparativo']['anterior']['monto_confirmado'] ?? 0), 2, '.', ''), $this->formatComparativoValor($variacion['monto_confirmado'])],
            ['Monto cobrado', number_format((float) ($data['comparativo']['actual']['monto_cobrado'] ?? 0), 2, '.', ''), number_format((float) ($data['comparativo']['anterior']['monto_cobrado'] ?? 0), 2, '.', ''), $this->formatComparativoValor($variacion['monto_cobrado'])],
            ['Unidades bonificadas', number_format((float) ($data['comparativo']['actual']['unidades_bonificadas'] ?? 0), 4, '.', ''), number_format((float) ($data['comparativo']['anterior']['unidades_bonificadas'] ?? 0), 4, '.', ''), $this->formatComparativoValor($variacion['unidades_bonificadas'])],
            [''],
            ['ALERTAS'],
            ['TIPO', 'CANTIDAD'],
            ['Borradores antiguos', (string) (int) ($data['alertas']['borradores_antiguos'] ?? 0)],
            ['Creditos sin abono', (string) (int) ($data['alertas']['creditos_sin_abono'] ?? 0)],
            ['Clientes sobre limite', (string) (int) ($data['alertas']['clientes_sobre_limite'] ?? 0)],
            ['Visitas atrasadas', (string) (int) ($data['alertas']['visitas_atrasadas'] ?? 0)],
            [''],
            ['RENDIMIENTO VENDEDORES'],
            ['VENDEDOR', 'VENTAS', 'MONTO', 'SALDO'],
        ];

        foreach ($data['rendimientoVendedores'] as $fila) {
            $rows[] = [
                (string) ($fila->vendedor?->display_name ?? 'Sin vendedor'),
                (string) (int) $fila->ventas_count,
                number_format((float) $fila->monto_total, 2, '.', ''),
                number_format((float) $fila->saldo_total, 2, '.', ''),
            ];
        }

        $rows[] = [''];
        $rows[] = ['CUMPLIMIENTO METAS'];
        $rows[] = ['ALCANCE', 'REAL VENTAS', 'AVANCE VENTAS %', 'REAL COBRANZAS', 'AVANCE COBRANZAS %', 'REAL VISITAS', 'AVANCE VISITAS %'];

        foreach ($data['cumplimientoMetas'] as $fila) {
            $meta = $fila['meta'];
            $rows[] = [
                $meta->scope_type === 'vendedor'
                    ? 'Vendedor: ' . ($meta->vendedor?->display_name ?? 'Sin asignar')
                    : 'Ruta: ' . ($meta->ruta?->nombre ?? 'Sin asignar'),
                number_format((float) $fila['monto_ventas_real'], 2, '.', ''),
                is_null($fila['avance_ventas']) ? '' : number_format((float) $fila['avance_ventas'], 1, '.', ''),
                number_format((float) $fila['monto_cobranzas_real'], 2, '.', ''),
                is_null($fila['avance_cobranzas']) ? '' : number_format((float) $fila['avance_cobranzas'], 1, '.', ''),
                (string) (int) $fila['clientes_visitados_real'],
                is_null($fila['avance_visitas']) ? '' : number_format((float) $fila['avance_visitas'], 1, '.', ''),
            ];
        }

        return $rows;
    }

    private function ventasDashboardDetalleVentasRows(array $data): array
    {
        $rows = [[
            'NUMERO', 'FECHA', 'CLIENTE', 'RUTA', 'VENDEDOR', 'TIPO', 'TOTAL', 'BONIFICADO', 'SALDO', 'ESTADO',
        ]];

        foreach ($data['ventasRecientes'] as $venta) {
            $rows[] = [
                (string) $venta->numero,
                (string) optional($venta->fecha)->format('Y-m-d'),
                (string) ($venta->cliente?->nombre ?? ''),
                (string) ($venta->cliente?->rutaVenta?->nombre ?? ''),
                (string) ($venta->vendedor?->display_name ?? ''),
                (string) strtoupper((string) $venta->tipo),
                number_format((float) $venta->total, 2, '.', ''),
                number_format((float) $venta->detalles->where('es_bonificacion', true)->sum('cantidad'), 4, '.', ''),
                number_format((float) $venta->saldo, 2, '.', ''),
                (string) strtoupper((string) $venta->estado),
            ];
        }

        return $rows;
    }

    private function ventasDashboardRutasRows(array $data): array
    {
        $rows = [[
            'RUTA', 'VENTAS', 'MONTO', 'SALDO',
        ]];

        foreach ($data['rendimientoRutas'] as $fila) {
            $rows[] = [
                (string) ($fila->ruta_nombre ?: 'Sin ruta'),
                (string) (int) $fila->ventas_count,
                number_format((float) $fila->monto_total, 2, '.', ''),
                number_format((float) $fila->saldo_total, 2, '.', ''),
            ];
        }

        return $rows;
    }

    private function ventasDashboardPresentacionesRows(array $data): array
    {
        $rows = [[
            'PRESENTACION', 'LINEAS', 'CANTIDAD_PRESENTACION', 'CANTIDAD_UNIDADES', 'BONIF_PRESENTACION', 'BONIF_UNIDADES', 'MONTO',
        ]];

        foreach ($data['ventasPorPresentacion'] as $fila) {
            $rows[] = [
                (string) ($fila->presentacion ?: 'UND'),
                (string) (int) $fila->lineas,
                number_format((float) $fila->cantidad_presentacion_total, 4, '.', ''),
                number_format((float) $fila->cantidad_unidades_total, 4, '.', ''),
                number_format((float) $fila->bonificacion_presentacion_total, 4, '.', ''),
                number_format((float) $fila->bonificacion_unidades_total, 4, '.', ''),
                number_format((float) $fila->monto_total, 2, '.', ''),
            ];
        }

        return $rows;
    }

    private function ventasDashboardUtilidadProductosRows(array $data): array
    {
        $rows = [[
            'CODIGO', 'PRODUCTO', 'CANTIDAD_UNIDADES', 'MONTO_VENDIDO', 'COSTO_UNITARIO_PROMEDIO', 'COSTO_TOTAL', 'UTILIDAD_BRUTA',
        ]];

        foreach ($data['utilidadPorProducto'] as $fila) {
            $rows[] = [
                (string) ($fila->codigo ?? ''),
                (string) ($fila->nombre ?? ''),
                number_format((float) $fila->cantidad_unidades, 4, '.', ''),
                number_format((float) $fila->monto_vendido, 2, '.', ''),
                number_format((float) $fila->costo_unitario_promedio, 4, '.', ''),
                number_format((float) $fila->costo_total, 2, '.', ''),
                number_format((float) $fila->utilidad_total, 2, '.', ''),
            ];
        }

        return $rows;
    }

    private function gerencialDashboardExportRows(array $data): array
    {
        $rows = [
            ['TABLERO GERENCIAL'],
            ['Rango', ($data['fechaDesde'] ?? '-') . ' a ' . ($data['fechaHasta'] ?? '-')],
            ['Comparativo anterior', ($data['periodoAnteriorDesde'] ?? '-') . ' a ' . ($data['periodoAnteriorHasta'] ?? '-')],
            [''],
            ['KPIS'],
            ['METRICA', 'VALOR'],
            ['Ventas netas', number_format((float) ($data['kpis']['ventas'] ?? 0), 2, '.', '')],
            ['Costo', number_format((float) ($data['kpis']['costo'] ?? 0), 2, '.', '')],
            ['Margen bruto', number_format((float) ($data['kpis']['margen_bruto'] ?? 0), 2, '.', '')],
            ['Margen bruto %', number_format((float) ($data['kpis']['margen_bruto_pct'] ?? 0), 2, '.', '')],
            ['Utilidad operativa estimada', number_format((float) ($data['kpis']['utilidad_operativa'] ?? 0), 2, '.', '')],
            ['Ticket promedio', number_format((float) ($data['kpis']['ticket_promedio'] ?? 0), 2, '.', '')],
            ['Cobranzas', number_format((float) ($data['kpis']['cobranzas'] ?? 0), 2, '.', '')],
            ['Pagos proveedores', number_format((float) ($data['kpis']['pagos_proveedores'] ?? 0), 2, '.', '')],
            ['Flujo caja neto', number_format((float) ($data['kpis']['flujo_caja_neto'] ?? 0), 2, '.', '')],
            ['Flujo comercial neto', number_format((float) ($data['kpis']['flujo_comercial_neto'] ?? 0), 2, '.', '')],
            ['Valor inventario', number_format((float) ($data['kpis']['valor_inventario'] ?? 0), 2, '.', '')],
            ['Stock critico', (string) (int) ($data['kpis']['stock_critico'] ?? 0)],
            ['Rotacion inventario', number_format((float) ($data['kpis']['rotacion_inventario'] ?? 0), 3, '.', '')],
            ['Dias inventario', is_null($data['kpis']['dias_inventario'] ?? null) ? '' : number_format((float) $data['kpis']['dias_inventario'], 1, '.', '')],
            [''],
            ['CARTERA'],
            ['RANGO', 'MONTO'],
            ['0-30', number_format((float) ($data['cartera']['b_0_30'] ?? 0), 2, '.', '')],
            ['31-60', number_format((float) ($data['cartera']['b_31_60'] ?? 0), 2, '.', '')],
            ['61-90', number_format((float) ($data['cartera']['b_61_90'] ?? 0), 2, '.', '')],
            ['90+', number_format((float) ($data['cartera']['b_90_plus'] ?? 0), 2, '.', '')],
            ['Total', number_format((float) ($data['cartera']['total'] ?? 0), 2, '.', '')],
            [''],
            ['PROYECCION 30 DIAS'],
            ['INDICADOR', 'VALOR'],
            ['Ventas', number_format((float) ($data['proyeccion30']['ventas'] ?? 0), 2, '.', '')],
            ['Cobranzas', number_format((float) ($data['proyeccion30']['cobranzas'] ?? 0), 2, '.', '')],
            ['Flujo caja neto', number_format((float) ($data['proyeccion30']['flujo_caja'] ?? 0), 2, '.', '')],
            ['Utilidad operativa est.', number_format((float) ($data['proyeccion30']['utilidad_operativa'] ?? 0), 2, '.', '')],
            [''],
            ['ALERTAS'],
            ['NIVEL', 'MENSAJE'],
        ];

        foreach (($data['alertas'] ?? []) as $alerta) {
            $rows[] = [
                (string) strtoupper((string) ($alerta['nivel'] ?? '')),
                (string) ($alerta['mensaje'] ?? ''),
            ];
        }

        return $rows;
    }

    private function gerencialDashboardTopDeudoresRows(array $data): array
    {
        $rows = [['CLIENTE', 'FACTURAS', 'DEUDA']];
        foreach (($data['topDeudores'] ?? []) as $item) {
            $rows[] = [
                (string) ($item->nombre ?: ($item->company_name ?: 'Sin nombre')),
                (string) (int) ($item->facturas ?? 0),
                number_format((float) ($item->deuda_total ?? 0), 2, '.', ''),
            ];
        }

        return $rows;
    }

    private function gerencialDashboardCategoriasRows(array $data): array
    {
        $rows = [['CATEGORIA', 'UNIDADES', 'MONTO']];
        foreach (($data['ventasPorCategoria'] ?? []) as $item) {
            $rows[] = [
                (string) ($item->categoria ?? 'SIN CATEGORIA'),
                number_format((float) ($item->unidades ?? 0), 4, '.', ''),
                number_format((float) ($item->monto ?? 0), 2, '.', ''),
            ];
        }

        return $rows;
    }

    private function filterRowsByDate(array $rows, string $tipo, ?string $from, ?string $to): array
    {
        if (! $from || ! $to) {
            return $rows;
        }
        $dateCol = match ($tipo) {
            'kardex' => 0,
            'compras', 'transferencias', 'ventas', 'cobranzas', 'pagos_proveedores', 'pedidos', 'contabilidad', 'arqueos' => 1,
            'caja' => 0,
            'global' => 2,
            default => null,
        };
        if ($dateCol === null) {
            return $rows;
        }

        return array_values(array_filter($rows, function (array $row) use ($dateCol, $from, $to) {
            $raw = (string) ($row[$dateCol] ?? '');
            if ($raw === '') {
                return false;
            }
            try {
                $d = $this->toDateStringSafe($raw);
                if ($d === null) {
                    return false;
                }
                return $d >= $from && $d <= $to;
            } catch (\Throwable) {
                return false;
            }
        }));
    }

    private function datasetProductos(): array
    {
        $rows = Producto::query()
            ->leftJoin('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->leftJoin('marcas', 'marcas.id', '=', 'productos.marca_id')
            ->leftJoin('unidades_medida', 'unidades_medida.id', '=', 'productos.unidad_medida_id')
            ->orderBy('productos.nombre')
            ->get([
                DB::raw('productos.codigo as codigo'),
                'productos.nombre',
                'categorias.nombre as categoria',
                'marcas.nombre as marca',
                'unidades_medida.abreviatura as unidad',
                'productos.precio_compra',
                'productos.precio_venta_minorista',
                'productos.estado',
            ])
            ->map(fn ($r) => [
                (string) ($r->codigo ?? '-'),
                (string) $r->nombre,
                (string) ($r->categoria ?? '-'),
                (string) ($r->marca ?? '-'),
                (string) ($r->unidad ?? '-'),
                number_format((float) $r->precio_compra, 2, '.', ''),
                number_format((float) $r->precio_venta_minorista, 2, '.', ''),
                (string) $r->estado,
            ])->all();

        return ['Productos', ['CODIGO', 'NOMBRE', 'CATEGORIA', 'MARCA', 'UNIDAD', 'PRECIO_COMPRA', 'PRECIO_VENTA', 'ESTADO'], $rows];
    }

    private function datasetKardex(): array
    {
        $rows = Kardex::query()
            ->leftJoin('productos', 'productos.id', '=', 'kardex.producto_id')
            ->leftJoin('almacenes', 'almacenes.id', '=', 'kardex.almacen_id')
            ->orderByDesc('kardex.fecha')
            ->limit(5000)
            ->get([
                'kardex.fecha',
                'almacenes.nombre as almacen',
                DB::raw('productos.codigo as codigo'),
                'productos.nombre as producto',
                'kardex.tipo',
                'kardex.documento_tipo',
                'kardex.documento_id',
                'kardex.cantidad',
                'kardex.stock_nuevo',
                'kardex.observacion',
            ])
            ->map(fn ($r) => [
                (string) $this->formatDateSafe($r->fecha, 'Y-m-d H:i'),
                (string) ($r->almacen ?? '-'),
                (string) ($r->codigo ?? '-'),
                (string) ($r->producto ?? '-'),
                (string) $r->tipo,
                (string) ($r->documento_tipo ?? ''),
                (string) ($r->documento_id ?? ''),
                number_format((float) $r->cantidad, 4, '.', ''),
                number_format((float) $r->stock_nuevo, 4, '.', ''),
                (string) ($r->observacion ?? ''),
            ])->all();

        return ['Kardex', ['FECHA', 'ALMACEN', 'CODIGO', 'PRODUCTO', 'TIPO', 'DOCUMENTO_TIPO', 'DOCUMENTO_ID', 'CANTIDAD', 'STOCK_NUEVO', 'OBSERVACION'], $rows];
    }

    private function datasetCompras(): array
    {
        $rows = Compra::query()
            ->leftJoin('proveedores', 'proveedores.id', '=', 'compras.proveedor_id')
            ->leftJoin('almacenes', 'almacenes.id', '=', 'compras.almacen_id')
            ->orderByDesc('compras.fecha')
            ->orderByDesc('compras.id')
            ->limit(5000)
            ->get([
                'compras.numero',
                'compras.fecha',
                'compras.estado',
                'proveedores.nombre as proveedor',
                'almacenes.nombre as almacen',
                'compras.subtotal',
                'compras.total',
            ])
            ->map(fn ($r) => [
                (string) $r->numero,
                (string) $this->formatDateSafe($r->fecha, 'Y-m-d'),
                (string) $r->estado,
                (string) ($r->proveedor ?? '-'),
                (string) ($r->almacen ?? '-'),
                number_format((float) $r->subtotal, 2, '.', ''),
                number_format((float) $r->total, 2, '.', ''),
            ])->all();

        return ['Compras', ['NUMERO', 'FECHA', 'ESTADO', 'PROVEEDOR', 'ALMACEN', 'SUBTOTAL', 'TOTAL'], $rows];
    }

    private function datasetTransferencias(): array
    {
        $rows = Transferencia::query()
            ->leftJoin('almacenes as ao', 'ao.id', '=', 'transferencias.almacen_origen_id')
            ->leftJoin('almacenes as ad', 'ad.id', '=', 'transferencias.almacen_destino_id')
            ->orderByDesc('transferencias.fecha')
            ->orderByDesc('transferencias.id')
            ->limit(5000)
            ->get([
                'transferencias.numero',
                'transferencias.fecha',
                'transferencias.estado',
                'ao.nombre as origen',
                'ad.nombre as destino',
                'transferencias.observacion',
            ])
            ->map(fn ($r) => [
                (string) $r->numero,
                (string) $this->formatDateSafe($r->fecha, 'Y-m-d'),
                (string) $r->estado,
                (string) ($r->origen ?? '-'),
                (string) ($r->destino ?? '-'),
                (string) ($r->observacion ?? ''),
            ])->all();

        return ['Transferencias', ['NUMERO', 'FECHA', 'ESTADO', 'ORIGEN', 'DESTINO', 'DESCRIPCION'], $rows];
    }

    private function datasetVentas(): array
    {
        $rows = Venta::query()
            ->leftJoin('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->leftJoin('users', 'users.id', '=', 'ventas.vendedor_id')
            ->orderByDesc('ventas.fecha')
            ->orderByDesc('ventas.id')
            ->limit(5000)
            ->get([
                'ventas.numero',
                'ventas.fecha',
                'ventas.tipo',
                'ventas.estado',
                'clientes.nombre as cliente',
                DB::raw("COALESCE(CONCAT(users.first_name, ' ', users.last_name), users.name, 'Sin vendedor') as vendedor"),
                'ventas.total',
                'ventas.saldo',
            ])
            ->map(fn ($r) => [
                (string) $r->numero,
                (string) $this->formatDateSafe($r->fecha, 'Y-m-d'),
                (string) strtoupper((string) $r->tipo),
                (string) strtoupper((string) $r->estado),
                (string) ($r->cliente ?? '-'),
                trim((string) ($r->vendedor ?? 'Sin vendedor')),
                number_format((float) $r->total, 2, '.', ''),
                number_format((float) $r->saldo, 2, '.', ''),
            ])->all();

        return ['Ventas', ['NUMERO', 'FECHA', 'TIPO', 'ESTADO', 'CLIENTE', 'VENDEDOR', 'TOTAL', 'SALDO'], $rows];
    }

    private function datasetCobranzas(): array
    {
        $rows = Cobranza::query()
            ->join('ventas', 'ventas.id', '=', 'cobranzas.venta_id')
            ->leftJoin('clientes', 'clientes.id', '=', 'ventas.cliente_id')
            ->orderByDesc('cobranzas.fecha')
            ->orderByDesc('cobranzas.id')
            ->limit(5000)
            ->get([
                'cobranzas.id',
                'cobranzas.fecha',
                'ventas.numero as venta',
                'clientes.nombre as cliente',
                'cobranzas.metodo',
                'cobranzas.monto',
                'cobranzas.observacion',
            ])
            ->map(fn ($r) => [
                (string) $r->id,
                (string) $this->formatDateSafe($r->fecha, 'Y-m-d'),
                (string) ($r->venta ?? '-'),
                (string) ($r->cliente ?? '-'),
                (string) ($r->metodo ?: 'SIN_METODO'),
                number_format((float) $r->monto, 2, '.', ''),
                (string) ($r->observacion ?? ''),
            ])->all();

        return ['Cobranzas', ['ID', 'FECHA', 'VENTA', 'CLIENTE', 'METODO', 'MONTO', 'OBSERVACION'], $rows];
    }

    private function datasetClientes(): array
    {
        $deudaSub = Venta::query()
            ->selectRaw('cliente_id, SUM(saldo) as deuda_total')
            ->where('estado', 'confirmada')
            ->where('saldo', '>', 0)
            ->groupBy('cliente_id');

        $rows = Cliente::query()
            ->leftJoinSub($deudaSub, 'dv', fn ($join) => $join->on('dv.cliente_id', '=', 'clientes.id'))
            ->leftJoin('rutas_ventas', 'rutas_ventas.id', '=', 'clientes.ruta_venta_id')
            ->orderBy('clientes.nombre')
            ->limit(5000)
            ->get([
                'clientes.id',
                'clientes.nombre',
                'clientes.nit_ci',
                'clientes.telefono',
                'clientes.estado',
                'clientes.limite_credito',
                DB::raw('COALESCE(dv.deuda_total, 0) as deuda_total'),
                'rutas_ventas.nombre as ruta',
            ])
            ->map(fn ($r) => [
                (string) $r->id,
                (string) ($r->nombre ?? '-'),
                (string) ($r->nit_ci ?? ''),
                (string) ($r->telefono ?? ''),
                (string) strtoupper((string) $r->estado),
                (string) ($r->ruta ?? '-'),
                number_format((float) $r->limite_credito, 2, '.', ''),
                number_format((float) $r->deuda_total, 2, '.', ''),
            ])->all();

        return ['Clientes', ['ID', 'NOMBRE', 'NIT_CI', 'TELEFONO', 'ESTADO', 'RUTA', 'LIMITE_CREDITO', 'DEUDA_TOTAL'], $rows];
    }

    private function datasetProveedores(): array
    {
        $comprasSub = Compra::query()
            ->selectRaw('proveedor_id, SUM(total) as comprado_total')
            ->where('estado', 'confirmada')
            ->groupBy('proveedor_id');
        $pagosSub = PagoProveedor::query()
            ->selectRaw('proveedor_id, SUM(monto) as pagado_total')
            ->groupBy('proveedor_id');

        $rows = Proveedor::query()
            ->leftJoinSub($comprasSub, 'cp', fn ($join) => $join->on('cp.proveedor_id', '=', 'proveedores.id'))
            ->leftJoinSub($pagosSub, 'pp', fn ($join) => $join->on('pp.proveedor_id', '=', 'proveedores.id'))
            ->orderBy('proveedores.nombre')
            ->limit(5000)
            ->get([
                'proveedores.id',
                'proveedores.nombre',
                'proveedores.nit',
                'proveedores.telefono',
                'proveedores.estado',
                DB::raw('COALESCE(cp.comprado_total, 0) as comprado_total'),
                DB::raw('COALESCE(pp.pagado_total, 0) as pagado_total'),
            ])
            ->map(fn ($r) => [
                (string) $r->id,
                (string) ($r->nombre ?? '-'),
                (string) ($r->nit ?? ''),
                (string) ($r->telefono ?? ''),
                (string) strtoupper((string) $r->estado),
                number_format((float) $r->comprado_total, 2, '.', ''),
                number_format((float) $r->pagado_total, 2, '.', ''),
                number_format(max(0, (float) $r->comprado_total - (float) $r->pagado_total), 2, '.', ''),
            ])->all();

        return ['Proveedores', ['ID', 'NOMBRE', 'NIT', 'TELEFONO', 'ESTADO', 'COMPRADO_TOTAL', 'PAGADO_TOTAL', 'PENDIENTE'], $rows];
    }

    private function datasetCajaMovimientos(): array
    {
        $rows = DB::table('movimientos_caja')
            ->join('cajas', 'cajas.id', '=', 'movimientos_caja.caja_id')
            ->leftJoin('users', 'users.id', '=', 'movimientos_caja.created_by')
            ->orderByDesc('movimientos_caja.created_at')
            ->orderByDesc('movimientos_caja.id')
            ->limit(5000)
            ->get([
                'movimientos_caja.created_at',
                'cajas.nombre as caja',
                'movimientos_caja.tipo',
                'movimientos_caja.monto',
                'movimientos_caja.concepto',
                DB::raw("COALESCE(CONCAT(users.first_name, ' ', users.last_name), users.name, 'Sin usuario') as usuario"),
            ])
            ->map(fn ($r) => [
                (string) $this->formatDateSafe($r->created_at, 'Y-m-d H:i'),
                (string) ($r->caja ?? '-'),
                (string) strtoupper((string) $r->tipo),
                number_format((float) $r->monto, 2, '.', ''),
                (string) ($r->concepto ?? ''),
                trim((string) ($r->usuario ?? 'Sin usuario')),
            ])->all();

        return ['Caja', ['FECHA', 'CAJA', 'TIPO', 'MONTO', 'CONCEPTO', 'USUARIO'], $rows];
    }

    private function datasetPagosProveedores(): array
    {
        $rows = PagoProveedor::query()
            ->leftJoin('proveedores', 'proveedores.id', '=', 'pagos_proveedores.proveedor_id')
            ->leftJoin('compras', 'compras.id', '=', 'pagos_proveedores.compra_id')
            ->orderByDesc('pagos_proveedores.fecha')
            ->orderByDesc('pagos_proveedores.id')
            ->limit(5000)
            ->get([
                'pagos_proveedores.id',
                'pagos_proveedores.fecha',
                'proveedores.nombre as proveedor',
                'compras.numero as compra',
                'pagos_proveedores.metodo',
                'pagos_proveedores.monto',
                'pagos_proveedores.observacion',
            ])
            ->map(fn ($r) => [
                (string) $r->id,
                (string) $this->formatDateSafe($r->fecha, 'Y-m-d'),
                (string) ($r->proveedor ?? '-'),
                (string) ($r->compra ?? '-'),
                (string) ($r->metodo ?: 'SIN_METODO'),
                number_format((float) $r->monto, 2, '.', ''),
                (string) ($r->observacion ?? ''),
            ])->all();

        return ['Pagos Proveedores', ['ID', 'FECHA', 'PROVEEDOR', 'COMPRA', 'METODO', 'MONTO', 'OBSERVACION'], $rows];
    }

    private function datasetArqueos(): array
    {
        $rows = Arqueo::query()
            ->leftJoin('cajas', 'cajas.id', '=', 'arqueos.caja_id')
            ->leftJoin('users', 'users.id', '=', 'arqueos.created_by')
            ->orderByDesc('arqueos.fecha')
            ->orderByDesc('arqueos.id')
            ->limit(5000)
            ->get([
                'arqueos.id',
                'arqueos.fecha',
                'cajas.nombre as caja',
                'arqueos.saldo_sistema',
                'arqueos.saldo_fisico',
                'arqueos.diferencia',
                DB::raw("COALESCE(CONCAT(users.first_name, ' ', users.last_name), users.name, 'Sin usuario') as usuario"),
            ])
            ->map(fn ($r) => [
                (string) $r->id,
                (string) $this->formatDateSafe($r->fecha, 'Y-m-d'),
                (string) ($r->caja ?? '-'),
                number_format((float) ($r->saldo_sistema ?? 0), 2, '.', ''),
                number_format((float) ($r->saldo_fisico ?? 0), 2, '.', ''),
                number_format((float) ($r->diferencia ?? 0), 2, '.', ''),
                trim((string) ($r->usuario ?? 'Sin usuario')),
            ])->all();

        return ['Arqueos Caja', ['ID', 'FECHA', 'CAJA', 'SALDO_SISTEMA', 'SALDO_FISICO', 'DIFERENCIA', 'USUARIO'], $rows];
    }

    private function datasetPedidos(): array
    {
        $rows = Pedido::query()
            ->leftJoin('clientes', 'clientes.id', '=', 'pedidos.cliente_id')
            ->leftJoin('users', 'users.id', '=', 'pedidos.distribuidor_id')
            ->orderByDesc('pedidos.fecha')
            ->orderByDesc('pedidos.id')
            ->limit(5000)
            ->get([
                'pedidos.id',
                'pedidos.fecha',
                'pedidos.estado',
                'clientes.nombre as cliente',
                DB::raw("COALESCE(CONCAT(users.first_name, ' ', users.last_name), users.name, 'Sin distribuidor') as distribuidor"),
                'pedidos.total',
            ])
            ->map(fn ($r) => [
                (string) $r->id,
                (string) $this->formatDateSafe($r->fecha, 'Y-m-d'),
                (string) strtoupper((string) ($r->estado ?? '')),
                (string) ($r->cliente ?? '-'),
                trim((string) ($r->distribuidor ?? 'Sin distribuidor')),
                number_format((float) ($r->total ?? 0), 2, '.', ''),
            ])->all();

        return ['Pedidos', ['ID', 'FECHA', 'ESTADO', 'CLIENTE', 'DISTRIBUIDOR', 'TOTAL'], $rows];
    }

    private function datasetContabilidadAsientos(): array
    {
        $rows = Asiento::query()
            ->leftJoin('users', 'users.id', '=', 'asientos.created_by')
            ->orderByDesc('asientos.fecha')
            ->orderByDesc('asientos.id')
            ->limit(5000)
            ->get([
                'asientos.id',
                'asientos.fecha',
                'asientos.numero',
                'asientos.estado',
                'asientos.referencia_tipo',
                'asientos.referencia_id',
                'asientos.observacion',
                DB::raw("COALESCE(CONCAT(users.first_name, ' ', users.last_name), users.name, 'Sin usuario') as usuario"),
            ])
            ->map(fn ($r) => [
                (string) $r->id,
                (string) $this->formatDateSafe($r->fecha, 'Y-m-d'),
                (string) ($r->numero ?? '-'),
                (string) strtoupper((string) ($r->estado ?? '')),
                (string) ($r->referencia_tipo ?? ''),
                (string) ($r->referencia_id ?? ''),
                (string) ($r->observacion ?? ''),
                trim((string) ($r->usuario ?? 'Sin usuario')),
            ])->all();

        return ['Contabilidad Asientos', ['ID', 'FECHA', 'NUMERO', 'ESTADO', 'REFERENCIA_TIPO', 'REFERENCIA_ID', 'OBSERVACION', 'USUARIO'], $rows];
    }

    private function datasetUsuarios(): array
    {
        $rows = User::query()
            ->orderBy('name')
            ->limit(5000)
            ->get([
                'id',
                'name',
                'first_name',
                'last_name',
                'email',
                'is_active',
                'created_at',
            ])
            ->map(fn ($r) => [
                (string) $r->id,
                trim((string) ($r->display_name ?? $r->name ?? '')),
                (string) ($r->email ?? ''),
                ((bool) ($r->is_active ?? true)) ? 'ACTIVO' : 'INACTIVO',
                (string) $this->formatDateSafe($r->created_at, 'Y-m-d H:i'),
            ])->all();

        return ['Usuarios', ['ID', 'NOMBRE', 'EMAIL', 'ESTADO', 'CREADO_EN'], $rows];
    }

    private function datasetRutasVentas(): array
    {
        $rows = RutaVenta::query()
            ->leftJoin('users', 'users.id', '=', 'rutas_ventas.vendedor_id')
            ->leftJoinSub(
                DB::table('clientes')->selectRaw('ruta_venta_id, COUNT(*) as clientes_count')->groupBy('ruta_venta_id'),
                'cx',
                fn ($join) => $join->on('cx.ruta_venta_id', '=', 'rutas_ventas.id')
            )
            ->orderBy('rutas_ventas.nombre')
            ->limit(5000)
            ->get([
                'rutas_ventas.id',
                'rutas_ventas.nombre',
                'rutas_ventas.activo',
                DB::raw("COALESCE(CONCAT(users.first_name, ' ', users.last_name), users.name, 'Sin vendedor') as vendedor"),
                DB::raw('COALESCE(cx.clientes_count,0) as clientes_count'),
            ])
            ->map(fn ($r) => [
                (string) $r->id,
                (string) ($r->nombre ?? '-'),
                trim((string) ($r->vendedor ?? 'Sin vendedor')),
                (string) ((int) ($r->clientes_count ?? 0)),
                ((bool) ($r->activo ?? false)) ? 'ACTIVA' : 'INACTIVA',
            ])->all();

        return ['Rutas Ventas', ['ID', 'RUTA', 'VENDEDOR', 'CLIENTES', 'ESTADO'], $rows];
    }

    private function datasetGlobal(): array
    {
        $sources = [
            'inventario' => $this->datasetInventario(),
            'productos' => $this->datasetProductos(),
            'kardex' => $this->datasetKardex(),
            'compras' => $this->datasetCompras(),
            'transferencias' => $this->datasetTransferencias(),
            'ventas' => $this->datasetVentas(),
            'cobranzas' => $this->datasetCobranzas(),
            'clientes' => $this->datasetClientes(),
            'proveedores' => $this->datasetProveedores(),
            'caja' => $this->datasetCajaMovimientos(),
            'arqueos' => $this->datasetArqueos(),
            'pedidos' => $this->datasetPedidos(),
            'contabilidad' => $this->datasetContabilidadAsientos(),
            'usuarios' => $this->datasetUsuarios(),
            'rutas' => $this->datasetRutasVentas(),
            'pagos_proveedores' => $this->datasetPagosProveedores(),
        ];

        $rows = [];
        foreach ($sources as $datasetKey => [$title, $_headers, $datasetRows]) {
            foreach (array_slice($datasetRows, 0, 500) as $row) {
                $fecha = $this->detectFirstDateInRow($row) ?? now()->toDateString();
                $rows[] = [
                    strtoupper((string) $datasetKey),
                    (string) $title,
                    (string) $fecha,
                    (string) implode(' | ', array_map(fn ($v) => (string) $v, $row)),
                ];
            }
        }

        return ['Global Modulos', ['MODULO', 'DATASET', 'FECHA_CORTE', 'DETALLE'], $rows];
    }

    private function detectFirstDateInRow(array $row): ?string
    {
        foreach ($row as $cell) {
            $date = $this->toDateStringSafe((string) $cell);
            if ($date !== null) {
                return $date;
            }
        }

        return null;
    }

    private function buildWorkbookFiles(array $sheets): array
    {
        $contentTypes = [
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">',
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>',
            '<Default Extension="xml" ContentType="application/xml"/>',
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>',
        ];
        $workbookSheets = [];
        $workbookRels = [
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">',
        ];
        $files = [
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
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
        ];

        $index = 1;
        foreach ($sheets as $name => $rows) {
            $safeName = htmlspecialchars(mb_substr((string) $name, 0, 31), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $sheetPath = 'xl/worksheets/sheet' . $index . '.xml';
            $files[$sheetPath] = $this->buildXlsxSheetXml($rows);
            $contentTypes[] = '<Override PartName="/' . $sheetPath . '" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets[] = '<sheet name="' . $safeName . '" sheetId="' . $index . '" r:id="rId' . $index . '"/>';
            $workbookRels[] = '<Relationship Id="rId' . $index . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $index . '.xml"/>';
            $index++;
        }

        $styleRelId = $index;
        $workbookRels[] = '<Relationship Id="rId' . $styleRelId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $workbookRels[] = '</Relationships>';
        $contentTypes[] = '</Types>';

        $files['[Content_Types].xml'] = implode('', $contentTypes);
        $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . implode('', $workbookSheets) . '</sheets>'
            . '</workbook>';
        $files['xl/_rels/workbook.xml.rels'] = implode('', $workbookRels);

        return $files;
    }

    private function formatDateSafe(mixed $value, string $format): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        try {
            return Carbon::parse((string) $value)->format($format);
        } catch (\Throwable) {
            return '';
        }
    }

    private function toDateStringSafe(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

}







