<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AuthApiController extends Controller
{
    public function login(): JsonResponse
    {
        return $this->notImplemented('La autenticacion API aun no esta habilitada en esta instalacion.');
    }

    public function logout(): JsonResponse
    {
        return $this->notImplemented('La autenticacion API aun no esta habilitada en esta instalacion.');
    }

    private function notImplemented(string $message): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'message' => $message,
        ], 501);
    }
}


