<?php

declare(strict_types=1);

namespace Tests;

final class HttpRoutesTest extends TestCase
{
    public function test_unknown_api_route_returns_json_without_accept_header(): void
    {
        $this->get('/api/unknown')->assertNotFound()->assertJsonStructure(['message']);
    }

    public function test_unsupported_method_returns_json_without_accept_header(): void
    {
        $this->post(self::ENDPOINT)->assertMethodNotAllowed()->assertJsonStructure(['message']);
    }

    public function test_health_check_and_documentation_are_available(): void
    {
        $this->get('/up')->assertOk();
        $this->get('/docs')->assertOk()->assertSee('swagger-ui');
        $this->get('/docs/openapi.yaml')->assertOk();
    }
}
