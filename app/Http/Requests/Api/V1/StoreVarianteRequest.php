<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreVarianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'prenda'              => ['required', 'integer', 'exists:prendas,id'],
            'talla'               => ['required', 'string', 'max:20'],
            'color'               => ['required', 'string', 'max:50'],
            'cantidad_disponible' => ['required', 'integer', 'min:0'],
        ];
    }
}