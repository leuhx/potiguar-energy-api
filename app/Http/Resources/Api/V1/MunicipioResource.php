<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MunicipioResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'codigo_ibge' => $this->codigo_ibge,
            'nome' => $this->nome,
            'uf' => $this->uf,
            'nome_bruto' => $this->whenPivotLoaded('usina_municipio', fn () => $this->pivot->nome_bruto),
            'uf_bruta' => $this->whenPivotLoaded('usina_municipio', fn () => $this->pivot->uf_bruta),
        ];
    }
}
