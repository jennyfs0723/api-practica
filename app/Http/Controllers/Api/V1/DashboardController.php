<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Prenda;
use App\Models\Variante;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function resumen(): JsonResponse
    {
        $totalPrendas = Prenda::count();
        $totalVariantes = Variante::count();
        $stockTotal = (int) Variante::sum('cantidad_disponible');
        $variantesDisponibles = Variante::where('cantidad_disponible', '>', 0)->count();
        $variantesAgotadas = Variante::where('cantidad_disponible', '<=', 0)->count();

        $porMarca = Prenda::query()
            ->selectRaw('marca, COUNT(*) as total')
            ->groupBy('marca')
            ->orderByDesc('total')
            ->get();

        return response()->json([
            'data' => [
                'total_prendas'         => $totalPrendas,
                'total_variantes'       => $totalVariantes,
                'stock_total'           => $stockTotal,
                'variantes_disponibles' => $variantesDisponibles,
                'variantes_agotadas'    => $variantesAgotadas,
                'prendas_por_marca'     => $porMarca,
            ],
        ], 200);
    }
}