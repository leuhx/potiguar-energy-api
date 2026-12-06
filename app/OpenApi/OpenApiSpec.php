<?php

namespace App\OpenApi;

use OpenApi\Spec\Info;
use OpenApi\Spec\Operation\Get;
use OpenApi\Spec\Response;

#[Info(title: 'Potiguar Energy API', version: '1.0.0')]
#[Get(
    path: '/up',
    summary: 'Health check',
    tags: ['Health'],
    responses: [
        new Response(response: 200, description: 'Application is running'),
    ],
)]
final class OpenApiSpec {}
