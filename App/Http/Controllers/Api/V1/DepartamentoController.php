<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ApiColombiaService;
use Illuminate\Http\JsonResponse;

class DepartamentoController extends Controller
{
    public function index(ApiColombiaService $apiColombiaService): JsonResponse
    {
        $resultado = $apiColombiaService->obtenerDepartamentos();

        if (! ($resultado['ok'] ?? false)) {
            return response()->json([
                'message' => $resultado['message']
                    ?? 'El servicio externo de departamentos no está disponible en este momento.',
            ], 503);
        }

        $departamentos = is_array($resultado['data'] ?? null) ? $resultado['data'] : [];

        return response()->json([
            'data'  => $departamentos,
            'total' => count($departamentos),
        ], 200);
    }
}