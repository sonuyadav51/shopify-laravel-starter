<?php

namespace App\Shopify;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Shopify\App\ShopifyApp;

/**
 * Glue between Laravel and Shopify's official PHP package (shopify/shopify-app-php).
 * The package does the security work (verifying requests, token exchange, retries); this class
 * only converts requests and responses, exactly as the package's README describes.
 */
class ShopifyBridge
{
    private ?ShopifyApp $app = null;

    public function app(): ShopifyApp
    {
        return $this->app ??= new ShopifyApp(
            clientId: (string) config('shopify.client_id'),
            clientSecret: (string) config('shopify.client_secret'),
            oldClientSecret: config('shopify.old_client_secret') ?: null,
        );
    }

    /** Pass the raw request through unchanged: verification depends on the exact bytes Shopify sent. */
    public function toReq(Request $request): array
    {
        return [
            'method' => $request->method(),
            'headers' => $request->headers->all(),
            'url' => $request->fullUrl(),
            'body' => $request->getContent(),
        ];
    }

    /** Return the package's response as-is: it carries the right status and required security headers. */
    public function toResponse(object $result): Response
    {
        $log = $result->log;
        Log::info("shopify: {$log->code} - {$log->detail}");
        $resp = $result->response;

        return response($resp->body ?? '', $resp->status)->withHeaders((array) ($resp->headers ?? []));
    }
}
