# Changelog

## Unreleased

## 1.1.0 - 2026-12-22

- Add a standard privacy policy page at `/privacy`, linked from a new layout
  footer, filled in from the `privacy` global set (owner name, contact page
  URL, effective date, contact form and Turnstile toggles). The analytics
  section appears only when `services.google_analytics.measurement_id` is
  configured; sections for unused services disappear, and no email address is
  ever printed. Covered by Pest feature tests.
- Add an optional GA4 partial (`resources/views/partials/analytics.antlers.html`,
  included in the layout head) that emits gtag.js only when
  `cottontail-kit.site_env` is exactly `production` and
  `services.google_analytics.measurement_id` (env `GA4_MEASUREMENT_ID`) is set.
  It is gated on `SITE_ENV`, not `APP_ENV`, so Laravel Cloud previews, which
  run with `APP_ENV=production`, emit nothing. The ID is escaped. Covered by
  Pest feature tests.

## 1.0.0 - 2026-12-22

- Use statamic-kit `^1.0.0` and ci `v1.0.0`, the post-pilot stable kits.

- Document form-cache exclusions and the pilot-proven Laravel Cloud build,
  preview robots header and DNS-proxied cutover sequence.

- Remove the duplicate SEO-addon removal CI job and preview HTML/cache, robots
  and editor-noindex tests; retain uncached 404 and public CP/Pro checks.
- Remove Lighthouse from CI; run it by hand per workspace docs/testing.md.
  These template-only changes do not update existing sites.
- Use the v0.1.0 Statamic kit release and exact shared CI tag, retaining stable
  Composer resolution and verifying the tagged kit in the CP Git integration proof.
- Pick up the kit's production robots endpoint, Laravel-route preview protection
  and deploy safety checks, with conditional static-cache warming on the CP server.
- Default the control panel off in site config and remove blank Git identity
  overrides so the nonempty bot fallback works for automated commits.
- Document local setup, environment variables, public deployment, the licensed
  Forge CP checklist, Git automation, verification and the Aardvark SEO swap.
- Prefix CP Git commits with `[BOT]` and add a disposable local proof of an
  authenticated CP save committing/pushing and the deploy stub exiting early.
- Remove the unused Unit suite declaration so Pest runs in fresh Git checkouts.
- Verify the production robots body and absolute sitemap URL in the fixture.
- Run the shared Statamic CI workflow for preview and production.
- Add unstyled home, content page, blog entry and 404 fixtures with SEO Pro
  metadata and sitemap smoke coverage using the kit's test trait.
- Initial Statamic 6 scaffold with Cottontail kit integration, PHP 8.4,
  Pest 5, Tailwind through Vite, and the static robots-file regression guard.
