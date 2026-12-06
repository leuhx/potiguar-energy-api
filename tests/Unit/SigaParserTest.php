<?php

namespace Tests\Unit;

use App\Support\Siga\SigaParser;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SigaParserTest extends TestCase
{
    // Linhas reais do SIGA (RN), no formato de lista do CKAN.
    private const VALE_DO_ACU = [879, '2026-12-06', 'Vale do Açú (Antiga Jesus Soares Pereira)', '028225', 'UTE.GN.RN.028225-1.1', 'RN', 'UTE', 'Operação', 'Fóssil', 'Gás natural', 'Autorização', 'Gás Natural', '2008-09-10', '110000,00', '110000', '181300,00', 'Sim', '-5,38250000', '-36,81861111', '2001-07-10', '2031-07-10', '100% para PETRÓLEO BRASILEIRO S.A. PETROBRAS (PIE)', null, 'Alto do Rodrigues - RN'];

    private const MACAU = [1120, '2026-12-06', 'Macau', '028787', 'EOL.CV.RN.028787-3.1', 'RN', 'EOL', 'Operação', 'Eólica', 'Cinética do vento', 'Registro', 'Cinética do vento', '1900-01-03', '1800,00', '1800', ',00', 'Não', '-5,08831181', '-36,55776204', null, null, '100% para PETRÓLEO BRASILEIRO S.A. PETROBRAS (REG)', null, 'Macau - RN'];

    private const ALEGRIA_II = [955, '2026-12-06', 'Alegria II', '028443', 'EOL.CV.RN.028443-2.1', 'RN', 'EOL', 'Operação', 'Eólica', 'Cinética do vento', 'Autorização', 'Cinética do vento', '2011-12-30', '100650,00', '100650', '29130,00', 'Não', '-5,12430556', '-36,38330556', '2001-12-27', '2031-12-27', '100% para NEW ENERGY OPTIONS GERACAO DE ENERGIA S.A (PIE)', null, 'Guamaré - RN'];

    public function test_decimal_aceita_os_formatos_observados(): void
    {
        $this->assertSame(110000.0, SigaParser::decimal('110000,00'));
        $this->assertSame(110000.0, SigaParser::decimal('110000'));
        $this->assertSame(0.0, SigaParser::decimal(',00'));
        $this->assertSame(-5.3825, SigaParser::decimal('-5,38250000'));
        $this->assertSame(1800.0, SigaParser::decimal('1.800,00'));
        $this->assertNull(SigaParser::decimal(null));
        $this->assertNull(SigaParser::decimal(''));
        $this->assertNull(SigaParser::decimal('abc'));
    }

    public function test_boolean_sim_e_nao(): void
    {
        $this->assertTrue(SigaParser::boolean('Sim'));
        $this->assertFalse(SigaParser::boolean('Não'));
        $this->assertNull(SigaParser::boolean(null));
        $this->assertNull(SigaParser::boolean('talvez'));
    }

    public function test_data_ausente_ou_marcador_vira_null(): void
    {
        $this->assertSame('2008-09-10', SigaParser::date('2008-09-10'));
        $this->assertNull(SigaParser::date('1900-01-03'));
        $this->assertNull(SigaParser::date(null));
        $this->assertNull(SigaParser::date('2008-13-40'));
        $this->assertTrue(SigaParser::isSentinelDate('1900-01-03'));
        $this->assertFalse(SigaParser::isSentinelDate('1976-01-01'));
    }

    public function test_municipios(): void
    {
        $this->assertSame(
            [['nome' => 'Alto do Rodrigues', 'uf' => 'RN', 'nome_normalizado' => 'alto do rodrigues']],
            SigaParser::municipios('Alto do Rodrigues - RN')
        );
        $this->assertSame('guamare', SigaParser::normalizar('Guamaré'));
        $this->assertSame([], SigaParser::municipios(null));
    }

    public function test_vale_do_acu_gera_aviso_de_garantia_fisica(): void
    {
        $r = SigaParser::fromList(self::VALE_DO_ACU);
        $u = $r['usina'];

        $this->assertSame('2026-12-06', $r['data_geracao_dataset']);
        $this->assertSame('UTE.GN.RN.028225-1.1', $u['ceg']);
        $this->assertSame('028225', $u['nucleo_ceg']); // preserva o zero à esquerda
        $this->assertSame('RN', $u['uf']);
        $this->assertSame(110000.0, $u['potencia_outorgada_kw']);
        $this->assertSame(181300.0, $u['garantia_fisica_kw']);
        $this->assertTrue($u['geracao_qualificada']);
        $this->assertSame(-5.3825, $u['latitude']);
        $this->assertSame('2008-09-10', $u['data_entrada_operacao']);
        $this->assertSame(['garantia_fisica_maior_que_potencia_outorgada'], $u['avisos']);
        $this->assertSame('Alto do Rodrigues', $r['municipios'][0]['nome']);
    }

    public function test_macau_tem_data_invalida_e_vigencia_nula(): void
    {
        $u = SigaParser::fromList(self::MACAU)['usina'];

        $this->assertNull($u['data_entrada_operacao']);
        $this->assertNull($u['vigencia_inicio']);
        $this->assertNull($u['vigencia_fim']);
        $this->assertSame(0.0, $u['garantia_fisica_kw']);
        $this->assertFalse($u['geracao_qualificada']);
        $this->assertSame(['data_entrada_operacao_invalida'], $u['avisos']);
    }

    public function test_alegria_ii_nao_gera_avisos(): void
    {
        $r = SigaParser::fromList(self::ALEGRIA_II);

        $this->assertNull($r['usina']['avisos']);
        $this->assertNull($r['usina']['sub_bacia']);
        $this->assertSame('Guamaré', $r['municipios'][0]['nome']);
    }

    public function test_linha_com_numero_errado_de_colunas_falha(): void
    {
        $this->expectException(InvalidArgumentException::class);
        SigaParser::fromList([1, 2, 3]);
    }
}
