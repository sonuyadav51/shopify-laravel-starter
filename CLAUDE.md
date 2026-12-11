# Shopify Laravel starter

An embedded Shopify app on Laravel 13, built on Shopify's official PHP package `shopify/shopify-app-php`. Admin API version 2026-10.

## Commands
- Tests: `php artisan test` (signed session tokens and webhook HMACs, no Shopify store needed)
- Local dev with a store: `shopify app dev` (needs the Shopify CLI and a Partner account)
- Deploy app config and webhooks: `shopify app deploy`

## How it fits together
- `routes/shopify.php`: stateless routes. No sessions or CSRF; Shopify authenticates every request.
- `app/Http/Middleware/VerifyShopifyAppHome.php`: verifies App Home requests, exchanges or refreshes the offline token, adds the iframe-protection headers. Controllers read `$request->attributes->get('shopify')` (shop, token).
- `app/Shopify/AdminApi.php`: Admin GraphQL. `forRequest()` inside App Home requests, `forShop()` in jobs.
- `app/Http/Controllers/WebhookController.php`: one endpoint for all topics; verify, dedupe, queue, 200.
- `app/Jobs/*`: uninstall cleanup and the mandatory privacy webhooks.
- `shopify.app.toml`: scopes, Direct API access, webhook subscriptions.

## Rules
- Use the official package for anything security related: verifying requests, token exchange and refresh, the token-refresh page, webhook HMAC, GraphQL retries. Never parse the shop or a session token yourself; use `$result->shop`. Return the package's `response` as-is on failure.
- Pass raw requests to the package unchanged (`ShopifyBridge::toReq`); verification depends on the exact bytes.
- Webhooks answer 200 fast and do the work in a queued job; handle duplicates (webhook id) and retries.
- Request only the scopes you use, and keep `api_version` in `config/shopify.php` and `shopify.app.toml` in step.
- Prefer Direct API access from the page (`fetch('shopify:admin/api/graphql.json')`) for simple reads; use the server for writes, secrets and background work.
- Any table with customer data must be handled in `HandleComplianceRequest` (data request, redact) and `shop/redact`.
- Never edit `.env`; never commit tokens. Plain hyphens only in text (no em or en dashes).

## Getting Shopify details right
Install Shopify's official AI Toolkit plugin for Claude Code (`shopify-plugin`) to search shopify.dev and validate GraphQL, Liquid and Polaris code before using it. Validate every new GraphQL operation against the pinned API version.

## Skills in this repo
`add-shopify-feature`, `add-webhook-topic`, `set-up-billing`, `run-and-deploy`. Agent: `shopify-app-reviewer`.
