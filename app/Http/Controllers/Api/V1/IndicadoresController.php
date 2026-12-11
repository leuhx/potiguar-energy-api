<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\IndicadoresCapacidadeRequest;
use App\Http\Requests\Api\V1\IndicadoresResumoRequest;
use App\Http\Requests\Api\V1\EvolucaoRequest;
use App\Services\Usinas\ResumoUsinas;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class IndicadoresController extends Controller
{
    public function resumo(IndicadoresResumoRequest $request, ResumoUsinas $resumoUsinas): JsonResponse
    {
        return response()->json([
            'data' => $resumoUsinas->resumir($this->usinasFiltradas($request->validated())),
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

    public function evolucao(EvolucaoRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $metric = $filters['metrica'];

        $snapshots = DB::table('usina_snapshots')
            ->join('importacoes', 'importacoes.id', '=', 'usina_snapshots.importacao_id')
            ->join('usinas', 'usinas.id', '=', 'usina_snapshots.usina_id')
            ->where('importacoes.status', 'concluida')
            ->whereNotNull('importacoes.data_geracao_dataset')
            ->when($filters['ate'] ?? null, fn (Builder $query, string $ate) => $query->whereDate('importacoes.data_geracao_dataset', '<=', $ate))
            ->when($filters['uf'] ?? null, fn (Builder $query, string $uf) => $query->where('usinas.uf', strtoupper($uf)))
            ->when($filters['tipo_geracao'] ?? null, fn (Builder $query, string $tipo) => $query->where('usinas.tipo_geracao', $tipo))
            ->select([
                'usina_snapshots.usina_id',
                'usina_snapshots.id',
                'usina_snapshots.fase',
                'usina_snapshots.potencia_outorgada_kw',
                'usina_snapshots.potencia_fiscalizada_kw',
                'usina_snapshots.garantia_fisica_kw',
                'usina_snapshots.data_entrada_operacao',
                'importacoes.data_geracao_dataset',
                'importacoes.iniciada_em',
            ])
            ->orderBy('usina_snapshots.usina_id')
            ->orderBy('importacoes.data_geracao_dataset')
            ->orderBy('importacoes.iniciada_em')
            ->orderBy('usina_snapshots.id')
            ->get();

        $previousByUsina = [];
        $evolutionByDate = [];

        foreach ($snapshots as $snapshot) {
            $previous = $previousByUsina[$snapshot->usina_id] ?? null;
            $newValue = $snapshot->{$metric};
            $previousValue = $previous->{$metric} ?? null;
            $variation = $newValue === null || $previousValue === null
                ? null
                : (float) $newValue - (float) $previousValue;

            $date = Carbon::parse($snapshot->data_geracao_dataset)->toDateString();
            $previousByUsina[$snapshot->usina_id] = $snapshot;

            if (($filters['de'] ?? null) !== null && $date < $filters['de']) {
                continue;
            }

            $evolutionByDate[$date] ??= [
                'data_referencia' => $date,
                'quantidade_alteracoes' => 0,
                'variacao_total_kw' => 0.0,
                'potencia_nova_dos_registros_alterados_kw' => 0.0,
            ];

            $evolutionByDate[$date]['quantidade_alteracoes']++;
            if ($variation !== null) {
                $evolutionByDate[$date]['variacao_total_kw'] += $variation;
            }
            if ($newValue !== null) {
                $evolutionByDate[$date]['potencia_nova_dos_registros_alterados_kw'] += (float) $newValue;
            }

        }

        $data = array_values(array_map(
            fn (array $item): array => [
                ...$item,
                'variacao_total_kw' => $item['variacao_total_kw'] === 0.0 ? 0 : $item['variacao_total_kw'],
                'potencia_nova_dos_registros_alterados_kw' => $item['potencia_nova_dos_registros_alterados_kw'] === 0.0
                    ? 0
                    : $item['potencia_nova_dos_registros_alterados_kw'],
            ],
            $evolutionByDate,
        ));

        return response()->json([
            'data' => $data,
            'meta' => [
                'metrica' => $metric,
                'unidade_potencia' => 'kW',
                'tipo' => 'eventos_de_alteracao',
                'filtros' => array_diff_key($filters, ['metrica' => true]),
                'observacao' => 'Os snapshots são registrados apenas quando fase, potências ou data de entrada em operação mudam. Esta série mostra alterações dos registros, não o total completo do parque em cada data.',
            ],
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
