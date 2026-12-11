<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One installed store. `shop` is the subdomain the package returns (for example "test-shop" for
 * test-shop.myshopify.com).
 */
class Shop extends Model
{
    protected $fillable = ['shop', 'access_token', 'scope', 'refresh_token', 'expires_at', 'refresh_token_expires_at', 'uninstalled_at'];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'expires_at' => 'datetime',
            'refresh_token_expires_at' => 'datetime',
            'uninstalled_at' => 'datetime',
        ];
    }
}
