<?php

namespace Tests\Feature;

use Tests\TestCase;

class SwaggerDocumentationTest extends TestCase
{
    public function test_swagger_ui_is_available(): void
    {
        $this->get(route('l5-swagger.default.api'))
            ->assertOk()
            ->assertSee('swagger-ui');
    }

    public function test_health_check_route_is_not_registered(): void
    {
        $this->get('/up')->assertNotFound();
    }

    public function test_openapi_spec_is_generated_and_available(): void
    {
        config()->set('l5-swagger.defaults.generate_always', true);

        $this->get(route('l5-swagger.default.docs'))
            ->assertOk()
            ->assertJsonPath('info.title', 'Potiguar Energy API')
            ->assertJsonMissingPath('paths./up')
            ->assertJsonPath('paths./api/v1/indicadores/resumo.get.summary', 'Retorna indicadores agregados das usinas')
            ->assertJsonPath('paths./api/v1/indicadores/capacidade.get.summary', 'Agrupa quantidades e capacidades das usinas')
            ->assertJsonPath('paths./api/v1/indicadores/mapa.get.summary', 'Retorna usinas com coordenadas para mapas')
            ->assertJsonPath('paths./api/v1/indicadores/evolucao.get.summary', 'Retorna alterações de potência por data')
            ->assertJsonPath('paths./api/v1/municipios.get.summary', 'Lista municípios')
            ->assertJsonPath('paths./api/v1/municipios/{municipio}/usinas.get.summary', 'Lista usinas de um município')
            ->assertJsonPath('paths./api/v1/municipios/{municipio}/indicadores.get.summary', 'Retorna indicadores de um município')
            ->assertJsonPath('paths./api/v1/usinas.get.summary', 'Lista usinas')
            ->assertJsonPath('paths./api/v1/usinas.get.parameters.0.name', 'search')
            ->assertJsonPath('paths./api/v1/usinas/{usina}.get.summary', 'Consulta uma usina pelo CEG')
            ->assertJsonPath('paths./api/v1/usinas/{usina}/historico.get.summary', 'Retorna o histórico de alterações de uma usina');
    }
}
