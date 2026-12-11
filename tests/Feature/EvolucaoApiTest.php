<?php

namespace Tests\Feature;

use App\Models\Importacao;
use App\Models\Usina;
use App\Models\UsinaSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvolucaoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_agrega_variacoes_de_potencia_por_data_de_importacao(): void
    {
        $usina = $this->criarUsina('EOL.RN.000001', 'Usina A');
        $primeiraImportacao = $this->criarImportacao('2026-01-01');
        $segundaImportacao = $this->criarImportacao('2026-02-01');
        $terceiraImportacao = $this->criarImportacao('2026-03-01');

        $this->criarSnapshot($usina, $primeiraImportacao, 1000);
        $this->criarSnapshot($usina, $segundaImportacao, 1500);
        $this->criarSnapshot($usina, $terceiraImportacao, 1200);

        $this->getJson('/api/v1/indicadores/evolucao?metrica=potencia_outorgada_kw')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.data_referencia', '2026-01-01')
            ->assertJsonPath('data.0.quantidade_alteracoes', 1)
            ->assertJsonPath('data.0.variacao_total_kw', 0)
            ->assertJsonPath('data.1.data_referencia', '2026-02-01')
            ->assertJsonPath('data.1.variacao_total_kw', 500)
            ->assertJsonPath('data.2.data_referencia', '2026-03-01')
            ->assertJsonPath('data.2.variacao_total_kw', -300)
            ->assertJsonPath('meta.metrica', 'potencia_outorgada_kw')
            ->assertJsonPath('meta.tipo', 'eventos_de_alteracao');
    }

    public function test_aplica_filtros_de_periodo_e_tipo_de_geracao(): void
    {
        $eolica = $this->criarUsina('EOL.RN.000001', 'Usina Eólica');
        $solar = $this->criarUsina('UFV.RN.000002', 'Usina Solar', 'UFV');
        $primeiraImportacao = $this->criarImportacao('2026-01-01');
        $segundaImportacao = $this->criarImportacao('2026-02-01');

        $this->criarSnapshot($eolica, $primeiraImportacao, 1000);
        $this->criarSnapshot($eolica, $segundaImportacao, 1500);
        $this->criarSnapshot($solar, $segundaImportacao, 3000);

        $this->getJson('/api/v1/indicadores/evolucao?metrica=potencia_fiscalizada_kw&de=2026-02-01&ate=2026-02-01&tipo_geracao=EOL')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.data_referencia', '2026-02-01')
            ->assertJsonPath('data.0.quantidade_alteracoes', 1)
            ->assertJsonPath('data.0.variacao_total_kw', 400);
    }

    public function test_rejeita_metrica_ausente_ou_invalida(): void
    {
        $this->getJson('/api/v1/indicadores/evolucao')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['metrica']);

        $this->getJson('/api/v1/indicadores/evolucao?metrica=quantidade_usinas')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['metrica']);
    }

    private function criarUsina(string $ceg, string $nome, string $tipo = 'EOL'): Usina
    {
        return Usina::create([
            'ceg' => $ceg,
            'nome' => $nome,
            'uf' => 'RN',
            'tipo_geracao' => $tipo,
            'fase' => 'Operação',
        ]);
    }

    private function criarImportacao(string $data): Importacao
    {
        return Importacao::create([
            'fonte' => 'siga',
            'data_geracao_dataset' => $data,
            'iniciada_em' => "{$data} 10:00:00",
            'finalizada_em' => "{$data} 10:05:00",
            'status' => 'concluida',
        ]);
    }

    private function criarSnapshot(Usina $usina, Importacao $importacao, float $potencia): UsinaSnapshot
    {
        return UsinaSnapshot::create([
            'usina_id' => $usina->id,
            'importacao_id' => $importacao->id,
            'fase' => 'Operação',
            'potencia_outorgada_kw' => $potencia,
            'potencia_fiscalizada_kw' => $potencia * 0.8,
            'garantia_fisica_kw' => $potencia * 0.7,
            'data_entrada_operacao' => '2020-01-01',
        ]);
    }
}
