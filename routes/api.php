<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{AuthApiController, ProductoApiController, PedidoApiController, DashboardApiController};

Route::prefix('v1')->middleware('auth:sanctum')->group(function () {
    Route::get('productos/buscar', [ProductoApiController::class, 'buscar']);
    Route::get('productos/{codigo}', [ProductoApiController::class, 'show']);
    Route::get('pedidos/mis-pedidos', [PedidoApiController::class, 'misPedidos']);
    Route::put('pedidos/{pedido}/estado', [PedidoApiController::class, 'cambiarEstado']);
    Route::post('pedidos/{pedido}/cobro', [PedidoApiController::class, 'registrarCobro']);
    Route::get('dashboard/kpis', [DashboardApiController::class, 'kpis']);
});

Route::post('v1/auth/login', [AuthApiController::class, 'login']);
Route::post('v1/auth/logout', [AuthApiController::class, 'logout'])->middleware('auth:sanctum');

