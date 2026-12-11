<?php

namespace App\Http\Controllers;

use App\Jobs\HandleAppUninstalled;
use App\Jobs\HandleComplianceRequest;
use App\Models\ProcessedWebhook;
use App\Shopify\ShopifyBridge;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * One endpoint for every webhook topic (configured in shopify.app.toml). Verify the HMAC with
 * the official package, skip duplicates, queue the work and answer 200 fast. Shopify retries
 * slow or failed deliveries, so nothing slow happens in this request.
 */
class WebhookController extends Controller
{
    public function __invoke(Request $request, ShopifyBridge $bridge)
    {
        $result = $bridge->app()->verifyWebhookReq($bridge->toReq($request));
        if (! $result->ok) {
            return $bridge->toResponse($result);
        }

        $topic = (string) $request->header('X-Shopify-Topic');
        $webhookId = (string) ($request->header('X-Shopify-Webhook-Id') ?: $request->header('X-Shopify-Event-Id'));
        if ($webhookId !== '') {
            try {
                ProcessedWebhook::create(['webhook_id' => $webhookId, 'topic' => $topic, 'shop' => $result->shop]);
            } catch (UniqueConstraintViolationException) {
                return response()->noContent(200); // already handled
            }
        }

        $payload = $request->json()->all();
        match ($topic) {
            'app/uninstalled' => HandleAppUninstalled::dispatch($result->shop),
            'customers/data_request', 'customers/redact', 'shop/redact' => HandleComplianceRequest::dispatch($topic, $result->shop, $payload),
            default => Log::info("shopify webhook {$topic} for {$result->shop} has no handler yet"),
        };

        return response()->noContent(200);
    }
}
