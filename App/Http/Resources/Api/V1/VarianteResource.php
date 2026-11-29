<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Prenda;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VarianteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $cantidad = (int) ($this->cantidad_disponible ?? 0);
        $prendaRelacion = $this->relationLoaded('prenda')
            ? $this->getRelation('prenda')
            : null;

        return [
            'id'                  => $this->id,
            'prenda_id'           => $this->getOriginal('prenda') ?? $this->prenda,
            'talla'               => $this->talla,
            'color'               => $this->color,
            'cantidad_disponible' => $cantidad,
            'disponible'          => $cantidad > 0,
            'prenda'              => $prendaRelacion instanceof Prenda
                ? new PrendaResource($prendaRelacion)
                : null,
        ];
    }
}