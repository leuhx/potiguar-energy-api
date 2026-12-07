<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class UsinaIndexRequest extends FormRequest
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
            'search' => ['sometimes', 'string', 'max:120'],
            'uf' => ['sometimes', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'tipo_geracao' => ['sometimes', 'string', 'max:10'],
            'fase' => ['sometimes', 'string', 'max:60'],
            'municipio_id' => ['sometimes', 'integer', 'exists:municipios,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
