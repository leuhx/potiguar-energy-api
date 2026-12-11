<?php

namespace Tests\Feature;

use App\Models\Importacao;
use App\Models\Usina;
use App\Models\UsinaSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsinasMapaHistoricoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_retorna_apenas_usinas_com_coordenadas_validas_no_mapa(): void
    {
        $this->criarUsina('EOL.RN.000001', 'Usina com localização', -5.5, -36.5);
        $this->criarUsina('EOL.RN.000002', 'Usina sem localização', null, null);

        $this->getJson('/api/v1/indicadores/mapa?uf=RN')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ceg', 'EOL.RN.000001')
            ->assertJsonPath('data.0.latitude', -5.5)
            ->assertJsonPath('data.0.longitude', -36.5)
            ->assertJsonPath('meta.unidade_potencia', 'kW')
            ->assertJsonPath('meta.quantidade_usinas', 1);
    }

    public function test_retorna_historico_de_alteracoes_por_ceg(): void
    {
        $usina = $this->criarUsina('EOL.RN.000001', 'Usina histórica', -5.5, -36.5);
        $primeiraImportacao = $this->criarImportacao('2026-01-01');
        $segundaImportacao = $this->criarImportacao('2026-02-01');

        $this->criarSnapshot($usina, $primeiraImportacao, 'Operação', 1000);
        $this->criarSnapshot($usina, $segundaImportacao, 'Operação', 1500);

        $this->getJson('/api/v1/usinas/EOL.RN.000001/historico')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.potencia_outorgada_kw', 1500)
            ->assertJsonPath('data.0.importacao.data_geracao_dataset', '2026-02-01')
            ->assertJsonPath('data.1.potencia_outorgada_kw', 1000)
            ->assertJsonPath('data.1.importacao.data_geracao_dataset', '2026-01-01')
            ->assertJsonPath('meta.tipo', 'eventos_de_alteracao');
    }

    public function test_retorna_404_no_historico_para_ceg_inexistente(): void
    {
        $this->getJson('/api/v1/usinas/NAO.EXISTE/historico')->assertNotFound();
    }

    private function criarUsina(string $ceg, string $nome, ?float $latitude, ?float $longitude): Usina
    {
        return Usina::create([
            'ceg' => $ceg,
            'nome' => $nome,
            'uf' => 'RN',
            'tipo_geracao' => 'EOL',
            'fase' => 'Operação',
            'potencia_outorgada_kw' => 1000,
            'potencia_fiscalizada_kw' => 800,
            'garantia_fisica_kw' => 700,
            'latitude' => $latitude,
            'longitude' => $longitude,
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

    private function criarSnapshot(Usina $usina, Importacao $importacao, string $fase, float $potencia): UsinaSnapshot
    {
        return UsinaSnapshot::create([
            'usina_id' => $usina->id,
            'importacao_id' => $importacao->id,
            'fase' => $fase,
            'potencia_outorgada_kw' => $potencia,
            'potencia_fiscalizada_kw' => $potencia * 0.8,
            'garantia_fisica_kw' => $potencia * 0.7,
            'data_entrada_operacao' => '2020-01-01',
        ]);
    }
}
