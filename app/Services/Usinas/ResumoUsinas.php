<?php

namespace App\Services\Usinas;

use Illuminate\Database\Query\Builder;

class ResumoUsinas
{
    /**
     * @return array{
     *     quantidade_usinas: int,
     *     usinas_com_potencia_outorgada: int,
     *     potencia_outorgada_kw: float|null,
     *     usinas_com_potencia_fiscalizada: int,
     *     potencia_fiscalizada_kw: float|null,
     *     usinas_com_garantia_fisica: int,
     *     garantia_fisica_kw: float|null
     * }
     */
    public function resumir(Builder $query): array
    {
        $indicadores = $query
            ->selectRaw('COUNT(*) AS quantidade_usinas')
            ->selectRaw('COUNT(potencia_outorgada_kw) AS usinas_com_potencia_outorgada')
            ->selectRaw('SUM(potencia_outorgada_kw) AS potencia_outorgada_kw')
            ->selectRaw('COUNT(potencia_fiscalizada_kw) AS usinas_com_potencia_fiscalizada')
            ->selectRaw('SUM(potencia_fiscalizada_kw) AS potencia_fiscalizada_kw')
            ->selectRaw('COUNT(garantia_fisica_kw) AS usinas_com_garantia_fisica')
            ->selectRaw('SUM(garantia_fisica_kw) AS garantia_fisica_kw')
            ->first();

        return [
            'quantidade_usinas' => (int) $indicadores->quantidade_usinas,
            'usinas_com_potencia_outorgada' => (int) $indicadores->usinas_com_potencia_outorgada,
            'potencia_outorgada_kw' => $this->nullableFloat($indicadores->potencia_outorgada_kw),
            'usinas_com_potencia_fiscalizada' => (int) $indicadores->usinas_com_potencia_fiscalizada,
            'potencia_fiscalizada_kw' => $this->nullableFloat($indicadores->potencia_fiscalizada_kw),
            'usinas_com_garantia_fisica' => (int) $indicadores->usinas_com_garantia_fisica,
            'garantia_fisica_kw' => $this->nullableFloat($indicadores->garantia_fisica_kw),
        ];
    }

    private function nullableFloat(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
