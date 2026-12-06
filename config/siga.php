<?php

return [
    // API do portal de dados abertos da ANEEL (padrão CKAN). Confirme no seu ambiente.
    'base_url' => env('SIGA_BASE_URL', 'https://dadosabertos.aneel.gov.br/api/3/action'),

    // Recurso do SIGA (siga-empreendimentos-geracao). Confirme que é o mesmo de onde você tirou o JSON.
    'resource_id' => env('SIGA_RESOURCE_ID', '11ec447d-698d-4ab8-977f-b424d5deee6a'),

    'timeout' => (int) env('SIGA_TIMEOUT', 60),
    'retries' => (int) env('SIGA_RETRIES', 3),
    'retry_ms' => (int) env('SIGA_RETRY_MS', 2000),

    // Registros por requisição à API e por gravação no banco.
    'page_size' => (int) env('SIGA_PAGE_SIZE', 1000),
    'write_chunk' => (int) env('SIGA_WRITE_CHUNK', 200),
];
