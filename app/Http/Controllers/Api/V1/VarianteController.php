<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreVarianteRequest;
use App\Http\Requests\Api\V1\UpdateVarianteRequest;
use App\Http\Resources\Api\V1\VarianteResource;
use App\Models\Variante;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VarianteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Variante::class);

        $query = Variante::query()->with('prenda');

        if ($request->filled('talla')) {
            $talla = mb_strtolower(trim($request->string('talla')->toString()));
            $query->whereRaw('LOWER(talla) = ?', [$talla]);
        }

        if ($request->filled('color')) {
            $color = mb_strtolower(trim($request->string('color')->toString()));
            $query->whereRaw('LOWER(color) LIKE ?', ['%' . $color . '%']);
        }

        if ($request->filled('prenda_id')) {
            $query->where('prenda', $request->integer('prenda_id'));
        } elseif ($request->filled('prenda')) {
            $query->where('prenda', $request->integer('prenda'));
        }

        if ($request->has('disponible') && $request->input('disponible') !== null && $request->input('disponible') !== '') {
            if ($request->boolean('disponible')) {
                $query->where('cantidad_disponible', '>', 0);
            } else {
                $query->where('cantidad_disponible', '<=', 0);
            }
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $variantes = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => VarianteResource::collection($variantes->items()),
            'meta' => [
                'current_page' => $variantes->currentPage(),
                'last_page'    => $variantes->lastPage(),
                'per_page'     => $variantes->perPage(),
                'total'        => $variantes->total(),
            ],
        ], 200);
    }

    public function store(StoreVarianteRequest $request): JsonResponse
    {
        $this->authorize('create', Variante::class);

        $variante = Variante::create($request->validated());
        $variante->load('prenda');

        return response()->json([
            'message' => 'Variante creada correctamente.',
            'data'    => new VarianteResource($variante),
        ], 201);
    }

    public function show(Variante $variante): JsonResponse
    {
        $this->authorize('view', $variante);

        $variante->load('prenda');

        return response()->json([
            'data' => new VarianteResource($variante),
        ], 200);
    }

    public function update(UpdateVarianteRequest $request, Variante $variante): JsonResponse
    {
        $this->authorize('update', $variante);

        $variante->update($request->validated());
        $variante->load('prenda');

        return response()->json([
            'message' => 'Variante actualizada correctamente.',
            'data'    => new VarianteResource($variante),
        ], 200);
    }

    public function destroy(Variante $variante): JsonResponse
    {
        $this->authorize('delete', $variante);

        $variante->delete();

        return response()->json([
            'message' => 'Variante eliminada correctamente.',
        ], 200);
    }

    public function disponibilidad(Variante $variante): JsonResponse
    {
        $this->authorize('view', $variante);

        return response()->json([
            'data' => new VarianteResource($variante),
        ], 200);
    }
}