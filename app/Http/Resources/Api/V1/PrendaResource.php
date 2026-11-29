<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PrendaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'nombre'    => $this->nombre,
            'marca'     => $this->marca,
            'tipo'      => $this->tipo,
            'precio'    => (float) $this->precio,
            'variantes' => VarianteResource::collection($this->whenLoaded('variantes')),
        ];
    }
}