# Shopify Laravel starter

[![Claude Code ready](https://img.shields.io/badge/Claude%20Code-ready-F0B43C?labelColor=1A2233)](#claude-code-ready) ![Laravel 13](https://img.shields.io/badge/Laravel-13-1A2233) ![Admin API 2026-10](https://img.shields.io/badge/Admin%20API-2026--10-1A2233) ![CI](https://github.com/sonuyadav51/shopify-laravel-starter/actions/workflows/ci.yml/badge.svg)

An embedded Shopify app on Laravel 13, built on Shopify's official PHP package [`shopify/shopify-app-php`](https://github.com/Shopify/shopify-app-php). It follows Shopify's "green path" so the security-sensitive parts are done the way Shopify intends, and gives you a clean place to build your features.

**What is already done**

- **Embedded App Home auth**: session tokens verified by the official package, offline tokens from token exchange (no OAuth redirect dance), automatic refresh of expiring tokens, the token-refresh page, and the iframe-protection headers.
- **Admin GraphQL** with retries and throttling handled, pinned to API version 2026-10, from requests or from queued jobs.
- **Direct API access** from the page: the browser calls the Admin API with `fetch('shopify:admin/api/graphql.json')`.
- **Webhooks**: one endpoint, HMAC verification, duplicate deliveries skipped, work queued, `app/uninstalled` cleanup and the three mandatory privacy webhooks (`customers/data_request`, `customers/redact`, `shop/redact`).
- **Billing** with Shopify App Pricing: an optional plan check that sends merchants to Shopify's plan selection page.
- **App Home page** with App Bridge and Polaris web components.
- **Access tokens encrypted at rest**, stateless routes (no cookies or CSRF in the admin iframe), and **11 tests** that sign real session tokens and webhook HMACs.

## Quick start

```bash
git clone https://github.com/sonuyadav51/shopify-laravel-starter.git my-app && cd my-app
composer install && cp .env.example .env && php artisan key:generate && php artisan migrate
php artisan test
shopify app dev --reset        # links a Partner app, opens a tunnel, installs on your dev store
php artisan queue:work         # in another terminal, for webhook jobs
```

## Claude Code ready

Open the repo in Claude Code and ask in plain words: "show the last 10 orders on the home page", "react to orders/create", "add a paid plan", "deploy to my server". The repo carries everything Claude needs:

- `CLAUDE.md`: how the app fits together and the rules (always use the official package for security, never trust the shop from the URL, privacy webhooks cover every table).
- Skills: `add-shopify-feature`, `add-webhook-topic`, `set-up-billing`, `run-and-deploy`.
- Agent: `shopify-app-reviewer` checks verification, tokens, webhooks, scopes and privacy handling.
- Hooks: block dangerous commands and secret leaks, protect `.env` and lock files, lint every PHP file Claude edits.

Pair it with Shopify's official AI Toolkit plugin for Claude Code so Claude can search shopify.dev and validate GraphQL and Polaris code against your API version.

## Project layout

```
routes/shopify.php                         stateless Shopify routes (App Home, API, webhooks)
app/Http/Middleware/VerifyShopifyAppHome   verify + token exchange/refresh + security headers
app/Http/Middleware/RequireShopifyPlan     optional plan gate (Shopify App Pricing)
app/Shopify/AdminApi                       Admin GraphQL from requests or jobs
app/Shopify/AccessTokenStore               encrypted token storage
app/Http/Controllers/WebhookController     one endpoint, verify, dedupe, queue
app/Jobs                                   uninstall cleanup, privacy webhooks
resources/views/app-home.blade.php         App Bridge + Polaris web components page
shopify.app.toml                           scopes, Direct API access, webhook subscriptions
```

## Before the App Store

Request only the scopes you use, extend `HandleComplianceRequest` for every table with customer data, test install, uninstall and reinstall on a development store, and run a pre-submission review (for example the `shopify-app-review-check` skill from [claude-code-skills](https://github.com/sonuyadav51/claude-code-skills)).

## License

MIT. Made by [Sonu Yadav](https://sonuyadav.in). Notes on running apps in production: [Building Shopify apps that survive production](https://sonuyadav.in/articles/shopify-app-best-practices/).
