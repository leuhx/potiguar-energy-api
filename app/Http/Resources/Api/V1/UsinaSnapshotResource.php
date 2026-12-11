<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsinaSnapshotResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'fase' => $this->fase,
            'potencia_outorgada_kw' => $this->potencia_outorgada_kw === null ? null : (float) $this->potencia_outorgada_kw,
            'potencia_fiscalizada_kw' => $this->potencia_fiscalizada_kw === null ? null : (float) $this->potencia_fiscalizada_kw,
            'garantia_fisica_kw' => $this->garantia_fisica_kw === null ? null : (float) $this->garantia_fisica_kw,
            'data_entrada_operacao' => $this->data_entrada_operacao?->toDateString(),
            'importacao' => [
                'id' => $this->importacao->id,
                'data_geracao_dataset' => $this->importacao->data_geracao_dataset?->toDateString(),
                'status' => $this->importacao->status,
                'finalizada_em' => $this->importacao->finalizada_em?->toISOString(),
            ],
            'registrado_em' => $this->created_at?->toISOString(),
        ];
    }
}
