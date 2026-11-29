<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StorePrendaRequest;
use App\Http\Requests\Api\V1\UpdatePrendaRequest;
use App\Http\Resources\Api\V1\PrendaResource;
use App\Models\Prenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrendaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Prenda::class);

        $query = Prenda::query()->with('variantes');

        if ($request->filled('marca')) {
            $query->where('marca', 'like', '%' . $request->string('marca') . '%');
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', 'like', '%' . $request->string('tipo') . '%');
        }

        if ($request->filled('buscar')) {
            $query->where('nombre', 'like', '%' . $request->string('buscar') . '%');
        }

        if ($request->filled('precio_min')) {
            $query->where('precio', '>=', (float) $request->input('precio_min'));
        }

        if ($request->filled('precio_max')) {
            $query->where('precio', '<=', (float) $request->input('precio_max'));
        }

        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $prendas = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => PrendaResource::collection($prendas->items()),
            'meta' => [
                'current_page' => $prendas->currentPage(),
                'last_page'    => $prendas->lastPage(),
                'per_page'     => $prendas->perPage(),
                'total'        => $prendas->total(),
            ],
        ], 200);
    }

    public function store(StorePrendaRequest $request): JsonResponse
    {
        $this->authorize('create', Prenda::class);

        $prenda = Prenda::create($request->validated());
        $prenda->load('variantes');

        return response()->json([
            'message' => 'Prenda creada correctamente.',
            'data'    => new PrendaResource($prenda),
        ], 201);
    }

    public function show(Prenda $prenda): JsonResponse
    {
        $this->authorize('view', $prenda);

        $prenda->load('variantes');

        return response()->json([
            'data' => new PrendaResource($prenda),
        ], 200);
    }

    public function update(UpdatePrendaRequest $request, Prenda $prenda): JsonResponse
    {
        $this->authorize('update', $prenda);

        $prenda->update($request->validated());
        $prenda->load('variantes');

        return response()->json([
            'message' => 'Prenda actualizada correctamente.',
            'data'    => new PrendaResource($prenda),
        ], 200);
    }

    public function destroy(Prenda $prenda): JsonResponse
    {
        $this->authorize('delete', $prenda);

        $prenda->delete();

        return response()->json([
            'message' => 'Prenda eliminada correctamente.',
        ], 200);
    }
}