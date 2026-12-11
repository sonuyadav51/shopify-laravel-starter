<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    {{-- App Bridge connects the page to the Shopify admin; Polaris web components make it look native. --}}
    <script src="https://cdn.shopify.com/shopifycloud/app-bridge.js" data-api-key="{{ $clientId }}"></script>
    <script src="https://cdn.shopify.com/shopifycloud/polaris.js"></script>
</head>
<body>
<s-page heading="{{ config('app.name') }}">
    <s-section heading="Your store">
        <s-paragraph id="summary">Loading store details...</s-paragraph>
    </s-section>

    <s-section heading="Products, straight from the Admin API">
        <s-paragraph>This number comes from the browser using Direct API access, with no server round trip.</s-paragraph>
        <s-paragraph id="direct">Loading...</s-paragraph>
    </s-section>

    <s-section heading="Next steps">
        <s-ordered-list>
            <s-list-item>Replace the example queries in app/Http/Controllers/AppHomeController.php.</s-list-item>
            <s-list-item>Add webhook topics in shopify.app.toml and handle them in WebhookController.</s-list-item>
            <s-list-item>Open this repo in Claude Code and ask it to add a feature: it knows the rules.</s-list-item>
        </s-ordered-list>
    </s-section>
</s-page>

<script>
    // App Bridge adds the session token to fetch calls to this app, so the server can verify them.
    fetch('/api/summary')
        .then((r) => r.ok ? r.json() : Promise.reject(r.status))
        .then((d) => {
            document.getElementById('summary').textContent =
                `${d.name} (${d.domain}), plan ${d.plan ?? 'unknown'}, ${d.products} products.`;
        })
        .catch(() => { document.getElementById('summary').textContent = 'Could not load the store details. Reload the page to try again.'; });

    // Direct API access (enabled in shopify.app.toml): the browser calls the Admin GraphQL API itself.
    fetch('shopify:admin/api/graphql.json', {
        method: 'POST',
        body: JSON.stringify({ query: 'query { productsCount { count } }' }),
    })
        .then((r) => r.json())
        .then((res) => { document.getElementById('direct').textContent = `${res.data.productsCount.count} products in this store.`; })
        .catch(() => { document.getElementById('direct').textContent = 'Direct API access is off. Set embedded_app_direct_api_access = true in shopify.app.toml.'; });
</script>
</body>
</html>
