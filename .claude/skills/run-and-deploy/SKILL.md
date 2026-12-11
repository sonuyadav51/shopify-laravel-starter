---
name: run-and-deploy
description: Use when the user wants to run the app against a Shopify development store, connect it to their Partner app, or deploy it to a server. Covers Shopify CLI dev, environment, queue worker, HTTPS and app deploy.
---
# Run and deploy

## Local development
1. Requirements: PHP 8.3+, Composer, Node, the Shopify CLI, a Partner account and a development store.
2. `composer install && cp .env.example .env && php artisan key:generate && php artisan migrate`
3. `shopify app dev` (first time: `shopify app dev --reset` to create or link the app). The CLI sets `SHOPIFY_API_KEY`, `SHOPIFY_API_SECRET` and the tunnel URL, runs `php artisan serve` from `shopify.web.toml`, and installs the app on your dev store.
4. Run a queue worker in another terminal: `php artisan queue:work` (webhook jobs).

## Production
1. Server with PHP 8.3+, a database (MySQL or PostgreSQL recommended), HTTPS on your domain.
2. Set `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, database, `SHOPIFY_API_KEY`, `SHOPIFY_API_SECRET` (from the Partner Dashboard, never committed).
3. `composer install --no-dev --optimize-autoloader && php artisan migrate --force && php artisan config:cache route:cache view:cache`
4. Keep a queue worker running (supervisor or systemd) and restart it on every deploy.
5. Set `application_url` in `shopify.app.toml` to your domain, then `shopify app deploy` to push scopes and webhook subscriptions.
6. Check: install on a dev store, open the app, uninstall and confirm the shop row is cleared, and watch the logs for webhook errors.
