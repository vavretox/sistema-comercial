<?php

namespace App\Http\Controllers;

use App\Models\Compras\Compra;
use App\Models\Compras\PagoProveedor;
use App\Models\Inventario\Kardex;
use App\Models\Ventas\DetalleVenta;
use App\Models\Ventas\RutaVenta;
use App\Models\Ventas\Venta;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
    ) {
    }

    public function index(): View
    {
        $user = auth()->user();
        $isAdminUser = strtoupper((string) ($user?->user_type ?? '')) === 'ADMINISTRADOR'
            || ($user?->hasRole('Administrador') ?? false)
            || ($user?->hasRole('ADMINISTRADOR') ?? false);
        $vendedorId = $isAdminUser ? 0 : (int) ($user?->id ?? 0);
        $rutaVendedor = $vendedorId > 0
            ? RutaVenta::query()->where('vendedor_id', $vendedorId)->first()
            : null;
        $hoy = now()->toDateString();
        $inicioSemana = now()->startOfDay()->subDays(6);

        $ventasBase = Venta::query()
            ->where('estado', 'confirmada')
            ->when($vendedorId > 0, fn ($query) => $query->where('vendedor_id', $vendedorId));

        $ventasHoy = (float) (clone $ventasBase)
            ->whereDate('fecha', $hoy)
            ->sum('total');

        $ventasAyer = (float) (clone $ventasBase)
            ->whereDate('fecha', now()->subDay()->toDateString())
            ->sum('total');

        $costoHoy = (float) abs((float) Kardex::query()
            ->join('ventas', 'ventas.id', '=', 'kardex.documento_id')
            ->where('kardex.tipo', 'OUT')
            ->where('kardex.documento_tipo', 'venta')
            ->whereDate('kardex.fecha', $hoy)
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->sum('kardex.costo_total'));

        $bonificacionesHoy = DetalleVenta::query()
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->where('detalle_ventas.es_bonificacion', true)
            ->where('ventas.estado', 'confirmada')
            ->whereDate('ventas.fecha', $hoy)
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId));

        $unidadesBonificadasHoy = (float) (clone $bonificacionesHoy)->sum('detalle_ventas.cantidad');
        $ventasBonificadasHoy = (int) (clone $bonificacionesHoy)->distinct('detalle_ventas.venta_id')->count('detalle_ventas.venta_id');

        $utilidadHoy = max(0, round($ventasHoy - $costoHoy, 2));
        $cxc = (float) (clone $ventasBase)->sum('saldo');

        $pagosPorCompra = PagoProveedor::select('compra_id', DB::raw('SUM(monto) as total_pagado'))
            ->whereNotNull('compra_id')
            ->groupBy('compra_id');

        $cxp = $isAdminUser
            ? (float) Compra::query()
                ->leftJoinSub($pagosPorCompra, 'pp', fn ($join) => $join->on('pp.compra_id', '=', 'compras.id'))
                ->where('compras.estado', 'confirmada')
                ->selectRaw('COALESCE(SUM(GREATEST(compras.total - COALESCE(pp.total_pagado,0), 0)),0) as cxp')
                ->value('cxp')
            : 0.0;

        $ventasSemanaRaw = (clone $ventasBase)
            ->selectRaw('DATE(fecha) as fecha, SUM(total) as total')
            ->whereDate('fecha', '>=', $inicioSemana->toDateString())
            ->groupBy(DB::raw('DATE(fecha)'))
            ->pluck('total', 'fecha');

        $ventasSemana = [];
        $dias = [];
        for ($i = 6; $i >= 0; $i--) {
            $fecha = now()->subDays($i);
            $dias[] = mb_strtoupper(mb_substr($fecha->locale('es')->translatedFormat('D'), 0, 1));
            $ventasSemana[] = (float) ($ventasSemanaRaw[$fecha->toDateString()] ?? 0);
        }

        $maxVentasSemana = max(1, ...$ventasSemana);
        $ventasSemanaPorcentaje = array_map(
            fn ($v) => (int) max(8, round(($v / $maxVentasSemana) * 100)),
            $ventasSemana
        );

        $catRaw = DetalleVenta::query()
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->join('productos', 'productos.id', '=', 'detalle_ventas.producto_id')
            ->leftJoin('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->where('ventas.estado', 'confirmada')
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->selectRaw("COALESCE(categorias.nombre, 'Sin categoria') as categoria, SUM(detalle_ventas.subtotal) as total")
            ->groupBy('categoria')
            ->orderByDesc('total')
            ->limit(4)
            ->get();

        $catSuma = max(1, (float) $catRaw->sum('total'));
        $coloresCat = ['#10b981', '#3b82f6', '#f59e0b', '#ef4444'];
        $categoriasGrafico = $catRaw->values()->map(function ($row, $i) use ($catSuma, $coloresCat) {
            return [
                'nombre' => $row->categoria,
                'porcentaje' => round(((float) $row->total / $catSuma) * 100, 1),
                'color' => $coloresCat[$i] ?? '#94a3b8',
            ];
        })->all();

        $topProductos = DetalleVenta::query()
            ->join('ventas', 'ventas.id', '=', 'detalle_ventas.venta_id')
            ->join('productos', 'productos.id', '=', 'detalle_ventas.producto_id')
            ->where('ventas.estado', 'confirmada')
            ->where('detalle_ventas.es_bonificacion', false)
            ->when($vendedorId > 0, fn ($query) => $query->where('ventas.vendedor_id', $vendedorId))
            ->selectRaw('productos.nombre, SUM(detalle_ventas.cantidad) as total_cantidad')
            ->groupBy('productos.id', 'productos.nombre')
            ->orderByDesc('total_cantidad')
            ->limit(5)
            ->get();

        $stockCritico = $isAdminUser
            ? $this->stockService->productosBajoStockMinimo()
                ->take(5)
                ->map(function ($producto) {
                    $stock = (float) $producto->stockAlmacenes->sum('stock_actual');
                    return [
                        'nombre' => $producto->nombre,
                        'stock' => number_format($stock, 2) . ' unid.',
                        'nivel' => $stock <= 0 ? 'danger' : 'warn',
                    ];
                })
                ->values()
                ->all()
            : [];
        $stockCriticoTotal = $isAdminUser ? $this->stockService->productosBajoStockMinimo()->count() : 0;

        $proximosVencer = $isAdminUser
            ? $this->stockService->lotesPorVencer(30)
                ->take(5)
                ->map(function ($lote) {
                    $dias = max(0, now()->startOfDay()->diffInDays($lote->fecha_vencimiento, false));
                    return [
                        'nombre' => trim(($lote->producto?->nombre ?? 'Producto') . ' - Lote ' . ($lote->codigo ?? $lote->id)),
                        'dias' => $dias . ' dias',
                        'nivel' => $dias <= 7 ? 'danger' : ($dias <= 15 ? 'warn' : 'info'),
                    ];
                })
                ->values()
                ->all()
            : [];

        $clientesAtendidosSemana = (int) (clone $ventasBase)
            ->whereDate('fecha', '>=', $inicioSemana->toDateString())
            ->distinct('cliente_id')
            ->count('cliente_id');

        $ventasConSaldo = (int) (clone $ventasBase)
            ->where('saldo', '>', 0)
            ->count();

        $kpis = [
            [
                'label' => 'Ventas del Dia',
                'value' => number_format($ventasHoy, 2, '.', ','),
                'suffix' => 'Bs',
                'trend' => $this->textoVariacion($ventasHoy, $ventasAyer, 'vs ayer'),
                'color' => '#3b82f6',
            ],
            [
                'label' => 'Utilidad del Dia',
                'value' => number_format($utilidadHoy, 2, '.', ','),
                'suffix' => 'Bs',
                'trend' => 'Costo del dia Bs ' . number_format($costoHoy, 2, '.', ','),
                'color' => '#10b981',
            ],
            [
                'label' => 'Cuentas por Cobrar',
                'value' => number_format($cxc, 2, '.', ','),
                'suffix' => 'Bs',
                'trend' => $ventasConSaldo . ' ventas con saldo',
                'color' => '#f59e0b',
            ],
            [
                'label' => 'Bonificacion Hoy',
                'value' => number_format($unidadesBonificadasHoy, 4, '.', ','),
                'suffix' => 'unid',
                'trend' => $ventasBonificadasHoy . ' venta(s) con bonificacion',
                'color' => '#8b5cf6',
            ],
        ];

        if ($isAdminUser) {
            $kpis[] = [
                'label' => 'Cuentas por Pagar',
                'value' => number_format($cxp, 2, '.', ','),
                'suffix' => 'Bs',
                'trend' => Compra::where('estado', 'confirmada')->count() . ' compras confirmadas',
                'color' => '#ef4444',
            ];
        } else {
            $kpis[] = [
                'label' => 'Clientes Atendidos',
                'value' => (string) $clientesAtendidosSemana,
                'suffix' => 'cli',
                'trend' => ($rutaVendedor?->nombre ? 'Ruta ' . $rutaVendedor->nombre : 'Tu operacion de los ultimos 7 dias'),
                'color' => '#ef4444',
            ];
        }

        $prioridades = [];
        if ($isAdminUser) {
            $prioridades[] = [
                'titulo' => 'Stock critico',
                'detalle' => $stockCriticoTotal > 0
                    ? $stockCriticoTotal . ' producto(s) requieren reposicion.'
                    : 'No hay productos bajo minimo.',
                'ruta' => route('inventario.stock.index', ['solo_con_stock' => 1]),
                'cta' => 'Revisar inventario',
                'nivel' => $stockCriticoTotal > 0 ? 'warn' : 'ok',
            ];
            $prioridades[] = [
                'titulo' => 'Cuentas por cobrar',
                'detalle' => number_format($cxc, 2, '.', ',') . ' Bs pendientes en cartera activa.',
                'ruta' => route('ventas.cobranzas.index', ['situacion' => 'por_cobrar']),
                'cta' => 'Ir a cobranzas',
                'nivel' => $cxc > 0 ? 'info' : 'ok',
            ];
            $prioridades[] = [
                'titulo' => 'Lotes por vencer',
                'detalle' => count($proximosVencer) > 0
                    ? count($proximosVencer) . ' lote(s) dentro de 30 dias.'
                    : 'Sin alertas de vencimiento proximas.',
                'ruta' => route('inventario.stock.index', ['solo_con_stock' => 1]),
                'cta' => 'Ver vencimientos',
                'nivel' => count($proximosVencer) > 0 ? 'danger' : 'ok',
            ];
        } else {
            $prioridades[] = [
                'titulo' => 'Tus ventas pendientes',
                'detalle' => $ventasConSaldo . ' venta(s) confirmadas aun tienen saldo.',
                'ruta' => route('ventas.cobranzas.index', ['situacion' => 'por_cobrar']),
                'cta' => 'Cobrar ahora',
                'nivel' => $ventasConSaldo > 0 ? 'warn' : 'ok',
            ];
            $prioridades[] = [
                'titulo' => 'Ventas del dia',
                'detalle' => number_format($ventasHoy, 2, '.', ',') . ' Bs confirmados hoy.',
                'ruta' => route('ventas.ventas.index', ['fecha_desde' => $hoy, 'fecha_hasta' => $hoy]),
                'cta' => 'Ver ventas',
                'nivel' => $ventasHoy > 0 ? 'info' : 'ok',
            ];
            $prioridades[] = [
                'titulo' => 'Clientes atendidos',
                'detalle' => $clientesAtendidosSemana . ' cliente(s) atendidos en los ultimos 7 dias.',
                'ruta' => route('ventas.ventas.create'),
                'cta' => 'Nueva venta',
                'nivel' => 'ok',
            ];
        }

        $accesosRapidos = $isAdminUser
            ? [
                ['label' => 'Ventas', 'ruta' => route('ventas.ventas.index')],
                ['label' => 'Cobranzas', 'ruta' => route('ventas.cobranzas.index')],
                ['label' => 'Inventario', 'ruta' => route('inventario.stock.index')],
                ['label' => 'Compras', 'ruta' => route('compras.compras.index')],
            ]
            : [
                ['label' => 'Nueva venta', 'ruta' => route('ventas.ventas.create')],
                ['label' => 'Tus cobranzas', 'ruta' => route('ventas.cobranzas.index')],
                ['label' => 'Cambios y devoluciones', 'ruta' => route('ventas.devoluciones.index')],
                ['label' => 'Ruta del dia', 'ruta' => route('ventas.rutas.index')],
            ];

        return view('dashboard.index', compact(
            'kpis',
            'ventasSemana',
            'ventasSemanaPorcentaje',
            'dias',
            'categoriasGrafico',
            'stockCritico',
            'stockCriticoTotal',
            'proximosVencer',
            'topProductos',
            'isAdminUser',
            'rutaVendedor',
            'prioridades',
            'accesosRapidos'
        ));
    }

    private function textoVariacion(float $actual, float $anterior, string $sufijo): string
    {
        if ($anterior <= 0) {
            return $actual > 0 ? 'UP Nuevo movimiento ' . $sufijo : 'Sin movimiento';
        }

        $delta = (($actual - $anterior) / $anterior) * 100;
        $signo = $delta >= 0 ? 'UP' : 'DOWN';
        return sprintf('%s %s%% %s', $signo, number_format(abs($delta), 1), $sufijo);
    }
}
