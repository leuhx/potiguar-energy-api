<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndicadoresCapacidadeRequest extends FormRequest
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
            'agrupar_por' => [
                'required',
                'string',
                Rule::in([
                    'uf',
                    'tipo_geracao',
                    'fase',
                    'origem_combustivel',
                    'fonte_combustivel',
                    'tipo_outorga',
                    'geracao_qualificada',
                    'municipio',
                ]),
            ],
            'uf' => ['sometimes', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'tipo_geracao' => ['sometimes', 'string', 'max:10'],
            'fase' => ['sometimes', 'string', 'max:60'],
            'municipio_id' => ['sometimes', 'integer', 'exists:municipios,id'],
        ];
    }
}
