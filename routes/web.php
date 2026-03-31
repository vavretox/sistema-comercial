<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ConfiguracionController;
use App\Http\Controllers\Inventario\{ProductoController, AlmacenController, KardexController, TransferenciaController};
use App\Http\Controllers\Compras\{CompraController, DevolucionCompraController, SolicitudCompraController};
use App\Http\Controllers\Ventas\{VentaController, PosController, DevolucionVentaController, RutaMovilCobranzaController, RutaMovilController, RutaMovilVentaController, RutaController, RutaPlanificacionController, CobranzaController};
use App\Http\Controllers\Comercial\{DistribucionController, ProveedorController as ComercialProveedorController, ClienteController as ComercialClienteController};
use App\Http\Controllers\Caja\{CajaController, ArqueoController};
use App\Http\Controllers\Pedidos\PedidoController;
use App\Http\Controllers\Contabilidad\{CuentaController, AsientoController};
use App\Http\Controllers\Reportes\ReporteController;
use App\Http\Controllers\Usuarios\{UsuarioController, RolController};

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'password.change.required'])->group(function () {
    Route::get('/primer-acceso/contrasena', [LoginController::class, 'showFirstLoginPasswordForm'])->name('password.first-login.form');
    Route::put('/primer-acceso/contrasena', [LoginController::class, 'updateFirstLoginPassword'])->name('password.first-login.update');
});

