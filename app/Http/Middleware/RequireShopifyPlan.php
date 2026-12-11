<?php

namespace App\Http\Middleware;

use App\Shopify\AdminApi;
use App\Shopify\ShopifyBridge;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optional (config shopify.billing.require_plan): sends merchants without an active subscription
 * to Shopify App Pricing's plan selection page. Runs after shopify.app-home.
 */
class RequireShopifyPlan
{
    public const ACTIVE_PLAN_QUERY = 'query ActivePlan { currentAppInstallation { activeSubscriptions { id name status test } } }';

    public function __construct(private AdminApi $api, private ShopifyBridge $bridge) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! config('shopify.billing.require_plan')) {
            return $next($request);
        }
        $result = $this->api->forRequest($request, self::ACTIVE_PLAN_QUERY);
        if (! $result->ok) {
            return $this->bridge->toResponse($result);
        }
        if (! empty($result->data['currentAppInstallation']['activeSubscriptions'])) {
            return $next($request);
        }

        $shop = $request->attributes->get('shopify')['shop'];
        $url = sprintf('https://admin.shopify.com/store/%s/charges/%s/pricing_plans', $shop, config('shopify.billing.app_handle'));

        // Embedded apps cannot navigate the parent window themselves; the package builds the safe redirect.
        return $this->bridge->toResponse($this->bridge->app()->appHomeParentRedirect($this->bridge->toReq($request), $url, $shop));
    }
}
