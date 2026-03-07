<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class PedidoApiController extends Controller
{
    public function misPedidos(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function cambiarEstado(): JsonResponse
    {
        return $this->notImplemented();
    }

    public function registrarCobro(): JsonResponse
    {
        return $this->notImplemented();
    }

    private function notImplemented(): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => 'El modulo Pedidos API aun esta en preparacion.',
        ], 501);
    }
}


