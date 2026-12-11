<?php

namespace App\Shopify;

use Illuminate\Http\Request;
use RuntimeException;

/**
 * Admin GraphQL calls through the official package (which handles throttling and retries).
 * In a request from App Home, pass the request so an invalid token can be retried by Shopify.
 * In a queued job, call forShop() instead: there is no live request to retry.
 */
class AdminApi
{
    public function __construct(private ShopifyBridge $bridge, private AccessTokenStore $tokens) {}

    /** @return object the package result: ok, data, extensions, log, response */
    public function forRequest(Request $request, string $query, array $variables = []): object
    {
        $ctx = $request->attributes->get('shopify') ?? throw new RuntimeException('Route is missing the shopify.app-home middleware.');
        $result = $this->bridge->app()->adminGraphQLRequest(
            $query,
            shop: $ctx['shop'],
            accessToken: $ctx['token'],
            apiVersion: config('shopify.api_version'),
            invalidTokenResponse: $ctx['invalidTokenResponse'],
            variables: $variables ?: null,
        );
        // Token revoked or invalid: delete it, and Shopify's retry gets a fresh one by token exchange.
        if (! $result->ok && $result->log->code === 'unauthorized') {
            $this->tokens->delete($ctx['shop']);
        }

        return $result;
    }

    public function forShop(string $shop, string $query, array $variables = []): object
    {
        $token = $this->tokens->get($shop) ?? throw new RuntimeException("No access token stored for {$shop}.");

        return $this->bridge->app()->adminGraphQLRequest(
            $query,
            shop: $shop,
            accessToken: $token['token'],
            apiVersion: config('shopify.api_version'),
            invalidTokenResponse: null,
            variables: $variables ?: null,
        );
    }
}
