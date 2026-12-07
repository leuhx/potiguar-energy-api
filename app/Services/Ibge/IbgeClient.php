<?php

namespace App\Services\Ibge;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class IbgeClient
{
    /**
     * Municípios de uma UF, ordenados por nome.
     *
     * @return array<int, array{codigo_ibge: string, nome: string}>
     */
    public function municipiosPorUf(string $uf): array
    {
        $dados = Http::baseUrl(rtrim((string) config('ibge.base_url'), '/'))
            ->acceptJson()
            ->timeout((int) config('ibge.timeout', 30))
            ->retry((int) config('ibge.retries', 3), (int) config('ibge.retry_ms', 2000))
            ->get("estados/{$uf}/municipios", ['orderBy' => 'nome'])
            ->json();

        if (!is_array($dados) || $dados === []) {
            throw new RuntimeException("O IBGE não retornou municípios para a UF {$uf}.");
        }

        $municipios = [];

        foreach ($dados as $item) {
            $id = $item['id'] ?? null;
            $nome = isset($item['nome']) ? trim((string) $item['nome']) : '';

            if ($id === null || $nome === '') {
                continue;
            }

            $municipios[] = [
                // O IBGE usa 7 dígitos; garante o formato mesmo se vier como número.
                'codigo_ibge' => str_pad((string) $id, 7, '0', STR_PAD_LEFT),
                'nome' => $nome,
            ];
        }

        if ($municipios === []) {
            throw new RuntimeException('Resposta do IBGE em formato inesperado (esperado: lista com id e nome).');
        }

        return $municipios;
    }
}
