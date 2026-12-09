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

    public function test_openapi_spec_is_generated_and_available(): void
    {
        config()->set('l5-swagger.defaults.generate_always', true);

        $this->get(route('l5-swagger.default.docs'))
            ->assertOk()
            ->assertJsonPath('info.title', 'Potiguar Energy API')
            ->assertJsonPath('paths./up.get.summary', 'Health check')
            ->assertJsonPath('paths./api/v1/indicadores/resumo.get.summary', 'Retorna indicadores agregados das usinas')
            ->assertJsonPath('paths./api/v1/indicadores/capacidade.get.summary', 'Agrupa quantidades e capacidades das usinas')
            ->assertJsonPath('paths./api/v1/usinas.get.summary', 'Lista usinas')
            ->assertJsonPath('paths./api/v1/usinas.get.parameters.0.name', 'search')
            ->assertJsonPath('paths./api/v1/usinas/{usina}.get.summary', 'Consulta uma usina pelo CEG');
    }
}
