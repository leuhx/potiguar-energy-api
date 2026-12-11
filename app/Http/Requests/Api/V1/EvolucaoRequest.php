<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EvolucaoRequest extends FormRequest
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
            'metrica' => [
                'required',
                'string',
                Rule::in([
                    'potencia_outorgada_kw',
                    'potencia_fiscalizada_kw',
                    'garantia_fisica_kw',
                ]),
            ],
            'de' => ['sometimes', 'date', 'date_format:Y-m-d'],
            'ate' => ['sometimes', 'date', 'date_format:Y-m-d', 'after_or_equal:de'],
            'uf' => ['sometimes', 'string', 'regex:/^[A-Za-z]{2}$/'],
            'tipo_geracao' => ['sometimes', 'string', 'max:10'],
        ];
    }
}
