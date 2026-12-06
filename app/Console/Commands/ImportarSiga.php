<?php

namespace App\Console\Commands;

use App\Models\Municipio;
use App\Services\Siga\SigaImportador;
use Illuminate\Console\Command;
use Throwable;

class ImportarSiga extends Command
{
    protected $signature = 'siga:importar
        {--uf=RN : UF a importar}
        {--page-size= : Registros por requisição à API}
        {--max= : Para testes: importa no máximo N registros}
        {--force : Importa mesmo que o dataset desta data já tenha sido importado}';

    protected $description = 'Importa as usinas do SIGA (ANEEL) para o banco';

    public function handle(SigaImportador $importador): int
    {
        if (Municipio::query()->doesntExist()) {
            $this->warn('A tabela municipios está vazia: as usinas serão importadas, mas sem vínculo com municípios do IBGE.');
        }

        try {
            $importacao = $importador->executar(
                uf: (string) $this->option('uf'),
                pageSize: $this->option('page-size') !== null ? (int) $this->option('page-size') : null,
                max: $this->option('max') !== null ? (int) $this->option('max') : null,
                force: (bool) $this->option('force'),
                aoAvancar: fn (int $lidos, ?int $total) => $this->line(sprintf('  %d/%s registros lidos', $lidos, $total ?? '?')),
            );
        } catch (Throwable $e) {
            $this->error('Importação falhou: ' . $e->getMessage());

            return self::FAILURE;
        }

        if ($importacao === null) {
            $this->info('O dataset desta data já foi importado. Use --force para reimportar.');

            return self::SUCCESS;
        }

        $this->table(
            ['Lidos', 'Criados', 'Atualizados', 'Ignorados'],
            [[$importacao->total_lido, $importacao->total_criado, $importacao->total_atualizado, $importacao->total_ignorado]]
        );
        $this->info('Importação concluída (id ' . $importacao->id . ').');

        return self::SUCCESS;
    }
}
