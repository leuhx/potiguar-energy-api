<?php

namespace Tests\Feature;

use App\Models\Municipio;
use App\Models\Usina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UsinasApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_usinas_com_paginacao_filtros_e_municipios(): void
    {
        $municipio = Municipio::create([
            'codigo_ibge' => '2400109',
            'nome' => 'Acari',
            'nome_normalizado' => 'acari',
            'uf' => 'RN',
        ]);

        $usina = $this->criarUsina('UTE.RN.000001', 'Usina Solar', 'RN', 'UFV');
        $usina->municipios()->attach($municipio->id, [
            'nome_bruto' => 'Acari',
            'uf_bruta' => 'RN',
        ]);
        $this->criarUsina('EOL.PB.000002', 'Parque Eólico', 'PB', 'EOL');

        $this->getJson('/api/v1/usinas?uf=rn&tipo_geracao=UFV&municipio_id='.$municipio->id.'&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.ceg', 'UTE.RN.000001')
            ->assertJsonPath('data.0.potencia_outorgada_kw', 1250.5)
            ->assertJsonPath('data.0.municipios.0.codigo_ibge', '2400109')
            ->assertJsonPath('data.0.municipios.0.nome_bruto', 'Acari')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_exibe_usina_por_ceg_e_retorna_404_para_ceg_inexistente(): void
    {
        $this->criarUsina('UTE.RN.000001', 'Usina Solar', 'RN', 'UFV');

        $this->getJson('/api/v1/usinas/UTE.RN.000001')
            ->assertOk()
            ->assertJsonPath('data.ceg', 'UTE.RN.000001')
            ->assertJsonPath('data.nome', 'Usina Solar')
            ->assertJsonPath('data.municipios', []);

        $this->getJson('/api/v1/usinas/NAO.EXISTE')
            ->assertNotFound();
    }

    public function test_rejeita_filtros_invalidos(): void
    {
        $this->getJson('/api/v1/usinas?uf=RNN&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['uf', 'per_page']);
    }

    private function criarUsina(string $ceg, string $nome, string $uf, string $tipo): Usina
    {
        return Usina::create([
            'ceg' => $ceg,
            'nome' => $nome,
            'uf' => $uf,
            'tipo_geracao' => $tipo,
            'potencia_outorgada_kw' => 1250.5,
        ]);
    }
}
