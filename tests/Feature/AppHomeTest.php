<?php

namespace Tests\Feature;

use App\Models\Shop;

class AppHomeTest extends ShopifyTestCase
{
    public function test_a_page_load_without_a_session_token_goes_to_the_token_refresh_page(): void
    {
        $res = $this->get('/?shop=test-shop.myshopify.com&embedded=1');
        $this->assertContains($res->getStatusCode(), [302, 303, 307]);
        $this->assertStringContainsString('/auth/patch-id-token', (string) $res->headers->get('Location'));
    }

    public function test_a_token_signed_with_the_wrong_secret_is_rejected(): void
    {
        $res = $this->get('/?shop=test-shop.myshopify.com&embedded=1&id_token='.$this->idToken(secret: 'not-the-secret-0123456789abcdef0123456'));
        $this->assertNotSame(200, $res->getStatusCode());
    }

    public function test_a_valid_session_renders_the_app_with_iframe_protection(): void
    {
        // A stored non-expiring offline token, so no token exchange call is needed.
        Shop::create(['shop' => 'test-shop', 'access_token' => 'shpat_test', 'scope' => 'read_products']);
        $res = $this->get('/?shop=test-shop.myshopify.com&embedded=1&id_token='.$this->idToken());
        $res->assertOk();
        $res->assertSee('app-bridge.js', false);
        $res->assertSee('data-api-key="'.self::KEY.'"', false);
        $this->assertStringContainsString('frame-ancestors', (string) $res->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('test-shop.myshopify.com', (string) $res->headers->get('Content-Security-Policy'));
    }

    public function test_api_calls_with_a_bad_session_token_are_rejected(): void
    {
        $bad = $this->idToken(secret: 'not-the-secret-0123456789abcdef0123456');
        $this->getJson('/api/summary', ['Authorization' => "Bearer {$bad}"])->assertStatus(401);
    }

    public function test_the_token_refresh_page_is_served_by_the_package(): void
    {
        $res = $this->get('/auth/patch-id-token?shopify-reload=%2F&shop=test-shop.myshopify.com');
        $res->assertOk();
        $res->assertSee('app-bridge.js', false);
    }
}
