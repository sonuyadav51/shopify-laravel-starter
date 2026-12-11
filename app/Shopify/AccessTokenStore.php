<?php

namespace App\Shopify;

use App\Models\Shop;

/**
 * Saves and loads offline access tokens in the shape the official package uses
 * (shop, accessMode, token, scope, refreshToken, expires, refreshTokenExpires, user).
 * Tokens are encrypted at rest by the Shop model casts.
 */
class AccessTokenStore
{
    public function get(string $shop): ?array
    {
        $row = Shop::where('shop', $shop)->whereNull('uninstalled_at')->first();
        if (! $row || ! $row->access_token) {
            return null;
        }

        return [
            'shop' => $row->shop,
            'accessMode' => 'offline',
            'token' => $row->access_token,
            'scope' => (string) $row->scope,
            'refreshToken' => $row->refresh_token,
            'expires' => $row->expires_at?->toIso8601String(),
            'refreshTokenExpires' => $row->refresh_token_expires_at?->toIso8601String(),
            'user' => null,
        ];
    }

    public function save(object|array $token): void
    {
        $t = (array) $token;
        Shop::updateOrCreate(['shop' => $t['shop']], [
            'access_token' => $t['token'],
            'scope' => $t['scope'] ?? null,
            'refresh_token' => $t['refreshToken'] ?? null,
            'expires_at' => $t['expires'] ?? null,
            'refresh_token_expires_at' => $t['refreshTokenExpires'] ?? null,
            'uninstalled_at' => null,
        ]);
    }

    public function delete(string $shop): void
    {
        Shop::where('shop', $shop)->update(['access_token' => null, 'refresh_token' => null, 'expires_at' => null, 'refresh_token_expires_at' => null]);
    }
}
