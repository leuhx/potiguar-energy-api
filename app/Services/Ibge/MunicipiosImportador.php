<?php

namespace App\Services\Ibge;

use App\Models\Municipio;
use App\Support\Siga\SigaParser;
use Illuminate\Support\Facades\DB;

class MunicipiosImportador
{
    public function __construct(private readonly IbgeClient $client)
    {
    }

    /**
     * Carrega (ou atualiza) os municípios de uma UF e, opcionalmente, vincula as usinas
     * que foram importadas antes de a tabela `municipios` existir.
     *
     * @return array{municipios: int, vinculados: int, sem_vinculo: int}
     */
    public function executar(string $uf = 'RN', bool $vincular = true): array
    {
        $uf = strtoupper($uf);
        $agora = now();

        $linhas = [];
        foreach ($this->client->municipiosPorUf($uf) as $m) {
            // Indexado pelo código para evitar duplicata dentro do mesmo upsert.
            $linhas[$m['codigo_ibge']] = [
                'codigo_ibge' => $m['codigo_ibge'],
                'nome' => $m['nome'],
                // Mesma normalização usada pelo SigaParser ao ler o texto do SIGA.
                'nome_normalizado' => SigaParser::normalizar($m['nome']),
                'uf' => $uf,
                'created_at' => $agora,
                'updated_at' => $agora,
            ];
        }

        DB::transaction(function () use ($linhas) {
            foreach (array_chunk(array_values($linhas), 200) as $lote) {
                DB::table('municipios')->upsert(
                    $lote,
                    ['codigo_ibge'],
                    ['nome', 'nome_normalizado', 'uf', 'updated_at']
                );
            }
        });

        return [
            'municipios' => count($linhas),
            'vinculados' => $vincular ? $this->vincularPendentes() : 0,
            'sem_vinculo' => DB::table('usina_municipio')->whereNull('municipio_id')->count(),
        ];
    }

    /**
     * Nomes de município do SIGA que ainda não casaram com o IBGE (para ajuste manual).
     *
     * @return array<int, array{nome: string, uf: ?string}>
     */
    public function semVinculo(int $limite = 20): array
    {
        return DB::table('usina_municipio as um')
            ->join('usinas as u', 'u.id', '=', 'um.usina_id')
            ->whereNull('um.municipio_id')
            ->select('um.nome_bruto', DB::raw('COALESCE(um.uf_bruta, u.uf) as uf'))
            ->distinct()
            ->orderBy('um.nome_bruto')
            ->limit($limite)
            ->get()
            ->map(fn ($linha) => ['nome' => $linha->nome_bruto, 'uf' => $linha->uf])
            ->all();
    }

    /** Preenche municipio_id nos vínculos que estavam nulos. Retorna quantos foram resolvidos. */
    private function vincularPendentes(): int
    {
        $mapa = Municipio::query()
            ->get(['id', 'uf', 'nome_normalizado'])
            ->mapWithKeys(fn (Municipio $m) => [$m->uf . '|' . $m->nome_normalizado => $m->id])
            ->all();

        $pendentes = DB::table('usina_municipio as um')
            ->join('usinas as u', 'u.id', '=', 'um.usina_id')
            ->whereNull('um.municipio_id')
            ->get(['um.id', 'um.nome_bruto', 'um.uf_bruta', 'u.uf as uf_usina']);

        $idsPorMunicipio = [];

        foreach ($pendentes as $p) {
            $chave = ($p->uf_bruta ?? $p->uf_usina) . '|' . SigaParser::normalizar($p->nome_bruto);

            if (isset($mapa[$chave])) {
                $idsPorMunicipio[$mapa[$chave]][] = $p->id;
            }
        }

        $resolvidos = 0;

        foreach ($idsPorMunicipio as $municipioId => $ids) {
            foreach (array_chunk($ids, 500) as $parte) {
                $resolvidos += DB::table('usina_municipio')
                    ->whereIn('id', $parte)
                    ->update(['municipio_id' => $municipioId, 'updated_at' => now()]);
            }
        }

        return $resolvidos;
    }
}
