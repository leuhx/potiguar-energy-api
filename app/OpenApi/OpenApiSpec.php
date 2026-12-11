<?php

namespace App\OpenApi;

use OpenApi\Spec\Info;
use OpenApi\Spec\Operation\Get;
use OpenApi\Spec\Parameter\Path;
use OpenApi\Spec\Parameter\Query;
use OpenApi\Spec\Property;
use OpenApi\Spec\Response;
use OpenApi\Spec\Schema;

#[Info(title: 'Potiguar Energy API', version: '1.0.0')]
#[Schema(
    component: 'Municipio',
    type: 'object',
    properties: [
        new Property(property: 'id', schema: new Schema(type: 'integer')),
        new Property(property: 'codigo_ibge', schema: new Schema(type: 'string')),
        new Property(property: 'nome', schema: new Schema(type: 'string')),
        new Property(property: 'uf', schema: new Schema(type: 'string')),
        new Property(property: 'nome_bruto', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'uf_bruta', schema: new Schema(type: ['string', 'null'])),
    ],
)]
#[Schema(
    component: 'Usina',
    type: 'object',
    properties: [
        new Property(property: 'id', schema: new Schema(type: 'integer')),
        new Property(property: 'ceg', schema: new Schema(type: 'string')),
        new Property(property: 'nucleo_ceg', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'nome', schema: new Schema(type: 'string')),
        new Property(property: 'uf', schema: new Schema(type: 'string')),
        new Property(property: 'tipo_geracao', schema: new Schema(type: 'string')),
        new Property(property: 'fase', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'origem_combustivel', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'fonte_combustivel', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'nome_fonte_combustivel', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'tipo_outorga', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'geracao_qualificada', schema: new Schema(type: ['boolean', 'null'])),
        new Property(property: 'regime_participacao', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'sub_bacia', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'data_entrada_operacao', schema: new Schema(type: ['string', 'null'], format: 'date')),
        new Property(property: 'vigencia_inicio', schema: new Schema(type: ['string', 'null'], format: 'date')),
        new Property(property: 'vigencia_fim', schema: new Schema(type: ['string', 'null'], format: 'date')),
        new Property(property: 'potencia_outorgada_kw', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'potencia_fiscalizada_kw', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'garantia_fisica_kw', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'latitude', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'longitude', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'municipios_raw', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'avisos', schema: new Schema(type: ['array', 'null'], items: new Schema(type: 'string'))),
        new Property(property: 'municipios', schema: new Schema(
            type: 'array',
            items: new Schema(ref: '#/components/schemas/Municipio'),
        )),
        new Property(property: 'created_at', schema: new Schema(type: ['string', 'null'], format: 'date-time')),
        new Property(property: 'updated_at', schema: new Schema(type: ['string', 'null'], format: 'date-time')),
    ],
)]
#[Schema(
    component: 'UsinaMapa',
    type: 'object',
    properties: [
        new Property(property: 'ceg', schema: new Schema(type: 'string')),
        new Property(property: 'nome', schema: new Schema(type: 'string')),
        new Property(property: 'uf', schema: new Schema(type: 'string')),
        new Property(property: 'tipo_geracao', schema: new Schema(type: 'string')),
        new Property(property: 'fase', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'potencia_outorgada_kw', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'potencia_fiscalizada_kw', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'garantia_fisica_kw', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'latitude', schema: new Schema(type: 'number')),
        new Property(property: 'longitude', schema: new Schema(type: 'number')),
    ],
)]
#[Schema(
    component: 'UsinaSnapshot',
    type: 'object',
    properties: [
        new Property(property: 'fase', schema: new Schema(type: ['string', 'null'])),
        new Property(property: 'potencia_outorgada_kw', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'potencia_fiscalizada_kw', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'garantia_fisica_kw', schema: new Schema(type: ['number', 'null'])),
        new Property(property: 'data_entrada_operacao', schema: new Schema(type: ['string', 'null'], format: 'date')),
        new Property(property: 'importacao', schema: new Schema(type: 'object')),
        new Property(property: 'registrado_em', schema: new Schema(type: ['string', 'null'], format: 'date-time')),
    ],
)]
#[Get(
    path: '/api/v1/indicadores/resumo',
    operationId: 'resumoIndicadores',
    summary: 'Retorna indicadores agregados das usinas',
    description: 'Soma quantidades e potências das usinas, com filtros opcionais. Potências são retornadas em kW.',
    tags: ['Indicadores'],
    parameters: [
        new Query(name: 'uf', description: 'Sigla da unidade federativa.', schema: new Schema(type: 'string', pattern: '^[A-Za-z]{2}$')),
        new Query(name: 'tipo_geracao', description: 'Tipo de geração.', schema: new Schema(type: 'string', maxLength: 10)),
        new Query(name: 'fase', description: 'Fase da usina.', schema: new Schema(type: 'string', maxLength: 60)),
        new Query(name: 'municipio_id', description: 'ID de um município associado às usinas.', schema: new Schema(type: 'integer')),
    ],
    responses: [
        new Response(response: 200, description: 'Indicadores do conjunto filtrado.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(
                    type: 'object',
                    properties: [
                        new Property(property: 'quantidade_usinas', schema: new Schema(type: 'integer')),
                        new Property(property: 'usinas_com_potencia_outorgada', schema: new Schema(type: 'integer')),
                        new Property(property: 'potencia_outorgada_kw', schema: new Schema(type: ['number', 'null'])),
                        new Property(property: 'usinas_com_potencia_fiscalizada', schema: new Schema(type: 'integer')),
                        new Property(property: 'potencia_fiscalizada_kw', schema: new Schema(type: ['number', 'null'])),
                        new Property(property: 'usinas_com_garantia_fisica', schema: new Schema(type: 'integer')),
                        new Property(property: 'garantia_fisica_kw', schema: new Schema(type: ['number', 'null'])),
                    ],
                )),
                new Property(property: 'meta', schema: new Schema(
                    type: 'object',
                    properties: [
                        new Property(property: 'unidade_potencia', schema: new Schema(type: 'string', example: 'kW')),
                        new Property(property: 'filtros', schema: new Schema(type: 'object')),
                    ],
                )),
            ],
        )),
        new Response(response: 422, description: 'Parâmetros de filtro inválidos.', content: new Schema(type: 'object')),
    ],
)]
#[Get(
    path: '/api/v1/indicadores/capacidade',
    operationId: 'agruparIndicadoresDeCapacidade',
    summary: 'Agrupa quantidades e capacidades das usinas',
    description: 'Retorna quantidade de usinas e soma das potências outorgada, fiscalizada e garantia física por dimensão. Potências são retornadas em kW.',
    tags: ['Indicadores'],
    parameters: [
        new Query(
            name: 'agrupar_por',
            description: 'Dimensão do agrupamento.',
            required: true,
            schema: new Schema(type: 'string', enum: [
                'uf',
                'tipo_geracao',
                'fase',
                'origem_combustivel',
                'fonte_combustivel',
                'tipo_outorga',
                'geracao_qualificada',
                'municipio',
            ]),
        ),
        new Query(name: 'uf', description: 'Sigla da unidade federativa.', schema: new Schema(type: 'string', pattern: '^[A-Za-z]{2}$')),
        new Query(name: 'tipo_geracao', description: 'Tipo de geração.', schema: new Schema(type: 'string', maxLength: 10)),
        new Query(name: 'fase', description: 'Fase da usina.', schema: new Schema(type: 'string', maxLength: 60)),
        new Query(name: 'municipio_id', description: 'ID de um município associado às usinas.', schema: new Schema(type: 'integer')),
    ],
    responses: [
        new Response(response: 200, description: 'Indicadores agrupados.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(
                    type: 'array',
                    items: new Schema(
                        type: 'object',
                        properties: [
                            new Property(property: 'grupo', schema: new Schema(type: ['string', 'boolean', 'object', 'null'])),
                            new Property(property: 'quantidade_usinas', schema: new Schema(type: 'integer')),
                            new Property(property: 'potencia_outorgada_kw', schema: new Schema(type: ['number', 'null'])),
                            new Property(property: 'potencia_fiscalizada_kw', schema: new Schema(type: ['number', 'null'])),
                            new Property(property: 'garantia_fisica_kw', schema: new Schema(type: ['number', 'null'])),
                        ],
                    ),
                )),
                new Property(property: 'meta', schema: new Schema(
                    type: 'object',
                    properties: [
                        new Property(property: 'agrupar_por', schema: new Schema(type: 'string')),
                        new Property(property: 'unidade_potencia', schema: new Schema(type: 'string', example: 'kW')),
                        new Property(property: 'filtros', schema: new Schema(type: 'object')),
                        new Property(property: 'observacao', schema: new Schema(type: ['string', 'null'])),
                    ],
                )),
            ],
        )),
        new Response(response: 422, description: 'Dimensão ou filtros inválidos.', content: new Schema(type: 'object')),
    ],
)]
#[Get(
    path: '/api/v1/municipios',
    operationId: 'listarMunicipios',
    summary: 'Lista municípios',
    description: 'Retorna os municípios paginados, com filtros opcionais por nome, código IBGE e UF.',
    tags: ['Municípios'],
    parameters: [
        new Query(name: 'search', description: 'Busca parcial pelo nome ou código IBGE.', schema: new Schema(type: 'string', maxLength: 120)),
        new Query(name: 'uf', description: 'Sigla da unidade federativa.', schema: new Schema(type: 'string', pattern: '^[A-Za-z]{2}$')),
        new Query(name: 'per_page', description: 'Quantidade de itens por página (1 a 100; padrão: 15).', schema: new Schema(type: 'integer', minimum: 1, maximum: 100, default: 15)),
        new Query(name: 'page', description: 'Número da página.', schema: new Schema(type: 'integer', minimum: 1, default: 1)),
    ],
    responses: [
        new Response(response: 200, description: 'Lista paginada de municípios.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(
                    type: 'array',
                    items: new Schema(ref: '#/components/schemas/Municipio'),
                )),
                new Property(property: 'links', schema: new Schema(type: 'object')),
                new Property(property: 'meta', schema: new Schema(type: 'object')),
            ],
        )),
        new Response(response: 422, description: 'Parâmetros de filtro inválidos.', content: new Schema(type: 'object')),
    ],
)]
#[Get(
    path: '/api/v1/municipios/{municipio}/usinas',
    operationId: 'listarUsinasPorMunicipio',
    summary: 'Lista usinas de um município',
    description: 'Busca o município pelo código IBGE e retorna suas usinas associadas, paginadas.',
    tags: ['Municípios'],
    parameters: [
        new Path(name: 'municipio', description: 'Código IBGE de sete dígitos.', schema: new Schema(type: 'string', minLength: 7, maxLength: 7)),
        new Query(name: 'per_page', description: 'Quantidade de itens por página (1 a 100; padrão: 15).', schema: new Schema(type: 'integer', minimum: 1, maximum: 100, default: 15)),
        new Query(name: 'page', description: 'Número da página.', schema: new Schema(type: 'integer', minimum: 1, default: 1)),
    ],
    responses: [
        new Response(response: 200, description: 'Lista paginada de usinas do município.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(
                    type: 'array',
                    items: new Schema(ref: '#/components/schemas/Usina'),
                )),
                new Property(property: 'links', schema: new Schema(type: 'object')),
                new Property(property: 'meta', schema: new Schema(type: 'object')),
            ],
        )),
        new Response(response: 404, description: 'Município não encontrado.'),
        new Response(response: 422, description: 'Parâmetros de paginação inválidos.', content: new Schema(type: 'object')),
    ],
)]
#[Get(
    path: '/api/v1/municipios/{municipio}/indicadores',
    operationId: 'indicadoresPorMunicipio',
    summary: 'Retorna indicadores de um município',
    description: 'Retorna a quantidade de usinas associadas e as somas das potências em kW.',
    tags: ['Municípios'],
    parameters: [
        new Path(name: 'municipio', description: 'Código IBGE de sete dígitos.', schema: new Schema(type: 'string', minLength: 7, maxLength: 7)),
    ],
    responses: [
        new Response(response: 200, description: 'Indicadores do município.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(
                    type: 'object',
                    properties: [
                        new Property(property: 'quantidade_usinas', schema: new Schema(type: 'integer')),
                        new Property(property: 'usinas_com_potencia_outorgada', schema: new Schema(type: 'integer')),
                        new Property(property: 'potencia_outorgada_kw', schema: new Schema(type: ['number', 'null'])),
                        new Property(property: 'usinas_com_potencia_fiscalizada', schema: new Schema(type: 'integer')),
                        new Property(property: 'potencia_fiscalizada_kw', schema: new Schema(type: ['number', 'null'])),
                        new Property(property: 'usinas_com_garantia_fisica', schema: new Schema(type: 'integer')),
                        new Property(property: 'garantia_fisica_kw', schema: new Schema(type: ['number', 'null'])),
                    ],
                )),
                new Property(property: 'meta', schema: new Schema(type: 'object')),
            ],
        )),
        new Response(response: 404, description: 'Município não encontrado.'),
    ],
)]
#[Get(
    path: '/api/v1/usinas',
    operationId: 'listarUsinas',
    summary: 'Lista usinas',
    description: 'Retorna as usinas paginadas, com filtros opcionais.',
    tags: ['Usinas'],
    parameters: [
        new Query(name: 'search', description: 'Busca por parte do nome ou CEG.', schema: new Schema(type: 'string', maxLength: 120)),
        new Query(name: 'uf', description: 'Sigla da unidade federativa.', schema: new Schema(type: 'string', pattern: '^[A-Za-z]{2}$')),
        new Query(name: 'tipo_geracao', description: 'Tipo de geração, por exemplo EOL ou UFV.', schema: new Schema(type: 'string', maxLength: 10)),
        new Query(name: 'fase', description: 'Fase da usina.', schema: new Schema(type: 'string', maxLength: 60)),
        new Query(name: 'municipio_id', description: 'Filtra pelo ID de um município vinculado.', schema: new Schema(type: 'integer')),
        new Query(name: 'per_page', description: 'Quantidade de itens por página (1 a 100).', schema: new Schema(type: 'integer', minimum: 1, maximum: 100, default: 15)),
        new Query(name: 'page', description: 'Número da página.', schema: new Schema(type: 'integer', minimum: 1, default: 1)),
    ],
    responses: [
        new Response(response: 200, description: 'Lista paginada de usinas.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(
                    type: 'array',
                    items: new Schema(ref: '#/components/schemas/Usina'),
                )),
                new Property(property: 'links', schema: new Schema(type: 'object')),
                new Property(property: 'meta', schema: new Schema(type: 'object')),
            ],
        )),
        new Response(response: 422, description: 'Parâmetros de filtro inválidos.', content: new Schema(type: 'object')),
    ],
)]
#[Get(
    path: '/api/v1/indicadores/mapa',
    operationId: 'dadosMapaUsinas',
    summary: 'Retorna usinas com coordenadas para mapas',
    description: 'Retorna apenas usinas com latitude e longitude preenchidas, com filtros opcionais.',
    tags: ['Indicadores'],
    parameters: [
        new Query(name: 'uf', description: 'Sigla da unidade federativa.', schema: new Schema(type: 'string', pattern: '^[A-Za-z]{2}$')),
        new Query(name: 'tipo_geracao', description: 'Tipo de geração.', schema: new Schema(type: 'string', maxLength: 10)),
        new Query(name: 'fase', description: 'Fase da usina.', schema: new Schema(type: 'string', maxLength: 60)),
        new Query(name: 'municipio_id', description: 'ID de um município associado às usinas.', schema: new Schema(type: 'integer')),
    ],
    responses: [
        new Response(response: 200, description: 'Usinas com coordenadas.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(
                    type: 'array',
                    items: new Schema(ref: '#/components/schemas/UsinaMapa'),
                )),
                new Property(property: 'meta', schema: new Schema(type: 'object')),
            ],
        )),
        new Response(response: 422, description: 'Parâmetros de filtro inválidos.', content: new Schema(type: 'object')),
    ],
)]
#[Get(
    path: '/api/v1/indicadores/evolucao',
    operationId: 'evolucaoIndicadores',
    summary: 'Retorna alterações de potência por data',
    description: 'Agrupa variações dos snapshots de potência por data de geração do conjunto. Não representa o total completo do parque em cada data.',
    tags: ['Indicadores'],
    parameters: [
        new Query(
            name: 'metrica',
            description: 'Métrica de potência a comparar entre snapshots consecutivos.',
            required: true,
            schema: new Schema(type: 'string', enum: [
                'potencia_outorgada_kw',
                'potencia_fiscalizada_kw',
                'garantia_fisica_kw',
            ]),
        ),
        new Query(name: 'de', description: 'Data inicial inclusiva.', schema: new Schema(type: 'string', format: 'date')),
        new Query(name: 'ate', description: 'Data final inclusiva.', schema: new Schema(type: 'string', format: 'date')),
        new Query(name: 'uf', description: 'Sigla da unidade federativa.', schema: new Schema(type: 'string', pattern: '^[A-Za-z]{2}$')),
        new Query(name: 'tipo_geracao', description: 'Tipo de geração.', schema: new Schema(type: 'string', maxLength: 10)),
    ],
    responses: [
        new Response(response: 200, description: 'Variações agrupadas por data.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(
                    type: 'array',
                    items: new Schema(
                        type: 'object',
                        properties: [
                            new Property(property: 'data_referencia', schema: new Schema(type: 'string', format: 'date')),
                            new Property(property: 'quantidade_alteracoes', schema: new Schema(type: 'integer')),
                            new Property(property: 'variacao_total_kw', schema: new Schema(type: 'number')),
                            new Property(property: 'potencia_nova_dos_registros_alterados_kw', schema: new Schema(type: 'number')),
                        ],
                    ),
                )),
                new Property(property: 'meta', schema: new Schema(type: 'object')),
            ],
        )),
        new Response(response: 422, description: 'Parâmetros inválidos.', content: new Schema(type: 'object')),
    ],
)]
#[Get(
    path: '/api/v1/usinas/{usina}',
    operationId: 'consultarUsinaPorCeg',
    summary: 'Consulta uma usina pelo CEG',
    tags: ['Usinas'],
    parameters: [
        new Path(name: 'usina', description: 'Código CEG da usina.', schema: new Schema(type: 'string')),
    ],
    responses: [
        new Response(response: 200, description: 'Usina encontrada.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(ref: '#/components/schemas/Usina')),
            ],
        )),
        new Response(response: 404, description: 'Usina não encontrada.'),
    ],
)]
#[Get(
    path: '/api/v1/usinas/{usina}/historico',
    operationId: 'historicoUsina',
    summary: 'Retorna o histórico de alterações de uma usina',
    description: 'Retorna snapshots registrados quando fase, potências ou data de entrada em operação mudaram.',
    tags: ['Usinas'],
    parameters: [
        new Path(name: 'usina', description: 'Código CEG da usina.', schema: new Schema(type: 'string')),
    ],
    responses: [
        new Response(response: 200, description: 'Histórico de alterações da usina.', content: new Schema(
            type: 'object',
            properties: [
                new Property(property: 'data', schema: new Schema(
                    type: 'array',
                    items: new Schema(ref: '#/components/schemas/UsinaSnapshot'),
                )),
                new Property(property: 'meta', schema: new Schema(type: 'object')),
            ],
        )),
        new Response(response: 404, description: 'Usina não encontrada.'),
    ],
)]
final class OpenApiSpec {}
