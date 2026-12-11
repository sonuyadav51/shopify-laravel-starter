<?php

return [
    // Provided by the Shopify CLI (`shopify app dev`) or your Partner Dashboard app settings.
    'client_id' => env('SHOPIFY_API_KEY'),
    'client_secret' => env('SHOPIFY_API_SECRET'),
    // Set only while rotating the client secret, then remove.
    'old_client_secret' => env('SHOPIFY_OLD_API_SECRET'),

    // Pin the Admin API version and upgrade on purpose each quarter. Keep it in step with
    // [webhooks] api_version in shopify.app.toml.
    'api_version' => env('SHOPIFY_API_VERSION', '2026-10'),

    // Must match the token-refresh route in routes/shopify.php.
    'patch_id_token_path' => '/auth/patch-id-token',

    // Billing with Shopify App Pricing (plans set up in the Partner Dashboard).
    // When require_plan is true, merchants without an active subscription are sent to the plan
    // selection page: https://admin.shopify.com/store/{store}/charges/{app_handle}/pricing_plans
    'billing' => [
        'require_plan' => (bool) env('SHOPIFY_REQUIRE_PLAN', false),
        'app_handle' => env('SHOPIFY_APP_HANDLE'),
    ],
];
