<?php

namespace App\Support\Siga;

use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Converte um registro do SIGA (ANEEL), em que todos os campos vêm como texto,
 * para valores tipados prontos para a tabela `usinas`.
 *
 * Formatos observados nas amostras do RN:
 *  - decimais com vírgula e zeros ("110000,00"), às vezes sem vírgula ("110000")
 *    e às vezes sem parte inteira (",00");
 *  - booleano como "Sim" / "Não";
 *  - datas ISO (AAAA-MM-DD), podendo ser nulas, e o marcador "1900-01-03" no lugar de data ausente;
 *  - coordenadas com vírgula decimal ("-5,38250000");
 *  - município no formato "Nome - UF" (separador de vários municípios ainda não confirmado).
 */
final class SigaParser
{
    /** Ordem das colunas na resposta em formato de lista (records_format=lists). */
    public const FIELDS = [
        '_id',
        'DatGeracaoConjuntoDados',
        'NomEmpreendimento',
        'IdeNucleoCEG',
        'CodCEG',
        'SigUFPrincipal',
        'SigTipoGeracao',
        'DscFaseUsina',
        'DscOrigemCombustivel',
        'DscFonteCombustivel',
        'DscTipoOutorga',
        'NomFonteCombustivel',
        'DatEntradaOperacao',
        'MdaPotenciaOutorgadaKw',
        'MdaPotenciaFiscalizadaKw',
        'MdaGarantiaFisicaKw',
        'IdcGeracaoQualificada',
        'NumCoordNEmpreendimento',
        'NumCoordEEmpreendimento',
        'DatInicioVigencia',
        'DatFimVigencia',
        'DscPropriRegimePariticipacao', // sic: erro de digitação do dataset
        'DscSubBacia',
        'DscMuninicpios',               // sic: erro de digitação do dataset
    ];

    // Caixa aproximada do RN, com folga, só para sinalizar coordenadas claramente erradas.
    private const RN_LAT = [-6.99, -4.82];
    private const RN_LON = [-38.60, -34.95];

    /** Para respostas do CKAN em formato de lista (cada linha é um array posicional). */
    public static function fromList(array $row): array
    {
        if (count($row) !== count(self::FIELDS)) {
            throw new InvalidArgumentException(sprintf(
                'Linha com %d colunas; esperado %d.',
                count($row),
                count(self::FIELDS)
            ));
        }

        return self::fromRecord(array_combine(self::FIELDS, array_values($row)));
    }

    /**
     * Para registros com chaves (nome do campo => valor).
     *
     * Retorna:
     *  - usina: colunas da tabela `usinas` (se `ceg` for null, a linha deve ser ignorada);
     *  - municipios: lista de ['nome', 'uf', 'nome_normalizado'];
     *  - data_geracao_dataset: data para a tabela `importacoes`.
     */
    public static function fromRecord(array $r): array
    {
        $uf = self::text($r['SigUFPrincipal'] ?? null);
        $uf = $uf !== null ? strtoupper($uf) : null;

        $outorgada = self::decimal($r['MdaPotenciaOutorgadaKw'] ?? null);
        $fiscalizada = self::decimal($r['MdaPotenciaFiscalizadaKw'] ?? null);
        $garantia = self::decimal($r['MdaGarantiaFisicaKw'] ?? null);

        $latRaw = self::text($r['NumCoordNEmpreendimento'] ?? null);
        $lonRaw = self::text($r['NumCoordEEmpreendimento'] ?? null);
        $lat = self::decimal($latRaw);
        $lon = self::decimal($lonRaw);

        $vigenciaInicio = self::date($r['DatInicioVigencia'] ?? null);
        $vigenciaFim = self::date($r['DatFimVigencia'] ?? null);

        $avisos = [];

        if (self::isSentinelDate($r['DatEntradaOperacao'] ?? null)) {
            $avisos[] = 'data_entrada_operacao_invalida';
        }
        if ($garantia !== null && $outorgada !== null && $garantia > $outorgada) {
            $avisos[] = 'garantia_fisica_maior_que_potencia_outorgada';
        }
        if ($fiscalizada !== null && $outorgada !== null && $fiscalizada > $outorgada) {
            $avisos[] = 'potencia_fiscalizada_maior_que_outorgada';
        }
        if ($vigenciaInicio !== null && $vigenciaFim !== null && $vigenciaFim < $vigenciaInicio) {
            $avisos[] = 'vigencia_invertida';
        }

        if (($latRaw !== null || $lonRaw !== null)
            && ($lat === null || $lon === null || abs($lat) > 90 || abs($lon) > 180)) {
            $avisos[] = 'coordenada_invalida';
            $lat = null;
            $lon = null;
        } elseif ($lat !== null && $lon !== null && $uf === 'RN' && !self::dentroDoRn($lat, $lon)) {
            $avisos[] = 'coordenada_fora_do_rn';
        }

        return [
            'data_geracao_dataset' => self::date($r['DatGeracaoConjuntoDados'] ?? null),
            'usina' => [
                'ceg' => self::text($r['CodCEG'] ?? null),
                'nucleo_ceg' => self::text($r['IdeNucleoCEG'] ?? null),
                'nome' => self::text($r['NomEmpreendimento'] ?? null) ?? '(sem nome)',
                'uf' => $uf,
                'tipo_geracao' => self::text($r['SigTipoGeracao'] ?? null),
                'fase' => self::text($r['DscFaseUsina'] ?? null),
                'origem_combustivel' => self::text($r['DscOrigemCombustivel'] ?? null),
                'fonte_combustivel' => self::text($r['DscFonteCombustivel'] ?? null),
                'nome_fonte_combustivel' => self::text($r['NomFonteCombustivel'] ?? null),
                'tipo_outorga' => self::text($r['DscTipoOutorga'] ?? null),
                'geracao_qualificada' => self::boolean($r['IdcGeracaoQualificada'] ?? null),
                'regime_participacao' => self::text($r['DscPropriRegimePariticipacao'] ?? null),
                'sub_bacia' => self::text($r['DscSubBacia'] ?? null),
                'data_entrada_operacao' => self::date($r['DatEntradaOperacao'] ?? null),
                'vigencia_inicio' => $vigenciaInicio,
                'vigencia_fim' => $vigenciaFim,
                'potencia_outorgada_kw' => $outorgada,
                'potencia_fiscalizada_kw' => $fiscalizada,
                'garantia_fisica_kw' => $garantia,
                'latitude' => $lat,
                'longitude' => $lon,
                'municipios_raw' => self::text($r['DscMuninicpios'] ?? null),
                'avisos' => $avisos === [] ? null : $avisos,
            ],
            'municipios' => self::municipios($r['DscMuninicpios'] ?? null),
        ];
    }

