<?php

namespace Tests\Feature;

use App\Models\Importacao;
use App\Models\Municipio;
use App\Models\Usina;
use App\Models\UsinaSnapshot;
use App\Support\Siga\SigaParser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImportarSigaTest extends TestCase
{
    use RefreshDatabase;

    private function fakeApi(): void
    {
        $registros = array_map(
            fn (array $linha) => array_combine(SigaParser::FIELDS, $linha),
            require base_path('tests/Fixtures/siga_amostra_rn.php')
        );

        Http::fake([
            'dadosabertos.aneel.gov.br/*' => Http::response([
                'success' => true,
                'result' => ['records' => $registros, 'total' => count($registros)],
            ]),
        ]);
    }

    public function test_importa_usinas_vinculos_e_historico(): void
    {
        $this->fakeApi();
        // Código fictício, só para o teste.
        Municipio::create(['codigo_ibge' => '9900001', 'nome' => 'Guamaré', 'nome_normalizado' => 'guamare', 'uf' => 'RN']);

        $this->artisan('siga:importar', ['--uf' => 'RN'])->assertExitCode(0);

        $this->assertSame(3, Usina::count());

        $importacao = Importacao::first();
        $this->assertSame('concluida', $importacao->status);
        $this->assertSame('2026-12-06', $importacao->data_geracao_dataset->toDateString());
        $this->assertSame([3, 3, 0, 0], [
            $importacao->total_lido, $importacao->total_criado,
            $importacao->total_atualizado, $importacao->total_ignorado,
        ]);

        $this->assertSame(3, DB::table('usina_municipio')->count());
        $this->assertSame(1, DB::table('usina_municipio')->whereNotNull('municipio_id')->count());

        $macau = Usina::where('ceg', 'EOL.CV.RN.028787-3.1')->first();
        $this->assertSame(['data_entrada_operacao_invalida'], $macau->avisos);
        $this->assertNull($macau->data_entrada_operacao);

        $this->assertSame(3, UsinaSnapshot::count());
    }

    public function test_segunda_execucao_do_mesmo_dataset_nao_reimporta(): void
    {
        $this->fakeApi();

        $this->artisan('siga:importar')->assertExitCode(0);
        $this->artisan('siga:importar')->assertExitCode(0);

        $this->assertSame(1, Importacao::count());
    }

    public function test_force_atualiza_sem_criar_historico_repetido(): void
    {
        $this->fakeApi();

        $this->artisan('siga:importar')->assertExitCode(0);
        $this->artisan('siga:importar', ['--force' => true])->assertExitCode(0);

        $this->assertSame(3, Usina::count());
        $this->assertSame(2, Importacao::count());

        $segunda = Importacao::orderByDesc('id')->first();
        $this->assertSame([0, 3], [$segunda->total_criado, $segunda->total_atualizado]);

        // Nada mudou entre as execuções, então não há novos snapshots.
        $this->assertSame(3, UsinaSnapshot::count());
    }

    public function test_erro_da_api_retorna_falha_sem_criar_importacao(): void
    {
        Http::fake([
            'dadosabertos.aneel.gov.br/*' => Http::response(['success' => false, 'error' => ['message' => 'indisponível']]),
        ]);

        $this->artisan('siga:importar')->assertExitCode(1);

        $this->assertSame(0, Importacao::count());
    }
}
