<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePrendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'required', 'string', 'max:150'],
            'marca'  => ['sometimes', 'required', 'string', 'max:150'],
            'tipo'   => ['sometimes', 'required', 'string', 'max:150'],
            'precio' => ['sometimes', 'required', 'numeric', 'min:0'],
        ];
    }
}