    public static function text(mixed $v): ?string
    {
        if ($v === null || !is_scalar($v)) {
            return null;
        }
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }

    /**
     * "110000,00" => 110000.0 | "110000" => 110000.0 | ",00" => 0.0 | "-5,38250000" => -5.3825
     * "1.800,00" => 1800.0 (ponto como milhar só é removido quando há vírgula).
     */
    public static function decimal(mixed $v): ?float
    {
        $v = self::text($v);
        if ($v === null) {
            return null;
        }

        $v = str_replace(["\u{00A0}", ' '], '', $v);

        if (str_contains($v, ',')) {
            $v = str_replace('.', '', $v);
            $v = str_replace(',', '.', $v);
        }
        if (str_starts_with($v, '.')) {
            $v = '0' . $v;
        } elseif (str_starts_with($v, '-.')) {
            $v = '-0' . substr($v, 1);
        }

        return is_numeric($v) ? (float) $v : null;
    }

    /** Aceita AAAA-MM-DD (com ou sem hora). Datas inválidas ou do marcador de ausência viram null. */
    public static function date(mixed $v): ?string
    {
        $v = self::text($v);
        if ($v === null || !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $v, $m)) {
            return null;
        }

        [$ano, $mes, $dia] = [(int) $m[1], (int) $m[2], (int) $m[3]];

        if (!checkdate($mes, $dia, $ano) || $ano <= 1900) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
    }

    /** Detecta o marcador de "sem data" visto nas amostras (ex.: "1900-01-03"). */
    public static function isSentinelDate(mixed $v): bool
    {
        $v = self::text($v);

        return $v !== null
            && preg_match('/^(\d{4})-\d{2}-\d{2}/', $v, $m) === 1
            && (int) $m[1] <= 1900;
    }

    public static function boolean(mixed $v): ?bool
    {
        $v = self::text($v);
        if ($v === null) {
            return null;
        }

        return match (Str::of($v)->ascii()->lower()->toString()) {
            'sim', 's', 'true', '1' => true,
            'nao', 'n', 'false', '0' => false,
            default => null,
        };
    }

    /** Sem acento, minúsculo e só letras/números: use o mesmo método ao carregar os nomes do IBGE. */
    public static function normalizar(string $nome): string
    {
        return Str::of($nome)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', ' ')
            ->trim()
            ->toString();
    }

    /**
     * "Guamaré - RN" => [['nome' => 'Guamaré', 'uf' => 'RN', 'nome_normalizado' => 'guamare']]
     *
     * Suposição a confirmar: vários municípios viriam separados por ";", "," ou "|".
     * Procure no dataset completo um registro com mais de um " - " para validar.
     */
    public static function municipios(mixed $raw): array
    {
        $raw = self::text($raw);
        if ($raw === null) {
            return [];
        }

        $resultado = [];

        foreach (preg_split('/\s*[;,|]\s*/u', $raw) ?: [] as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }

            if (preg_match('/^(.*?)\s+-\s+([A-Za-z]{2})$/u', $item, $m)) {
                $nome = trim($m[1]);
                $uf = strtoupper($m[2]);
            } else {
                $nome = $item;
                $uf = null;
            }

            $normalizado = self::normalizar($nome);
            $resultado[$normalizado . '|' . $uf] = [
                'nome' => $nome,
                'uf' => $uf,
                'nome_normalizado' => $normalizado,
            ];
        }

        return array_values($resultado);
    }

    private static function dentroDoRn(float $lat, float $lon): bool
    {
        return $lat >= self::RN_LAT[0] && $lat <= self::RN_LAT[1]
            && $lon >= self::RN_LON[0] && $lon <= self::RN_LON[1];
    }
}
