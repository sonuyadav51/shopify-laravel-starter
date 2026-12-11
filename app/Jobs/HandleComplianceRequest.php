<?php

namespace App\Jobs;

use App\Models\ProcessedWebhook;
use App\Models\Shop;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Mandatory privacy webhooks (required for App Store apps):
 * - customers/data_request: send the store owner the data you hold about that customer
 * - customers/redact: delete that customer's data
 * - shop/redact: sent 48 hours after uninstall, delete everything you hold for the shop
 * This starter stores no customer data, so only shop/redact deletes rows. Extend the TODOs when
 * you add tables with customer data.
 */
class HandleComplianceRequest implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $topic, public string $shop, public array $payload) {}

    public function handle(): void
    {
        match ($this->topic) {
            'shop/redact' => $this->redactShop(),
            'customers/redact' => Log::info('customers/redact received', ['shop' => $this->shop, 'customer_id' => $this->payload['customer']['id'] ?? null]),
            // TODO: delete rows for $this->payload['customer']['id'] in your own tables.
            'customers/data_request' => Log::info('customers/data_request received', ['shop' => $this->shop, 'customer_id' => $this->payload['customer']['id'] ?? null]),
            // TODO: collect the customer's data from your tables and send it to the store owner.
        };
    }

    private function redactShop(): void
    {
        Shop::where('shop', $this->shop)->delete();
        ProcessedWebhook::where('shop', $this->shop)->delete();
        // TODO: delete every other table row that belongs to this shop.
    }
}
