---
name: set-up-billing
description: Use when the user wants to charge merchants for the app (plans, free trial, paid tiers) or gate features behind a plan. Sets up Shopify App Pricing plans and turns on the plan check that sends merchants to the plan selection page.
---
# Set up billing

This starter uses Shopify App Pricing (Shopify hosts the plan selection page and handles approval).

## Steps
1. **Create the plans** in the Partner Dashboard (app, Distribution, pricing): names, prices, trial days. Use the Shopify AI Toolkit `app-pricing` topic for current options.
2. **Find the app handle** (the app's URL handle in the Partner Dashboard) and set in `.env` (ask the user to edit `.env` themselves):
   ```
   SHOPIFY_REQUIRE_PLAN=true
   SHOPIFY_APP_HANDLE=your-app-handle
   ```
3. **How the gate works**: `RequireShopifyPlan` runs after `VerifyShopifyAppHome`, checks `currentAppInstallation.activeSubscriptions`, and when empty uses the package's `appHomeParentRedirect` to open `https://admin.shopify.com/store/{store}/charges/{app_handle}/pricing_plans`.
4. **Plan-specific features**: read the active subscription `name` in a controller and show or hide features; check limits on the server, never only in the UI.
5. **Test** on a development store (test charges). Check reinstall, plan change and cancel flows.

## Pitfalls
- Do not build your own charge flow on top of App Pricing plans.
- Never show plan prices that differ from what Shopify shows.
