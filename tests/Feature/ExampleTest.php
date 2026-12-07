<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_redirects_to_swagger_ui()
    {
        $response = $this->get(route('home'));

        $response->assertRedirect(route('l5-swagger.default.api'));
    }
}
