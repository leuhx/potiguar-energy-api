<?php

return [
    // API de localidades do IBGE (aberta, sem chave).
    'base_url' => env('IBGE_LOCALIDADES_URL', 'https://servicodados.ibge.gov.br/api/v1/localidades'),

    'timeout' => (int) env('IBGE_TIMEOUT', 30),
    'retries' => (int) env('IBGE_RETRIES', 3),
    'retry_ms' => (int) env('IBGE_RETRY_MS', 2000),
];
