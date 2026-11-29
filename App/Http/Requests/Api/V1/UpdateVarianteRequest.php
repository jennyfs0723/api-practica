<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdateVarianteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'prenda'              => ['sometimes', 'required', 'integer', 'exists:prendas,id'],
            'talla'               => ['sometimes', 'required', 'string', 'max:20'],
            'color'               => ['sometimes', 'required', 'string', 'max:50'],
            'cantidad_disponible' => ['sometimes', 'required', 'integer', 'min:0'],
        ];
    }
}