<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class ProductoApiController extends Controller
{
    public function buscar(): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => 'La consulta de productos por API aun no esta habilitada en esta instalacion.',
        ], 501);
    }

    public function show(): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => 'La consulta de productos por API aun no esta habilitada en esta instalacion.',
        ], 501);
    }
}


