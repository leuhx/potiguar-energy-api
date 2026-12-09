<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class IndicadoresResumoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'uf' => ['sometimes', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'tipo_geracao' => ['sometimes', 'string', 'max:10'],
            'fase' => ['sometimes', 'string', 'max:60'],
            'municipio_id' => ['sometimes', 'integer', 'exists:municipios,id'],
        ];
    }
}
