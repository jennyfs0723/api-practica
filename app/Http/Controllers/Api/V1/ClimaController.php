<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\OpenMeteoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClimaController extends Controller
{
    public function index(Request $request, OpenMeteoService $openMeteoService): JsonResponse
    {
        $validated = $request->validate([
            'latitud'  => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $resultado = $openMeteoService->obtenerClimaActual(
            (float) $validated['latitud'],
            (float) $validated['longitud']
        );

        if (! $resultado['ok']) {
            return response()->json([
                'message' => $resultado['message'],
            ], 503);
        }

        return response()->json([
            'data' => $resultado['data'],
        ], 200);
    }
}