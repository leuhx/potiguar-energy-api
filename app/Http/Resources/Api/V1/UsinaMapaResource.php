<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsinaMapaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'ceg' => $this->ceg,
            'nome' => $this->nome,
            'uf' => $this->uf,
            'tipo_geracao' => $this->tipo_geracao,
            'fase' => $this->fase,
            'potencia_outorgada_kw' => $this->potencia_outorgada_kw === null ? null : (float) $this->potencia_outorgada_kw,
            'potencia_fiscalizada_kw' => $this->potencia_fiscalizada_kw === null ? null : (float) $this->potencia_fiscalizada_kw,
            'garantia_fisica_kw' => $this->garantia_fisica_kw === null ? null : (float) $this->garantia_fisica_kw,
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
        ];
    }
}
