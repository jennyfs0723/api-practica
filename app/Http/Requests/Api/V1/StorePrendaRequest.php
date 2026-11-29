<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StorePrendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'marca'  => ['required', 'string', 'max:150'],
            'tipo'   => ['required', 'string', 'max:150'],
            'precio' => ['required', 'numeric', 'min:0'],
        ];
    }
}