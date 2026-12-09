<?php

namespace Tests\Feature;

use App\Models\Municipio;
use App\Models\Usina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MunicipioApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_lista_municipios_com_filtros_e_paginacao(): void
    {
        $this->criarMunicipio('2400109', 'Acari', 'RN');
        $this->criarMunicipio('2500106', 'Água Branca', 'PB');

        $this->getJson('/api/v1/municipios?uf=rn&search=aca&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.codigo_ibge', '2400109')
            ->assertJsonPath('data.0.nome', 'Acari')
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_lista_usinas_vinculadas_a_municipio_por_codigo_ibge(): void
    {
        $municipio = $this->criarMunicipio('2400109', 'Acari', 'RN');
        $usina = $this->criarUsina('EOL.RN.000001', 'Parque Eólico');
        $usina->municipios()->attach($municipio->id, [
            'nome_bruto' => 'Acari',
            'uf_bruta' => 'RN',
        ]);

        $this->getJson('/api/v1/municipios/2400109/usinas')
            ->assertOk()
            ->assertJsonPath('data.0.ceg', 'EOL.RN.000001')
            ->assertJsonPath('data.0.municipios.0.codigo_ibge', '2400109')
            ->assertJsonPath('data.0.municipios.0.nome_bruto', 'Acari')
            ->assertJsonPath('meta.total', 1);
    }

    public function test_retorna_indicadores_das_usinas_vinculadas_ao_municipio(): void
    {
        $municipio = $this->criarMunicipio('2400109', 'Acari', 'RN');
        $usina = $this->criarUsina('EOL.RN.000001', 'Parque Eólico');
        $usina->municipios()->attach($municipio->id, [
            'nome_bruto' => 'Acari',
            'uf_bruta' => 'RN',
        ]);
        $this->criarUsina('UTE.RN.000002', 'Usina sem vínculo');

        $this->getJson('/api/v1/municipios/2400109/indicadores')
            ->assertOk()
            ->assertJsonPath('data.quantidade_usinas', 1)
            ->assertJsonPath('data.potencia_outorgada_kw', 1000)
            ->assertJsonPath('data.potencia_fiscalizada_kw', 800)
            ->assertJsonPath('data.garantia_fisica_kw', 700)
            ->assertJsonPath('meta.unidade_potencia', 'kW')
            ->assertJsonPath('meta.municipio.codigo_ibge', '2400109')
            ->assertJsonPath('meta.municipio.nome', 'Acari');
    }

    public function test_retorna_404_quando_codigo_ibge_nao_existe(): void
    {
        $this->getJson('/api/v1/municipios/9999999/usinas')->assertNotFound();
        $this->getJson('/api/v1/municipios/9999999/indicadores')->assertNotFound();
    }

    public function test_rejeita_filtros_invalidos_na_listagem_de_municipios(): void
    {
        $this->getJson('/api/v1/municipios?uf=RNN&per_page=101')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['uf', 'per_page']);
    }

    private function criarMunicipio(string $codigo, string $nome, string $uf): Municipio
    {
        return Municipio::create([
            'codigo_ibge' => $codigo,
            'nome' => $nome,
            'nome_normalizado' => strtolower($nome),
            'uf' => $uf,
        ]);
    }

    private function criarUsina(string $ceg, string $nome): Usina
    {
        return Usina::create([
            'ceg' => $ceg,
            'nome' => $nome,
            'uf' => 'RN',
            'tipo_geracao' => 'EOL',
            'potencia_outorgada_kw' => 1000,
            'potencia_fiscalizada_kw' => 800,
            'garantia_fisica_kw' => 700,
        ]);
    }
}
