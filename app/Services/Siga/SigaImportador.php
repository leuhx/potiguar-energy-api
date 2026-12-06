<?php

namespace App\Services\Siga;

use App\Models\Importacao;
use App\Models\Municipio;
use App\Models\Usina;
use App\Support\Siga\SigaParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class SigaImportador
{
    private const COLUNAS_SNAPSHOT = [
        'fase',
        'potencia_outorgada_kw',
        'potencia_fiscalizada_kw',
        'garantia_fisica_kw',
        'data_entrada_operacao',
    ];

    public function __construct(private readonly SigaClient $client)
    {
    }

    /**
     * Importa as usinas de uma UF.
     *
     * Retorna null quando o dataset desta data já foi importado (use $force para reimportar).
     * Observação: essa checagem considera só a data do dataset, não a UF.
     *
     * @param  callable(int, ?int): void|null  $aoAvancar  recebe (registros lidos, total na API)
     */
    public function executar(
        string $uf = 'RN',
        ?int $pageSize = null,
        ?int $max = null,
        bool $force = false,
        ?callable $aoAvancar = null,
    ): ?Importacao {
        $uf = strtoupper($uf);
        $pageSize = $pageSize ?: (int) config('siga.page_size', 1000);

        $pagina = $this->client->pagina($uf, $pageSize, 0);

        if ($pagina['records'] === []) {
            throw new RuntimeException("A API não retornou registros para a UF {$uf}.");
        }

        $dataDataset = SigaParser::date($pagina['records'][0]['DatGeracaoConjuntoDados'] ?? null);

        if (!$force && $dataDataset !== null && Importacao::query()
                ->where('fonte', 'siga')
                ->where('status', 'concluida')
                ->whereDate('data_geracao_dataset', $dataDataset)
                ->exists()) {
            return null;
        }

        $importacao = Importacao::create([
            'fonte' => 'siga',
            'data_geracao_dataset' => $dataDataset,
            'iniciada_em' => now(),
            'status' => 'em_andamento',
        ]);

        $totais = ['lido' => 0, 'criado' => 0, 'atualizado' => 0, 'ignorado' => 0];

        try {
            $mapaMunicipios = $this->mapaMunicipios();
            $offset = 0;

            while (true) {
                $recebidos = count($pagina['records']);
                if ($recebidos === 0) {
                    break;
                }

                $registros = $pagina['records'];
                if ($max !== null) {
                    $registros = array_slice($registros, 0, max(0, $max - $totais['lido']));
                }

                $this->processarPagina($registros, $importacao, $mapaMunicipios, $totais);
                $offset += $recebidos;

                if ($aoAvancar !== null) {
                    $aoAvancar($totais['lido'], $pagina['total']);
                }

                $fim = $recebidos < $pageSize
                    || ($pagina['total'] !== null && $offset >= $pagina['total'])
                    || ($max !== null && $totais['lido'] >= $max);

                if ($fim) {
                    break;
                }

                $pagina = $this->client->pagina($uf, $pageSize, $offset);
            }

            $importacao->update($this->colunasTotais($totais) + [
                'status' => 'concluida',
                'finalizada_em' => now(),
            ]);
        } catch (Throwable $e) {
            $importacao->update($this->colunasTotais($totais) + [
                'status' => 'falhou',
                'finalizada_em' => now(),
                'erro' => Str::limit($e->getMessage(), 2000),
            ]);

            throw $e;
        }

        return $importacao->refresh();
    }

    /** @param array<int, array<string, mixed>> $registros */
    private function processarPagina(array $registros, Importacao $importacao, array $mapaMunicipios, array &$totais): void
    {
        $linhas = [];

        foreach ($registros as $registro) {
            $totais['lido']++;

            $linha = SigaParser::fromRecord($registro);
            $u = $linha['usina'];

            if ($u['ceg'] === null || $u['uf'] === null || $u['tipo_geracao'] === null) {
                $totais['ignorado']++;
                continue;
            }

            if (isset($linhas[$u['ceg']])) {
                $totais['ignorado']++; // CEG repetido na mesma página: a última ocorrência vale.
            }
            $linhas[$u['ceg']] = $linha;
        }

        foreach (array_chunk($linhas, (int) config('siga.write_chunk', 200), true) as $lote) {
            $contagem = DB::transaction(fn () => $this->gravarLote($lote, $importacao, $mapaMunicipios));

            $totais['criado'] += $contagem['criado'];
            $totais['atualizado'] += $contagem['atualizado'];
        }
    }

    /** @return array{criado: int, atualizado: int} */
    private function gravarLote(array $lote, Importacao $importacao, array $mapaMunicipios): array
    {
        $cegs = array_keys($lote);
        $agora = now();

        $existentes = Usina::query()
            ->whereIn('ceg', $cegs)
            ->get(['id', 'ceg', ...self::COLUNAS_SNAPSHOT])
            ->keyBy('ceg');

        $linhasUsina = [];
        foreach ($lote as $linha) {
            $u = $linha['usina'];
            // O query builder não aplica casts: o array de avisos precisa virar JSON aqui.
            $u['avisos'] = $u['avisos'] === null ? null : json_encode($u['avisos'], JSON_UNESCAPED_UNICODE);
            $u['ultima_importacao_id'] = $importacao->id;
            $u['created_at'] = $agora;
            $u['updated_at'] = $agora;
            $linhasUsina[] = $u;
        }

        $colunasAtualizaveis = array_values(array_diff(array_keys($linhasUsina[0]), ['ceg', 'created_at']));
        DB::table('usinas')->upsert($linhasUsina, ['ceg'], $colunasAtualizaveis);

        $ids = DB::table('usinas')->whereIn('ceg', $cegs)->pluck('id', 'ceg');

        $this->gravarSnapshots($lote, $existentes, $ids, $importacao, $agora);
        $this->gravarMunicipios($lote, $ids, $mapaMunicipios, $agora);

        return [
            'criado' => count($cegs) - $existentes->count(),
            'atualizado' => $existentes->count(),
        ];
    }

    /** Grava histórico só para usinas novas ou cuja fase, potência ou data de operação mudou. */
    private function gravarSnapshots(array $lote, $existentes, $ids, Importacao $importacao, $agora): void
    {
        $snapshots = [];

        foreach ($lote as $ceg => $linha) {
            $novo = $linha['usina'];
            $anterior = $existentes->get($ceg);

            if ($anterior !== null && !$this->mudou($anterior, $novo)) {
                continue;
            }

            $snapshots[] = [
                'usina_id' => $ids[$ceg],
                'importacao_id' => $importacao->id,
                'fase' => $novo['fase'],
                'potencia_outorgada_kw' => $novo['potencia_outorgada_kw'],
                'potencia_fiscalizada_kw' => $novo['potencia_fiscalizada_kw'],
                'garantia_fisica_kw' => $novo['garantia_fisica_kw'],
                'data_entrada_operacao' => $novo['data_entrada_operacao'],
                'created_at' => $agora,
            ];
        }

        if ($snapshots !== []) {
            DB::table('usina_snapshots')->upsert($snapshots, ['usina_id', 'importacao_id'], self::COLUNAS_SNAPSHOT);
        }
    }

    /** Recria os vínculos usina-município do lote (idempotente). */
    private function gravarMunicipios(array $lote, $ids, array $mapaMunicipios, $agora): void
    {
        DB::table('usina_municipio')->whereIn('usina_id', $ids->values()->all())->delete();

        $vinculos = [];

        foreach ($lote as $ceg => $linha) {
            foreach ($linha['municipios'] as $m) {
                $uf = $m['uf'] ?? $linha['usina']['uf'];

                $vinculos[] = [
                    'usina_id' => $ids[$ceg],
                    'municipio_id' => $mapaMunicipios[$uf . '|' . $m['nome_normalizado']] ?? null,
                    'nome_bruto' => $m['nome'],
                    'uf_bruta' => $m['uf'],
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ];
            }
        }

        foreach (array_chunk($vinculos, 500) as $parte) {
            DB::table('usina_municipio')->insert($parte);
        }
    }

    private function mudou(Usina $anterior, array $novo): bool
    {
        return $anterior->fase !== $novo['fase']
            || $this->decimal($anterior->potencia_outorgada_kw) !== $this->decimal($novo['potencia_outorgada_kw'])
            || $this->decimal($anterior->potencia_fiscalizada_kw) !== $this->decimal($novo['potencia_fiscalizada_kw'])
            || $this->decimal($anterior->garantia_fisica_kw) !== $this->decimal($novo['garantia_fisica_kw'])
            || $anterior->data_entrada_operacao?->toDateString() !== $novo['data_entrada_operacao'];
    }

    private function decimal(mixed $valor): ?string
    {
        return $valor === null ? null : number_format((float) $valor, 2, '.', '');
    }

    /** Mapa "UF|nome_normalizado" => id do município. */
    private function mapaMunicipios(): array
    {
        return Municipio::query()
            ->get(['id', 'uf', 'nome_normalizado'])
            ->mapWithKeys(fn (Municipio $m) => [$m->uf . '|' . $m->nome_normalizado => $m->id])
            ->all();
    }

    private function colunasTotais(array $totais): array
    {
        return [
            'total_lido' => $totais['lido'],
            'total_criado' => $totais['criado'],
            'total_atualizado' => $totais['atualizado'],
            'total_ignorado' => $totais['ignorado'],
        ];
    }
}
