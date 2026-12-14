<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class RequestIdTest extends TestCase
{
    public function test_every_request_receives_an_x_request_id_header(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $this->assertMatchesRegularExpression(
            '/^[A-Za-z0-9._-]{8,64}$/',
            (string) $response->headers->get('X-Request-Id'),
        );
    }

    public function test_a_valid_incoming_request_id_is_propagated(): void
    {
        $response = $this->withHeader('X-Request-Id', 'proxy-abc-12345')->get('/login');

        $response->assertHeader('X-Request-Id', 'proxy-abc-12345');
    }

    public function test_an_invalid_incoming_request_id_is_replaced(): void
    {
        $response = $this->withHeader('X-Request-Id', 'inválido com espaços')->get('/login');

        $this->assertNotSame('inválido com espaços', $response->headers->get('X-Request-Id'));
        $this->assertMatchesRegularExpression(
            '/^[A-Za-z0-9._-]{8,64}$/',
            (string) $response->headers->get('X-Request-Id'),
        );
    }

    public function test_the_request_id_is_added_to_the_log_context(): void
    {
        Log::spy();

        $this->get('/login');

        Log::shouldHaveReceived('withContext')
            ->withArgs(fn (array $context) => isset($context['request_id']))
            ->once();
    }
}
