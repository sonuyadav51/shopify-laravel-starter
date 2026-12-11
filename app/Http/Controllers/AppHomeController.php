<?php

namespace App\Http\Controllers;

use App\Shopify\AdminApi;
use App\Shopify\ShopifyBridge;
use Illuminate\Http\Request;

class AppHomeController extends Controller
{
    public const SUMMARY_QUERY = 'query ShopSummary { shop { name myshopifyDomain plan { publicDisplayName } } productsCount { count } }';

    /** The embedded page. Data is loaded from the browser, so the page itself renders fast. */
    public function index(Request $request)
    {
        return view('app-home', [
            'clientId' => config('shopify.client_id'),
            'shop' => $request->attributes->get('shopify')['shop'],
        ]);
    }

    /** Example server-side Admin GraphQL call, fetched by the page with App Bridge's session token. */
    public function summary(Request $request, AdminApi $api, ShopifyBridge $bridge)
    {
        $result = $api->forRequest($request, self::SUMMARY_QUERY);
        if (! $result->ok) {
            return $bridge->toResponse($result);
        }

        return response()->json([
            'name' => $result->data['shop']['name'],
            'domain' => $result->data['shop']['myshopifyDomain'],
            'plan' => $result->data['shop']['plan']['publicDisplayName'] ?? null,
            'products' => $result->data['productsCount']['count'] ?? 0,
        ]);
    }
}
