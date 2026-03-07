<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class DashboardApiController extends Controller
{
    public function kpis(): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => 'El dashboard API aun no esta habilitado en esta instalacion.',
        ], 501);
    }
}


