<?php

namespace Tests\Feature;

use App\Models\Municipio;
use App\Models\Usina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndicadoresApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_resumo_agrega_quantidades_e_potencias_com_filtros(): void
    {
        $this->criarUsina('UTE.RN.000001', 'Usina A', 'RN', 'UTE', 1000, 800, 700);
        $this->criarUsina('EOL.RN.000002', 'Usina B', 'RN', 'EOL', 2000, 1500, 1200);
        $this->criarUsina('UFV.PB.000003', 'Usina C', 'PB', 'UFV', 3000, 2500, 2100);

        $this->getJson('/api/v1/indicadores/resumo?uf=rn')
            ->assertOk()
            ->assertJsonPath('data.quantidade_usinas', 2)
            ->assertJsonPath('data.usinas_com_potencia_outorgada', 2)
            ->assertJsonPath('data.potencia_outorgada_kw', 3000)
            ->assertJsonPath('data.potencia_fiscalizada_kw', 2300)
            ->assertJsonPath('data.garantia_fisica_kw', 1900)
            ->assertJsonPath('meta.unidade_potencia', 'kW')
            ->assertJsonPath('meta.filtros.uf', 'rn');
    }

    public function test_agrupa_capacidade_por_tipo_de_geracao(): void
    {
        $this->criarUsina('UTE.RN.000001', 'Usina A', 'RN', 'UTE', 1000, 800, 700);
        $this->criarUsina('UTE.RN.000002', 'Usina B', 'RN', 'UTE', 500, 400, 300);
        $this->criarUsina('EOL.RN.000003', 'Usina C', 'RN', 'EOL', 2000, 1500, 1200);

        $this->getJson('/api/v1/indicadores/capacidade?agrupar_por=tipo_geracao&uf=RN')
            ->assertOk()
            ->assertJsonPath('data.0.grupo', 'EOL')
            ->assertJsonPath('data.0.quantidade_usinas', 1)
            ->assertJsonPath('data.0.potencia_fiscalizada_kw', 1500)
            ->assertJsonPath('data.1.grupo', 'UTE')
            ->assertJsonPath('data.1.quantidade_usinas', 2)
            ->assertJsonPath('data.1.potencia_outorgada_kw', 1500)
            ->assertJsonPath('meta.agrupar_por', 'tipo_geracao')
            ->assertJsonPath('meta.unidade_potencia', 'kW');
    }

    public function test_agrupa_por_municipio_sem_esconder_vinculos_ausentes(): void
    {
        $primeiroMunicipio = $this->criarMunicipio('2400109', 'Acari');
        $segundoMunicipio = $this->criarMunicipio('2400208', 'Açu');
        $usina = $this->criarUsina('EOL.RN.000001', 'Parque Eólico', 'RN', 'EOL', 1000, 800, 700);
        $usina->municipios()->attach([
            $primeiroMunicipio->id => ['nome_bruto' => 'Acari', 'uf_bruta' => 'RN'],
            $segundoMunicipio->id => ['nome_bruto' => 'Açu', 'uf_bruta' => 'RN'],
        ]);
        $this->criarUsina('UFV.RN.000002', 'Usina sem vínculo', 'RN', 'UFV', 500, 400, 300);

        $this->getJson('/api/v1/indicadores/capacidade?agrupar_por=municipio&uf=RN')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment([
                'grupo' => ['codigo_ibge' => '2400109', 'nome' => 'Acari', 'uf' => 'RN'],
                'quantidade_usinas' => 1,
                'potencia_outorgada_kw' => 1000,
            ])
            ->assertJsonFragment([
                'grupo' => ['codigo_ibge' => '2400208', 'nome' => 'Açu', 'uf' => 'RN'],
                'quantidade_usinas' => 1,
                'potencia_outorgada_kw' => 1000,
            ])
            ->assertJsonFragment([
                'grupo' => null,
                'quantidade_usinas' => 1,
                'potencia_outorgada_kw' => 500,
            ])
            ->assertJsonPath('meta.observacao', 'Usinas vinculadas a mais de um município têm a potência integral contabilizada em cada município; os totais municipais não devem ser somados entre si.');
    }

    public function test_rejeita_dimensao_de_agrupamento_ausente_ou_invalida(): void
    {
        $this->getJson('/api/v1/indicadores/capacidade')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['agrupar_por']);

        $this->getJson('/api/v1/indicadores/capacidade?agrupar_por=ceg')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['agrupar_por']);
    }

    private function criarUsina(
        string $ceg,
        string $nome,
        string $uf,
        string $tipo,
        float $outorgada,
        float $fiscalizada,
        float $garantia,
    ): Usina {
        return Usina::create([
            'ceg' => $ceg,
            'nome' => $nome,
            'uf' => $uf,
            'tipo_geracao' => $tipo,
            'potencia_outorgada_kw' => $outorgada,
            'potencia_fiscalizada_kw' => $fiscalizada,
            'garantia_fisica_kw' => $garantia,
        ]);
    }

    private function criarMunicipio(string $codigo, string $nome): Municipio
    {
        return Municipio::create([
            'codigo_ibge' => $codigo,
            'nome' => $nome,
            'nome_normalizado' => strtolower($nome),
            'uf' => 'RN',
        ]);
    }
}
