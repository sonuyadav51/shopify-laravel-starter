---
name: add-webhook-topic
description: Use when the app needs to react to store events (orders/create, products/update, customers/create and so on). Subscribes the topic in shopify.app.toml, adds an idempotent queued handler and tests.
---
# Add a webhook topic

## Steps
1. **Find the exact topic and its required scope** in Shopify's webhook reference (use the Shopify AI Toolkit search). Add the scope to `shopify.app.toml` if missing.
2. **Subscribe** in `shopify.app.toml` (app-specific webhooks, delivered to the existing endpoint):
   ```toml
   [[webhooks.subscriptions]]
   topics = [ "orders/create" ]
   uri = "/webhooks"
   # include_fields = [ "id", "line_items" ]   # smaller payloads
   ```
3. **Handle it**: create `app/Jobs/Handle<Topic>.php` (implements `ShouldQueue`) and add a line to the `match` in `WebhookController`. Keep the controller fast: no API calls there.
4. **Make the job idempotent**: the controller already skips duplicate webhook ids, but Shopify can also send events out of order. Upsert by the resource id, compare `updated_at`, and fetch fresh data with `AdminApi::forShop()` when order matters.
5. **Customer data?** If the job stores customer personal data, extend `HandleComplianceRequest` so `customers/redact`, `customers/data_request` and `shop/redact` cover the new table.
6. **Test** with `ShopifyTestCase::webhook($topic, $payload)`: valid HMAC queues the job once, a duplicate id does not queue it again, a bad HMAC returns 401. Unit-test the job itself.
7. Run `php artisan test`, then `shopify app deploy` to register the subscription.