Route::middleware(['auth', 'password.change.required', 'menu.access'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('inventario')->name('inventario.')->group(function () {
        Route::get('productos/plantilla-importacion', [ProductoController::class, 'plantillaImportacion'])->name('productos.plantilla');
        Route::post('productos/importar', [ProductoController::class, 'importar'])->name('productos.importar');
        Route::get('productos/exportar/xlsx', [ProductoController::class, 'exportarXlsx'])->name('productos.exportar.xlsx');
        Route::post('productos/exportar/pdf', [ProductoController::class, 'exportarPdf'])->name('productos.exportar.pdf');
        Route::get('productos/sugerencias', [ProductoController::class, 'sugerencias'])->name('productos.sugerencias');
        Route::post('productos/quick-store', [ProductoController::class, 'quickStore'])->name('productos.quick-store');
        Route::resource('productos', ProductoController::class);
        Route::resource('almacenes', AlmacenController::class);
        Route::get('stock', [AlmacenController::class, 'stock'])->name('stock.index');
        Route::post('stock/actualizar', [AlmacenController::class, 'actualizarStock'])->name('stock.actualizar');
        Route::get('stock/plantilla-importacion', [AlmacenController::class, 'plantillaImportacionStock'])->name('stock.plantilla');
        Route::post('stock/importar', [AlmacenController::class, 'importarStock'])->name('stock.importar');
        Route::post('stock/exportar/pdf', [AlmacenController::class, 'exportarPdfStock'])->name('stock.exportar.pdf');
        Route::post('stock/exportar/xlsx', [AlmacenController::class, 'exportarXlsxStock'])->name('stock.exportar.xlsx');
        Route::get('kardex', [KardexController::class, 'index'])->name('kardex.index');
        Route::post('kardex/exportar/pdf', [KardexController::class, 'exportarPdf'])->name('kardex.exportar.pdf');
        Route::post('kardex/exportar/xlsx', [KardexController::class, 'exportarXlsx'])->name('kardex.exportar.xlsx');
        Route::get('kardex/sugerencias/productos', [KardexController::class, 'sugerenciasProductos'])->name('kardex.sugerencias.productos');
        Route::get('kardex/{producto}', [KardexController::class, 'show'])->name('kardex.show');
        Route::resource('transferencias', TransferenciaController::class);
    });

    Route::prefix('compras')->name('compras.')->group(function () {
        Route::resource('solicitudes', SolicitudCompraController::class);
        Route::post('solicitudes/{solicitude}/aprobar', [SolicitudCompraController::class, 'aprobar'])->name('solicitudes.aprobar');
        Route::post('solicitudes/{solicitude}/rechazar', [SolicitudCompraController::class, 'rechazar'])->name('solicitudes.rechazar');
        Route::resource('compras', CompraController::class);
        Route::post('compras/{compra}/confirmar', [CompraController::class, 'confirmar'])->name('compras.confirmar');
        Route::post('compras/{compra}/anular', [CompraController::class, 'anular'])->name('compras.anular');
        Route::resource('devoluciones', DevolucionCompraController::class);
    });

    Route::prefix('ventas')->name('ventas.')->group(function () {
        Route::resource('rutas', RutaController::class);
        Route::get('ruta-planificacion', [RutaPlanificacionController::class, 'index'])->name('ruta-planificacion.index');
        Route::post('ruta-planificacion', [RutaPlanificacionController::class, 'store'])->name('ruta-planificacion.store');
        Route::post('ruta-planificacion/masivo', [RutaPlanificacionController::class, 'storeBulk'])->name('ruta-planificacion.store-bulk');
        Route::post('ruta-planificacion/copiar', [RutaPlanificacionController::class, 'copy'])->name('ruta-planificacion.copy');
        Route::post('ruta-planificacion/reordenar', [RutaPlanificacionController::class, 'reorder'])->name('ruta-planificacion.reorder');
        Route::patch('ruta-planificacion/{programacion}', [RutaPlanificacionController::class, 'update'])->name('ruta-planificacion.update');
        Route::delete('ruta-planificacion/{programacion}', [RutaPlanificacionController::class, 'destroy'])->name('ruta-planificacion.destroy');
        Route::get('cobranzas', [CobranzaController::class, 'index'])->name('cobranzas.index');
        Route::get('cobranzas/sugerencias', [CobranzaController::class, 'sugerencias'])->name('cobranzas.sugerencias');
        Route::get('cobranzas/reporte/cartera', [CobranzaController::class, 'reporteCartera'])->name('cobranzas.reporte.cartera');
        Route::get('cobranzas/reporte/pagos-deuda', [CobranzaController::class, 'reportePagosDeuda'])->name('cobranzas.reporte.pagos-deuda');
        Route::post('cobranzas/cuentas', [CobranzaController::class, 'storeCuentaCobro'])->name('cobranzas.cuentas.store');
        Route::post('cobranzas/cliente/{cliente}', [CobranzaController::class, 'storeCliente'])->name('cobranzas.store-cliente');
        Route::post('cobranzas/cliente/{cliente}/manual', [CobranzaController::class, 'storeManualCliente'])->name('cobranzas.store-manual');
        Route::post('cobranzas/{venta}', [CobranzaController::class, 'store'])->name('cobranzas.store');
        Route::get('cobranzas/exportar/xlsx', [CobranzaController::class, 'exportarXlsx'])->name('cobranzas.exportar.xlsx');
        Route::post('cobranzas/exportar/pdf', [CobranzaController::class, 'exportarPdf'])->name('cobranzas.exportar.pdf');
        Route::get('ruta-movil', [RutaMovilController::class, 'index'])->name('ruta.index');
        Route::get('ruta-movil/clientes/nuevo', [RutaMovilController::class, 'createClienteRuta'])->name('ruta-clientes.create');
        Route::post('ruta-movil/clientes', [RutaMovilController::class, 'storeClienteRuta'])->name('ruta-clientes.store');
        Route::get('ruta-movil/clientes/{cliente}', [RutaMovilController::class, 'showClienteRuta'])->name('ruta-clientes.show');
        Route::get('ruta-movil/clientes/{cliente}/editar', [RutaMovilController::class, 'editClienteRuta'])->name('ruta-clientes.edit');
        Route::put('ruta-movil/clientes/{cliente}', [RutaMovilController::class, 'updateClienteRuta'])->name('ruta-clientes.update');
        Route::get('ruta-movil/sugerencias/clientes', [RutaMovilController::class, 'sugerenciasClientes'])->name('ruta.sugerencias.clientes');
        Route::get('ruta-movil/exportar/xlsx', [RutaMovilController::class, 'exportarVentasRutaXlsx'])->name('ruta.exportar.xlsx');
        Route::get('ruta-movil/exportar/pdf', [RutaMovilController::class, 'exportarVentasRutaPdf'])->name('ruta.exportar.pdf');
        Route::get('ruta-cobranzas', [RutaMovilController::class, 'indexCobranzas'])->name('ruta-cobranzas.index');
        Route::get('ruta-cobranzas/exportar/xlsx', [RutaMovilController::class, 'exportarCobranzasRutaXlsx'])->name('ruta-cobranzas.exportar.xlsx');
        Route::get('ruta-cobranzas/exportar/pdf', [RutaMovilController::class, 'exportarCobranzasRutaPdf'])->name('ruta-cobranzas.exportar.pdf');
        Route::get('ruta-cobranzas/historial/exportar/xlsx', [RutaMovilController::class, 'exportarHistorialCobranzasRutaXlsx'])->name('ruta-cobranzas.historial.exportar.xlsx');
        Route::get('ruta-cobranzas/historial/exportar/pdf', [RutaMovilController::class, 'exportarHistorialCobranzasRutaPdf'])->name('ruta-cobranzas.historial.exportar.pdf');
        Route::get('ruta-movil/ventas/{venta}', [RutaMovilVentaController::class, 'showVenta'])->name('ruta.ventas.show');
        Route::get('ruta-movil/ventas/{venta}/editar', [RutaMovilVentaController::class, 'editVenta'])->name('ruta.ventas.edit');
        Route::put('ruta-movil/ventas/{venta}', [RutaMovilVentaController::class, 'updateVenta'])->name('ruta.ventas.update');
        Route::delete('ruta-movil/ventas/{venta}', [RutaMovilVentaController::class, 'destroyVenta'])->name('ruta.ventas.destroy');
        Route::post('ruta-cobranzas/cliente/{cliente}', [RutaMovilCobranzaController::class, 'storeCobranzaCliente'])->name('ruta.cobranzas.store-cliente');
        Route::post('ruta-cobranzas/cliente/{cliente}/manual', [RutaMovilCobranzaController::class, 'storeCobranzaManualCliente'])->name('ruta.cobranzas.store-manual');
        Route::get('ruta-movil/ventas/{venta}/cobranza', [RutaMovilCobranzaController::class, 'cobrarVenta'])->name('ruta.cobranzas.show');
        Route::post('ruta-movil/ventas/{venta}/cobranza', [RutaMovilCobranzaController::class, 'storeCobranzaVenta'])->name('ruta.cobranzas.store');
        Route::get('ruta-movil/ventas/{venta}/cobranza/{cobranza}/recibo', [RutaMovilCobranzaController::class, 'imprimirReciboCobranza'])->name('ruta.cobranzas.recibo');
        Route::post('ruta-movil/checkin', [RutaMovilController::class, 'checkin'])->name('ruta.checkin');
        Route::post('ruta-movil/checkout', [RutaMovilController::class, 'checkout'])->name('ruta.checkout');
        Route::get('ruta-movil/{cliente}/venta', [RutaMovilVentaController::class, 'create'])->name('ruta.create');
        Route::post('ruta-movil/{cliente}/venta', [RutaMovilVentaController::class, 'store'])->name('ruta.store');
        Route::get('ventas/notas/masivas', [VentaController::class, 'notasMasivas'])->name('ventas.notas.masivas');
        Route::resource('ventas', VentaController::class);
        Route::get('ventas/{venta}/nota-venta', [VentaController::class, 'notaVenta'])->name('ventas.nota');
        Route::post('ventas/{venta}/confirmar', [VentaController::class, 'confirmar'])->name('ventas.confirmar');
        Route::post('ventas/{venta}/anular', [VentaController::class, 'anular'])->name('ventas.anular');
        Route::resource('devoluciones', DevolucionVentaController::class);
    });

    Route::prefix('comercial')->name('comercial.')->group(function () {
        Route::get('distribucion', [DistribucionController::class, 'index'])->name('distribucion.index');
        Route::get('distribucion/imprimir/consolidado', [DistribucionController::class, 'imprimirConsolidado'])->name('distribucion.imprimir-consolidado');
        Route::get('distribucion/imprimir/vendedor', [DistribucionController::class, 'imprimirVendedor'])->name('distribucion.imprimir-vendedor');
        Route::get('distribucion/imprimir/general', [DistribucionController::class, 'imprimirGeneral'])->name('distribucion.imprimir-general');
        Route::get('distribucion/ventas/{venta}/imprimir', [DistribucionController::class, 'imprimirVenta'])->name('distribucion.imprimir');
        Route::post('distribucion/confirmar', [DistribucionController::class, 'confirmar'])->name('distribucion.confirmar');
        Route::get('distribucion/configuracion', [DistribucionController::class, 'configuracion'])->name('distribucion.configuracion');
        Route::get('clientes/plantilla-importacion', [ComercialClienteController::class, 'plantillaImportacion'])->name('clientes.plantilla');
        Route::get('clientes/mapa', [ComercialClienteController::class, 'mapa'])->name('clientes.mapa');
        Route::post('clientes/importar', [ComercialClienteController::class, 'importar'])->name('clientes.importar');
        Route::patch('clientes/{cliente}/deuda', [ComercialClienteController::class, 'actualizarDeuda'])->name('clientes.deuda');
        Route::get('clientes/exportar/xlsx', [ComercialClienteController::class, 'exportarXlsx'])->name('clientes.exportar.xlsx');
        Route::post('clientes/exportar/pdf', [ComercialClienteController::class, 'exportarPdf'])->name('clientes.exportar.pdf');
        Route::post('clientes/quick-store', [ComercialClienteController::class, 'quickStore'])->name('clientes.quick-store');
        Route::resource('clientes', ComercialClienteController::class);
        Route::get('proveedores/plantilla-importacion', [ComercialProveedorController::class, 'plantillaImportacion'])->name('proveedores.plantilla');
        Route::post('proveedores/importar', [ComercialProveedorController::class, 'importar'])->name('proveedores.importar');
        Route::get('proveedores/exportar/xlsx', [ComercialProveedorController::class, 'exportarXlsx'])->name('proveedores.exportar.xlsx');
        Route::post('proveedores/exportar/pdf', [ComercialProveedorController::class, 'exportarPdf'])->name('proveedores.exportar.pdf');
        Route::post('proveedores/quick-store', [ComercialProveedorController::class, 'quickStore'])->name('proveedores.quick-store');
        Route::resource('proveedores', ComercialProveedorController::class);
    });

    Route::prefix('pos')->name('pos.')->middleware(['auth', 'caja.abierta'])->group(function () {
        Route::get('/', [PosController::class, 'index'])->name('index');
        Route::post('venta', [PosController::class, 'procesarVenta'])->name('venta');
        Route::get('buscar-producto', [PosController::class, 'buscarProducto'])->name('buscar');
    });

    Route::prefix('caja')->name('caja.')->group(function () {
        Route::get('apertura', [CajaController::class, 'apertura'])->name('apertura');
        Route::post('apertura', [CajaController::class, 'abrir'])->name('abrir');
        Route::get('/', [CajaController::class, 'index'])->name('index');
        Route::post('cerrar', [CajaController::class, 'cerrar'])->name('cerrar');
        Route::post('movimiento', [CajaController::class, 'movimiento'])->name('movimiento');
        Route::get('arqueo/{arqueo}', [ArqueoController::class, 'show'])->name('arqueo.show');
    });

    Route::prefix('pedidos')->name('pedidos.')->group(function () {
        Route::resource('pedidos', PedidoController::class);
        Route::post('{pedido}/cambiar-estado', [PedidoController::class, 'cambiarEstado'])->name('estado');
        Route::get('ruta/{distribuidor}', [PedidoController::class, 'ruta'])->name('ruta');
    });

    Route::prefix('contabilidad')->name('contabilidad.')->group(function () {
        Route::resource('plan-cuentas', CuentaController::class);
        Route::resource('asientos', AsientoController::class)->only(['index', 'show']);
        Route::get('libro-diario', [AsientoController::class, 'libroDiario'])->name('libro-diario');
    });

    Route::prefix('reportes')->name('reportes.')->group(function () {
        Route::get('/', [ReporteController::class, 'index'])->name('index');
        Route::get('ventas', [ReporteController::class, 'ventas'])->name('ventas');
        Route::post('ventas/metas', [ReporteController::class, 'storeMetaVenta'])->name('ventas.metas.store');
        Route::get('ventas/exportar/xlsx', [ReporteController::class, 'exportarVentasXlsx'])->name('ventas.exportar.xlsx');
        Route::get('ventas/exportar/pdf', [ReporteController::class, 'exportarVentasPdf'])->name('ventas.exportar.pdf');
        Route::get('gerencial', [ReporteController::class, 'gerencial'])->name('gerencial');
        Route::get('gerencial/exportar/xlsx', [ReporteController::class, 'exportarGerencialXlsx'])->name('gerencial.exportar.xlsx');
        Route::get('gerencial/exportar/pdf', [ReporteController::class, 'exportarGerencialPdf'])->name('gerencial.exportar.pdf');
        Route::get('inventario', [ReporteController::class, 'inventario'])->name('inventario');
        Route::get('caja', [ReporteController::class, 'caja'])->name('caja');
        Route::get('clientes', [ReporteController::class, 'clientes'])->name('clientes');
        Route::get('proveedores', [ReporteController::class, 'proveedores'])->name('proveedores');
        Route::get('exportar/{tipo}/{formato}', [ReporteController::class, 'exportar'])->name('exportar');
    });

    Route::get('usuarios/{usuario}/duplicar', [UsuarioController::class, 'duplicate'])->name('usuarios.duplicate');
    Route::post('usuarios/{usuario}/reset-password', [UsuarioController::class, 'resetPassword'])->name('usuarios.reset-password');
    Route::resource('usuarios', UsuarioController::class);
    Route::resource('roles', RolController::class);

    Route::get('configuracion', [ConfiguracionController::class, 'index'])->name('configuracion.index');
    Route::put('configuracion', [ConfiguracionController::class, 'update'])->name('configuracion.update');
});
