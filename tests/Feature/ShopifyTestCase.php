<?php

namespace Tests\Feature;

use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ShopifyTestCase extends TestCase
{
    use RefreshDatabase;

    protected const KEY = 'test-client-id';
    protected const SECRET = 'test-client-secret-0123456789abcdef0123';

    protected function setUp(): void
    {
        parent::setUp();
        config(['shopify.client_id' => self::KEY, 'shopify.client_secret' => self::SECRET]);
    }

    /** A session token shaped like the ones App Bridge sends. */
    protected function idToken(string $shop = 'test-shop', string $secret = self::SECRET, int $ttl = 60): string
    {
        $now = time();

        return JWT::encode([
            'iss' => "https://{$shop}.myshopify.com/admin",
            'dest' => "https://{$shop}.myshopify.com",
            'aud' => self::KEY,
            'sub' => '42',
            'exp' => $now + $ttl,
            'nbf' => $now - 5,
            'iat' => $now - 5,
            'jti' => bin2hex(random_bytes(8)),
            'sid' => 'session-1',
        ], $secret, 'HS256');
    }

    protected function webhook(string $topic, array $payload, string $id = 'wh-1', ?string $secret = self::SECRET, string $shop = 'test-shop')
    {
        $body = json_encode($payload);

        return $this->call('POST', '/webhooks', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SHOPIFY_HMAC_SHA256' => base64_encode(hash_hmac('sha256', $body, $secret, true)),
            'HTTP_X_SHOPIFY_SHOP_DOMAIN' => "{$shop}.myshopify.com",
            'HTTP_X_SHOPIFY_TOPIC' => $topic,
            'HTTP_X_SHOPIFY_WEBHOOK_ID' => $id,
            'HTTP_X_SHOPIFY_API_VERSION' => '2026-10',
        ], $body);
    }
}
