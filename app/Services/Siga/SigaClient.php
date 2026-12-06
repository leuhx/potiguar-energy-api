<?php

namespace App\Services\Siga;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class SigaClient
{
    /**
     * Busca uma página de registros do SIGA filtrada por UF (CKAN datastore_search).
     *
     * @return array{records: array<int, array<string, mixed>>, total: ?int}
     */
    public function pagina(string $uf, int $limit, int $offset): array
    {
        $resposta = Http::baseUrl(rtrim((string) config('siga.base_url'), '/'))
            ->acceptJson()
            ->timeout((int) config('siga.timeout', 60))
            ->retry((int) config('siga.retries', 3), (int) config('siga.retry_ms', 2000))
            ->get('datastore_search', [
                'resource_id' => config('siga.resource_id'),
                'filters' => json_encode(['SigUFPrincipal' => $uf], JSON_UNESCAPED_UNICODE),
                'limit' => $limit,
                'offset' => $offset,
                // Ordem estável para a paginação por offset não repetir nem pular linhas.
                'sort' => '_id asc',
            ]);

        $json = $resposta->json();

        if (!is_array($json) || ($json['success'] ?? false) !== true) {
            $detalhe = is_array($json)
                ? json_encode($json['error'] ?? $json, JSON_UNESCAPED_UNICODE)
                : 'resposta inválida';

            throw new RuntimeException('Falha na API do SIGA: ' . $detalhe);
        }

        $resultado = $json['result'] ?? [];

        return [
            'records' => $resultado['records'] ?? [],
            'total' => isset($resultado['total']) ? (int) $resultado['total'] : null,
        ];
    }
}
