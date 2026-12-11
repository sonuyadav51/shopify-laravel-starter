<?php

namespace App\Http\Middleware;

use App\Shopify\AccessTokenStore;
use App\Shopify\ShopifyBridge;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every App Home request (page loads and fetch calls) goes through here:
 * 1. verify it with the official package (session token, shop, issuer, audience)
 * 2. make sure an offline access token exists: refresh it if needed, or get one by token exchange
 * 3. copy the package's security headers (CSP frame-ancestors) onto the response
 */
class VerifyShopifyAppHome
{
    public function __construct(private ShopifyBridge $bridge, private AccessTokenStore $tokens) {}

    public function handle(Request $request, Closure $next): Response
    {
        $shopify = $this->bridge->app();
        $result = $shopify->verifyAppHomeReq($this->bridge->toReq($request), appHomePatchIdTokenPath: config('shopify.patch_id_token_path'));
        if (! $result->ok) {
            return $this->bridge->toResponse($result);
        }

        $token = $this->tokens->get($result->shop);
        if ($token) {
            $refresh = $shopify->refreshTokenExchangedAccessToken($token);
            if (! $refresh->ok) {
                return $this->bridge->toResponse($refresh);
            }
            if (isset($refresh->accessToken)) {
                $this->tokens->save($refresh->accessToken);
                $token = (array) $refresh->accessToken;
            }
        } else {
            $exchange = $shopify->exchangeUsingTokenExchange(
                accessMode: 'offline',
                idToken: $result->idToken,
                invalidTokenResponse: $result->invalidTokenResponse,
            );
            if (! $exchange->ok) {
                return $this->bridge->toResponse($exchange);
            }
            $this->tokens->save($exchange->accessToken);
            $token = (array) $exchange->accessToken;
        }

        // Controllers read the verified shop and token from here, never from the URL.
        $request->attributes->set('shopify', [
            'shop' => $result->shop,
            'token' => $token['token'],
            'invalidTokenResponse' => $result->invalidTokenResponse,
        ]);

        $response = $next($request);
        foreach ((array) ($result->response->headers ?? []) as $name => $value) {
            $response->headers->set($name, $value);
        }

        return $response;
    }
}
