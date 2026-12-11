<?php

namespace App\Jobs;

use App\Models\Shop;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** The token stops working the moment the app is uninstalled: forget it and mark the shop. */
class HandleAppUninstalled implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $shop) {}

    public function handle(): void
    {
        Shop::where('shop', $this->shop)->update([
            'access_token' => null, 'refresh_token' => null, 'expires_at' => null, 'refresh_token_expires_at' => null,
            'uninstalled_at' => now(),
        ]);
    }
}
