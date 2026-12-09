<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndicadoresCapacidadeRequest;
use App\Http\Requests\Api\V1\IndicadoresResumoRequest;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class IndicadoresController extends Controller
{
    public function resumo(IndicadoresResumoRequest $request): JsonResponse
    {
        $indicadores = $this->usinasFiltradas($request->validated())
            ->selectRaw('COUNT(*) AS quantidade_usinas')
            ->selectRaw('COUNT(potencia_outorgada_kw) AS usinas_com_potencia_outorgada')
            ->selectRaw('SUM(potencia_outorgada_kw) AS potencia_outorgada_kw')
            ->selectRaw('COUNT(potencia_fiscalizada_kw) AS usinas_com_potencia_fiscalizada')
            ->selectRaw('SUM(potencia_fiscalizada_kw) AS potencia_fiscalizada_kw')
            ->selectRaw('COUNT(garantia_fisica_kw) AS usinas_com_garantia_fisica')
            ->selectRaw('SUM(garantia_fisica_kw) AS garantia_fisica_kw')
            ->first();

        return response()->json([
            'data' => [
                'quantidade_usinas' => (int) $indicadores->quantidade_usinas,
                'usinas_com_potencia_outorgada' => (int) $indicadores->usinas_com_potencia_outorgada,
                'potencia_outorgada_kw' => $this->nullableFloat($indicadores->potencia_outorgada_kw),
                'usinas_com_potencia_fiscalizada' => (int) $indicadores->usinas_com_potencia_fiscalizada,
                'potencia_fiscalizada_kw' => $this->nullableFloat($indicadores->potencia_fiscalizada_kw),
                'usinas_com_garantia_fisica' => (int) $indicadores->usinas_com_garantia_fisica,
                'garantia_fisica_kw' => $this->nullableFloat($indicadores->garantia_fisica_kw),
            ],
            'meta' => [
                'unidade_potencia' => 'kW',
                'filtros' => $request->validated(),
            ],
        ]);
    }

    public function capacidade(IndicadoresCapacidadeRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $dimension = $filters['agrupar_por'];
        $query = $this->usinasFiltradas($filters);

        if ($dimension === 'municipio') {
            $query->leftJoin('usina_municipio', 'usinas.id', '=', 'usina_municipio.usina_id')
                ->leftJoin('municipios', 'usina_municipio.municipio_id', '=', 'municipios.id')
                ->selectRaw('municipios.codigo_ibge AS grupo_codigo')
                ->selectRaw('municipios.nome AS grupo_nome')
                ->selectRaw('municipios.uf AS grupo_uf')
                ->selectRaw('COUNT(DISTINCT usinas.id) AS quantidade_usinas')
                ->groupBy('municipios.id', 'municipios.codigo_ibge', 'municipios.nome', 'municipios.uf')
                ->orderBy('municipios.uf')
                ->orderBy('municipios.nome');
        } else {
            $column = match ($dimension) {
                'uf' => 'uf',
                'tipo_geracao' => 'tipo_geracao',
                'fase' => 'fase',
                'origem_combustivel' => 'origem_combustivel',
                'fonte_combustivel' => 'fonte_combustivel',
                'tipo_outorga' => 'tipo_outorga',
                'geracao_qualificada' => 'geracao_qualificada',
            };

            $query->select("usinas.{$column} AS grupo")
                ->selectRaw('COUNT(*) AS quantidade_usinas')
                ->groupBy("usinas.{$column}")
                ->orderBy("usinas.{$column}");
        }

        $query->selectRaw('SUM(usinas.potencia_outorgada_kw) AS potencia_outorgada_kw')
            ->selectRaw('SUM(usinas.potencia_fiscalizada_kw) AS potencia_fiscalizada_kw')
            ->selectRaw('SUM(usinas.garantia_fisica_kw) AS garantia_fisica_kw');

        $grupos = $query->get()->map(function (object $grupo) use ($dimension): array {
            $valor = $dimension === 'municipio'
                ? ($grupo->grupo_codigo === null ? null : [
                    'codigo_ibge' => $grupo->grupo_codigo,
                    'nome' => $grupo->grupo_nome,
                    'uf' => $grupo->grupo_uf,
                ])
                : $grupo->grupo;

            if ($dimension === 'geracao_qualificada' && $valor !== null) {
                $valor = filter_var($valor, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            }

            return [
                'grupo' => $valor,
                'quantidade_usinas' => (int) $grupo->quantidade_usinas,
                'potencia_outorgada_kw' => $this->nullableFloat($grupo->potencia_outorgada_kw),
                'potencia_fiscalizada_kw' => $this->nullableFloat($grupo->potencia_fiscalizada_kw),
                'garantia_fisica_kw' => $this->nullableFloat($grupo->garantia_fisica_kw),
            ];
        });

        $meta = [
            'agrupar_por' => $dimension,
            'unidade_potencia' => 'kW',
            'filtros' => array_diff_key($filters, ['agrupar_por' => true]),
        ];

        if ($dimension === 'municipio') {
            $meta['observacao'] = 'Usinas vinculadas a mais de um município têm a potência integral contabilizada em cada município; os totais municipais não devem ser somados entre si.';
        }

        return response()->json([
            'data' => $grupos,
            'meta' => $meta,
        ]);
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function usinasFiltradas(array $filters): Builder
    {
        return DB::table('usinas')
            ->when($filters['uf'] ?? null, fn (Builder $query, string $uf) => $query->where('usinas.uf', strtoupper($uf)))
            ->when($filters['tipo_geracao'] ?? null, fn (Builder $query, string $tipo) => $query->where('usinas.tipo_geracao', $tipo))
            ->when($filters['fase'] ?? null, fn (Builder $query, string $fase) => $query->where('usinas.fase', $fase))
            ->when($filters['municipio_id'] ?? null, function (Builder $query, int $municipioId): void {
                $query->whereExists(function (Builder $municipios) use ($municipioId): void {
                    $municipios->selectRaw('1')
                        ->from('usina_municipio')
                        ->whereColumn('usina_municipio.usina_id', 'usinas.id')
                        ->where('usina_municipio.municipio_id', $municipioId);
                });
            });
    }

    private function nullableFloat(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
