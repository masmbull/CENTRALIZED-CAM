<?php

namespace Tests\Unit;

use App\Support\DigestHttpClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

class DigestHttpClientTest extends TestCase
{
    public function test_retries_with_a_digest_authorization_header(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([
            new Response(401, [
                'WWW-Authenticate' => 'Digest realm="nvr", nonce="nonce-value", qop="auth", opaque="opaque-value"',
            ]),
            new Response(200),
        ]));
        $stack->push(Middleware::history($history));

        $response = DigestHttpClient::request(
            new Client(['handler' => $stack]),
            'POST',
            'http://192.168.0.55:8779/onvif/device_service',
            ['body' => '<soap/>'],
            'onvif-user',
            'device-password',
        );

        $authorization = $history[1]['request']->getHeaderLine('Authorization');
        preg_match('/response="([a-f0-9]+)"/', $authorization, $responseMatch);
        preg_match('/cnonce="([^"]+)"/', $authorization, $cnonceMatch);

        $ha1 = md5('onvif-user:nvr:device-password');
        $ha2 = md5('POST:/onvif/device_service');
        $expectedResponse = md5("{$ha1}:nonce-value:00000001:{$cnonceMatch[1]}:auth:{$ha2}");

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('Digest ', $authorization);
        $this->assertStringContainsString('username="onvif-user"', $authorization);
        $this->assertSame($expectedResponse, $responseMatch[1]);
        $this->assertCount(2, $history);
    }
}
