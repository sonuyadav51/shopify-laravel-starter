<?php

namespace Tests\Feature;

use App\Jobs\HandleAppUninstalled;
use App\Jobs\HandleComplianceRequest;
use App\Models\ProcessedWebhook;
use App\Models\Shop;
use Illuminate\Support\Facades\Queue;

class WebhookTest extends ShopifyTestCase
{
    public function test_rejects_a_bad_signature(): void
    {
        Queue::fake();
        $this->webhook('app/uninstalled', ['id' => 1], secret: 'wrong-secret')->assertStatus(401);
        Queue::assertNothingPushed();
    }

    public function test_queues_uninstall_and_skips_duplicates(): void
    {
        Queue::fake();
        $this->webhook('app/uninstalled', ['id' => 1], id: 'abc')->assertOk();
        $this->webhook('app/uninstalled', ['id' => 1], id: 'abc')->assertOk();
        Queue::assertPushed(HandleAppUninstalled::class, 1);
        Queue::assertPushed(fn (HandleAppUninstalled $job) => $job->shop === 'test-shop');
        $this->assertSame(1, ProcessedWebhook::count());
    }

    public function test_queues_privacy_requests(): void
    {
        Queue::fake();
        $this->webhook('customers/redact', ['customer' => ['id' => 7]], id: 'p1')->assertOk();
        $this->webhook('shop/redact', ['shop_domain' => 'test-shop.myshopify.com'], id: 'p2')->assertOk();
        Queue::assertPushed(HandleComplianceRequest::class, 2);
    }

    public function test_uninstall_forgets_the_token(): void
    {
        Shop::create(['shop' => 'test-shop', 'access_token' => 'shpat_x', 'scope' => 'read_products']);
        (new HandleAppUninstalled('test-shop'))->handle();
        $shop = Shop::first();
        $this->assertNull($shop->access_token);
        $this->assertNotNull($shop->uninstalled_at);
    }

    public function test_shop_redact_deletes_the_shop(): void
    {
        Shop::create(['shop' => 'test-shop', 'access_token' => 'shpat_x']);
        (new HandleComplianceRequest('shop/redact', 'test-shop', []))->handle();
        $this->assertSame(0, Shop::count());
    }

    public function test_tokens_are_encrypted_at_rest(): void
    {
        Shop::create(['shop' => 'test-shop', 'access_token' => 'shpat_secret']);
        $raw = \DB::table('shops')->value('access_token');
        $this->assertNotSame('shpat_secret', $raw);
        $this->assertSame('shpat_secret', Shop::first()->access_token);
    }
}
