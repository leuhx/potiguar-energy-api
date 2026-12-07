<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsinaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ceg' => $this->ceg,
            'nucleo_ceg' => $this->nucleo_ceg,
            'nome' => $this->nome,
            'uf' => $this->uf,
            'tipo_geracao' => $this->tipo_geracao,
            'fase' => $this->fase,
            'origem_combustivel' => $this->origem_combustivel,
            'fonte_combustivel' => $this->fonte_combustivel,
            'nome_fonte_combustivel' => $this->nome_fonte_combustivel,
            'tipo_outorga' => $this->tipo_outorga,
            'geracao_qualificada' => $this->geracao_qualificada,
            'regime_participacao' => $this->regime_participacao,
            'sub_bacia' => $this->sub_bacia,
            'data_entrada_operacao' => $this->data_entrada_operacao?->toDateString(),
            'vigencia_inicio' => $this->vigencia_inicio?->toDateString(),
            'vigencia_fim' => $this->vigencia_fim?->toDateString(),
            'potencia_outorgada_kw' => $this->potencia_outorgada_kw === null ? null : (float) $this->potencia_outorgada_kw,
            'potencia_fiscalizada_kw' => $this->potencia_fiscalizada_kw === null ? null : (float) $this->potencia_fiscalizada_kw,
            'garantia_fisica_kw' => $this->garantia_fisica_kw === null ? null : (float) $this->garantia_fisica_kw,
            'latitude' => $this->latitude === null ? null : (float) $this->latitude,
            'longitude' => $this->longitude === null ? null : (float) $this->longitude,
            'municipios_raw' => $this->municipios_raw,
            'avisos' => $this->avisos,
            'municipios' => MunicipioResource::collection($this->whenLoaded('municipios')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
