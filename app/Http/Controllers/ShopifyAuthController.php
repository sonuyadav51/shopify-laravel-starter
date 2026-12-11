<?php

namespace App\Http\Controllers;

use App\Shopify\ShopifyBridge;
use Illuminate\Http\Request;

class ShopifyAuthController extends Controller
{
    /** The token-refresh page App Bridge uses when a navigation arrives without a fresh session token. */
    public function patchIdToken(Request $request, ShopifyBridge $bridge)
    {
        return $bridge->toResponse($bridge->app()->appHomePatchIdToken($bridge->toReq($request)));
    }
}
