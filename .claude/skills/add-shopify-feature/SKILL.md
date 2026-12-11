---
name: add-shopify-feature
description: Use when the user wants the app to show or change store data (products, orders, customers, metafields, inventory) or add a new page or API endpoint to the embedded app. Picks Direct API or server, writes the validated GraphQL, the route, the controller or page code, and tests.
---
# Add a Shopify feature

## Steps
1. **Write down the job** in one sentence and the data it needs. Check `shopify.app.toml` scopes; add only the scopes this needs (read_ before write_). Changing scopes needs `shopify app deploy` and merchant approval.
2. **Choose where the call runs:**
   - Simple reads shown on the page: Direct API from the browser, `fetch('shopify:admin/api/graphql.json', { method: 'POST', body: JSON.stringify({ query, variables }) })`. No server code.
   - Writes, anything with business rules or secrets, or background work: the server, via `AdminApi::forRequest($request, $query, $variables)` in a controller behind `shopify.app-home`, or `AdminApi::forShop($shop, ...)` in a job.
3. **Write the GraphQL** for API version 2026-10 (see `config/shopify.php`). Request only needed fields; paginate with `first`/`after`. Validate it with the Shopify AI Toolkit validator before using it (`validate.mjs --api admin --version 2026-10`). For mutations, always read `userErrors`.
4. **Server endpoint**: add the route inside the `shopify.app-home` group in `routes/shopify.php`; in the controller, return the package response when `! $result->ok`, otherwise JSON. The page calls it with plain `fetch('/api/...')`; App Bridge adds the session token.
5. **UI**: use Polaris web components (`s-page`, `s-section`, `s-button`, `s-text-field`, `s-banner`...) in the Blade view. Show loading and error states; confirm destructive actions with a modal.
6. **Tests**: a feature test for the route with a valid session token (see `tests/Feature/ShopifyTestCase.php::idToken`), and one with a bad token (401). Mock nothing in the package's security path.
7. Run `php artisan test`.

## Pitfalls
- Never read `shop` from the query string; use `$request->attributes->get('shopify')['shop']`.
- Mutations that return 200 can still fail: check `userErrors`.
- Bulk work over many records belongs in a queued job with bulk operations, not a page request.
