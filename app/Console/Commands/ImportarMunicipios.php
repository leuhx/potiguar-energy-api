<?php

namespace App\Console\Commands;

use App\Services\Ibge\MunicipiosImportador;
use Illuminate\Console\Command;
use Throwable;

class ImportarMunicipios extends Command
{
    protected $signature = 'municipios:importar
        {--uf=RN : UF a carregar}
        {--sem-vincular : Não tenta vincular usinas já importadas sem município}';

    protected $description = 'Carrega os municípios de uma UF a partir da API do IBGE e vincula as usinas que ficaram sem município';

    public function handle(MunicipiosImportador $importador): int
    {
        $uf = strtoupper((string) $this->option('uf'));

        try {
            $resultado = $importador->executar($uf, !$this->option('sem-vincular'));
        } catch (Throwable $e) {
            $this->error('Importação de municípios falhou: ' . $e->getMessage());

            return self::FAILURE;
        }

        if ($uf === 'RN' && $resultado['municipios'] !== 167) {
            $this->warn("O IBGE devolveu {$resultado['municipios']} municípios; o RN tem 167. Confira a resposta da API.");
        }

        $this->table(
            ['Municípios gravados', 'Vínculos resolvidos', 'Vínculos ainda sem município'],
            [[$resultado['municipios'], $resultado['vinculados'], $resultado['sem_vinculo']]]
        );

        $pendentes = $importador->semVinculo();

        if ($pendentes !== []) {
            $this->warn('Nomes do SIGA que não casaram com o IBGE (podem ter grafia diferente):');
            $this->table(['Nome no SIGA', 'UF'], array_map(fn ($p) => [$p['nome'], $p['uf']], $pendentes));
        }

        return self::SUCCESS;
    }
}
