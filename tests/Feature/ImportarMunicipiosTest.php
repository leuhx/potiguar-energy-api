<?php

namespace Tests\Feature;

use App\Models\Municipio;
use App\Support\Siga\SigaParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportarMunicipiosTest extends TestCase
{
    use RefreshDatabase;

    /** Códigos fictícios, só para o teste. */
    private function ibge(array $nomes = ['Alto do Rodrigues' => 9900001, 'Guamaré' => 9900002, 'Macau' => 9900003]): array
    {
        $lista = [];
        foreach ($nomes as $nome => $id) {
            $lista[] = ['id' => $id, 'nome' => $nome];
        }

        return $lista;
    }

    private function fakeApis(array $ibge): void
    {
        $siga = array_map(
            fn (array $linha) => array_combine(SigaParser::FIELDS, $linha),
            require base_path('tests/Fixtures/siga_amostra_rn.php')
        );

        Http::fake([
            'dadosabertos.aneel.gov.br/*' => Http::response([
                'success' => true,
                'result' => ['records' => $siga, 'total' => count($siga)],
            ]),
            'servicodados.ibge.gov.br/*' => Http::response($ibge),
        ]);
    }

    private function vinculosSemMunicipio(): int
    {
        return DB::table('usina_municipio')->whereNull('municipio_id')->count();
    }

    public function test_carrega_municipios_e_vincula_usinas_importadas_antes(): void
    {
        $this->fakeApis($this->ibge());

        $this->artisan('siga:importar')->assertExitCode(0);
        $this->assertSame(3, $this->vinculosSemMunicipio());

        $this->artisan('municipios:importar', ['--uf' => 'RN'])->assertExitCode(0);

        $this->assertSame(3, Municipio::count());
        $this->assertSame(0, $this->vinculosSemMunicipio());

        $guamare = Municipio::where('nome', 'Guamaré')->first();
        $this->assertSame('9900002', $guamare->codigo_ibge);
        $this->assertSame('guamare', $guamare->nome_normalizado);
        $this->assertSame('RN', $guamare->uf);
    }

    public function test_executar_duas_vezes_nao_duplica_municipios(): void
    {
        $this->fakeApis($this->ibge());

        $this->artisan('municipios:importar')->assertExitCode(0);
        $this->artisan('municipios:importar')->assertExitCode(0);

        $this->assertSame(3, Municipio::count());
    }

    public function test_nomes_que_nao_casam_continuam_sem_municipio(): void
    {
        $this->fakeApis($this->ibge(['Guamaré' => 9900002]));

        $this->artisan('siga:importar')->assertExitCode(0);
        $this->artisan('municipios:importar')->assertExitCode(0);

        $this->assertSame(2, $this->vinculosSemMunicipio());
    }

    public function test_sem_vincular_so_carrega_os_municipios(): void
    {
        $this->fakeApis($this->ibge());

        $this->artisan('siga:importar')->assertExitCode(0);
        $this->artisan('municipios:importar', ['--sem-vincular' => true])->assertExitCode(0);

        $this->assertSame(3, Municipio::count());
        $this->assertSame(3, $this->vinculosSemMunicipio());
    }

    public function test_resposta_vazia_do_ibge_retorna_falha(): void
    {
        $this->fakeApis([]);

        $this->artisan('municipios:importar')->assertExitCode(1);

        $this->assertSame(0, Municipio::count());
    }
}
