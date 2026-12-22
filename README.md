# Statamic template

A minimal, unstyled Statamic 6 site using the [Cottontail Statamic kit](https://github.com/Cottontail-Creative/statamic-kit).
It starts with home `/`, a content page `/about`, one dated entry `/blog/welcome`,
a privacy policy at `/privacy` and a custom 404. Tailwind is installed through Vite; the fixture has no component
library, design tokens or client-side behavior. SEO Pro supplies metadata and the sitemap.

This repository is a GitHub template: copying it creates an independent site.
Template updates do not propagate into existing sites. Kit releases and the shared
CI workflow reach sites through Renovate.

## Create a site

Check `gh auth status` first: `aidanweltner` must be the active account. From the
Cottontail workspace, substitute the new repository name:

```sh
gh repo create Cottontail-Creative/example-com --private --template Cottontail-Creative/statamic-template
git clone aidanweltner:Cottontail-Creative/example-com.git sites/herd/example-com
cd sites/herd/example-com
```

Add the site to the workspace's `sites.yaml` as `type: cms`. Follow the workspace
rules and the site's migration plan before replacing fixture content or deploying.

## Local setup

Use Herd PHP 8.4, Composer, Node 24 (`.nvmrc`) and pnpm 12 (the exact version is
in `package.json`). No database or external service is required. The skeleton is
`statamic/statamic` v6.5.6; application versions are locked in `composer.lock`.

```sh
herd composer install
cp .env.example .env
herd php artisan key:generate
nvm use
corepack enable
pnpm install --frozen-lockfile
pnpm build
herd php vendor/bin/pest
herd php artisan serve --host=127.0.0.1 --port=8000
```

Only copy `.env.example` on first setup. Its `APP_URL` is `http://localhost:8000`.
Run `pnpm dev` in another terminal while editing frontend files. To create a local
editor, run `herd php please make:user`, then visit `/cp`. Credentials stay local.

In this workspace, sites under the already parked `sites/herd/` path are also
available as `<folder>.test`; set `APP_URL` accordingly. The kit template itself
can run through `artisan serve`. Do not change Herd links, parked paths, PHP
versions or global settings as part of setup.

The checked-in example enables the local CP, uses preview protection and disables
static caching so content changes appear immediately. When changing environment
settings, clear cached config. If full caching was previously enabled, clear it
before switching strategies so old HTML cannot bypass PHP:

```sh
herd php artisan config:clear
STATAMIC_STATIC_CACHING_STRATEGY=full herd php please static:clear
herd php artisan optimize:clear
```

## Environment variables

`SITE_ENV` controls indexing independently of Laravel's `APP_ENV`. Only the exact
value `production` disables the kit's preview protection. Unset, empty, `preview`
and differently cased values stay protected. The kit injects `noindex, nofollow`
into HTML, including full-cache files, and serves disallow-all `/robots.txt`.
Crawler directives do not replace access control.

| Variable | Local editing | Public runtime | Forge editing CP |
| --- | --- | --- | --- |
| `SITE_ENV` | `preview` | `preview` until approved cutover; then `production` | `preview` |
| `GA4_MEASUREMENT_ID` | Empty | The site's GA4 measurement ID, or empty for no analytics; only rendered when `SITE_ENV=production` | Empty |
| `APP_ENV` | `local` | `production` | `production` |
| `APP_DEBUG` | `true` | `false` | `false` |
| `APP_URL` | Local origin | Actual public origin, including Cloud's preview origin before cutover | CP origin |
| `APP_KEY` | Generate locally | Set securely per deployment | Set securely per deployment |
| `CP_ENABLED` | `true` | Explicitly `false` | `true` |
| `STATAMIC_PRO_ENABLED` | `false`, or `true` for local Pro development | `false` for this Core-compatible frontend | `true`, with a site license |
| `STATAMIC_LICENSE_KEY` | Not needed for local trial | Required if using licensed Pro here | Required site license |
| `STATAMIC_STATIC_CACHING_STRATEGY` | Literal `null` | `full` | Literal `null` (caching disabled) |
| `CACHE_STORE` / `SESSION_DRIVER` | `file` | `file` | `file` |
| `QUEUE_CONNECTION` | `sync` | `sync` | `sync` for the zero-delay setup below |
| `MAIL_MAILER` | `log` | Configure only if the site needs outbound mail | Configure if password-reset mail is required |

The kit defaults CP and Pro off and static caching to `full`; `.env.example`
overrides CP/caching for local use. Its names are `CP_ENABLED` and
`STATAMIC_PRO_ENABLED`; there is no `STATAMIC_CP_ENABLED` setting. Keep revisions,
GraphQL and the REST API off unless deliberately needed. Configure production
mail and addon license credentials through deployment secrets, never in Git.

Do not restore `public/robots.txt`: a web server would serve it before the kit's
route. A regression test enforces its absence. The kit serves disallow-all on
previews and allow-all in production, with an absolute `Sitemap:` line pointing
to `/sitemap.xml`. Set `COTTONTAIL_SITEMAP_URL` to override that sitemap URL
(`cottontail-kit.robots.sitemap` in config). A site taking over robots routing can
disable `cottontail-kit.robots.enabled`; keep its policy in application routes,
never a static `public/robots.txt` file.

Changing `SITE_ENV` requires clearing/rebuilding configuration, routes and full
HTML caches before serving the new environment. Never share cached HTML between
production and previews.

## Editing, SEO and tests

Pages and blog entries live under `content/collections/`; blueprints and Antlers
templates live under `resources/`. The layout renders `{{ seo_pro:meta }}`.
Entry-specific SEO values are nested under `seo`, for example `seo.description`.
Configure site/collection defaults in SEO Pro's CP screens; migrate existing SEO
deliberately, preserving URLs or adding redirects. Each live site needs its own
paid addon license. See [SEO Pro documentation](https://statamic.com/addons/statamic/seo-pro/docs).

```sh
herd composer validate --strict
herd composer audit
herd composer lint
pnpm build
SITE_ENV=preview herd php vendor/bin/pest --fail-on-warning
SITE_ENV=production herd php vendor/bin/pest --fail-on-warning
```

The sitemap smoke test uses the kit's `SmokeTestsSitemap` trait to request every
sitemap URL through the test kernel and require HTTP 200. Keep it: `static:warm`
can exit successfully even when an individual request failed. Fixture tests also
check rendered metadata, canonicals and the 404 response.

The shared CI runs Composer audit, Pint, Pest, the frontend build and the
static-cache preview-protection check in preview and production modes. CP and Pro
are disabled in ordinary tests. Lighthouse runs by hand for migration and
production checks per the workspace [docs/testing.md](../../docs/testing.md).

To reproduce the authenticated CP Git integration proof locally:

```sh
bash scripts/verify-git-integration.sh /private/tmp/statamic-template-proof
```

This needs Herd and Git. It creates a new temporary checkout and bare remote,
enables Pro and synchronous automatic Git commits only there, sends a CP content
save, and checks the pushed commit and `[BOT]` deploy early exit. It prints the
disposable paths and commit evidence and leaves them for inspection. It does not
push to GitHub or change the source checkout. Run it through this script, not by
invoking the Integration test directly. Ordinary Pest runs exclude that directory.

## Privacy policy

`/privacy` is a standard privacy policy, written in plain English and linked from
the layout footer. The entry is `content/collections/pages/privacy.md` and the
text lives in `resources/views/privacy.antlers.html`. Nothing in it names a
business: each site fills in the `privacy` global set (CP: **Globals → Privacy**,
file: `content/globals/default/privacy.yaml`, blueprint:
`resources/blueprints/globals/privacy.yaml`).

| Field | What to enter |
| --- | --- |
| `owner_name` | The person or business responsible for the site, as the policy should name it |
| `contact_url` | The page visitors use to reach the owner, for example `/contact`. The policy links here; it never prints an email address |
| `effective_date` | The date the policy took effect. Update it whenever the text changes |
| `uses_contact_form` | On when the site has a form that sends messages to the owner |
| `uses_turnstile` | On when forms are protected by Cloudflare Turnstile |

Sections for services that are off disappear. The analytics section (Google
Analytics in the automatic-collection, cookies, providers, retention and
opt-out text) appears only when the `services.google_analytics.measurement_id`
config value is set, which the [Analytics](#analytics) setup fills from the
`GA4_MEASUREMENT_ID` environment variable, so sites without an ID never mention
analytics. The page reads nothing from the request, so it is safe
under full-measure static caching. SEO Pro takes its title from the entry and its
description from `seo.description`. The fixture values (`Example Owner`, a
contact URL of `/about`) are placeholders: replace them before cutover. Review
the text with the client; the page does not add a cookie-consent banner.
`tests/Feature/PrivacyPolicyTest.php` checks that the page renders, that each
section toggles, and that no email address appears.

## Analytics

`resources/views/partials/analytics.antlers.html`, included in the layout
`<head>`, emits the standard Google Analytics 4 tag: the async `gtag.js` script
plus the inline `dataLayer` / `gtag('js')` / `gtag('config', ID)` snippet. It
renders only when both hold:

- `cottontail-kit.site_env` is exactly `production` (the kit's reading of
  `SITE_ENV`), and
- `services.google_analytics.measurement_id` is non-empty. `config/services.php`
  fills it from `GA4_MEASUREMENT_ID`.

The gate is `SITE_ENV`, never `APP_ENV`: Laravel Cloud previews run with
`APP_ENV=production`, so an `APP_ENV` check would track every preview visit.
Previews, the Forge CP and local work emit nothing even with an ID set, and a
production site without an ID emits nothing. The ID is escaped in both the
script URL and the inline snippet. The partial reads config only, so it is safe
under full-measure caching; clear cached config and static HTML after changing
either variable. Set `GA4_MEASUREMENT_ID` through deployment secrets, and expect
the privacy policy's analytics section to appear with it.
`tests/Feature/AnalyticsTest.php` covers production with an ID, previews with
`APP_ENV=production`, production without an ID and escaping.

## Forms and full-measure caching

Exclude pages containing Statamic forms from full-measure static caching.
Otherwise the post-submit redirect can serve cached HTML, so flashed success
messages and validation errors never render. In `config/statamic/static_caching.php`,
set the exclusion to the site's actual form URL, for example:

```php
'exclude' => [
    'class' => null,
    'urls' => ['/contact'],
],
```

Alternatively, wrap the form's dynamic feedback in `{{ nocache }} ... {{ /nocache }}`.
After changing exclusions, clear existing static HTML with `php please static:clear`.
Verify both a successful submission and validation errors after a cached-page visit.
The aidanweltner-com pilot (commit `0249423`, `tests/Feature/ContactFormTest.php`)
confirmed the exclusion approach.

## Laravel Cloud public runtime

This is a deployment runbook, not an instruction to change hosting while building
the template. Workspace agents use only the Laravel Cloud MCP and first read its
`prepare-laravel-application`, `environment-variables` and `deploy-application`
skills. No database, cache service, bucket or WebSocket resource is required.

1. Create one application named exactly like the site repo. Use a `production`
   environment tracking `main`, the smallest Flex instance, hibernation on,
   and autoscaling **None** on one instance. Serve the PHP application from `public/`.
   Set Cloud's PHP version to match `composer.json` and Node to match `.nvmrc`;
   use the exact `packageManager` pnpm pin.
2. Configure the public-runtime variables above, initially `SITE_ENV=preview` and
   `APP_URL` equal to Cloud's assigned origin. Keep `CP_ENABLED=false` explicit.
   Provide `APP_KEY` securely. Set the environment's response-header robots tag
   to `noindex, nofollow` until cutover; this also protects non-HTML preview responses.
3. Use this build command, in order, and leave the deploy command empty:

   ```sh
   composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
   corepack enable
   pnpm install --frozen-lockfile
   pnpm build
   php artisan optimize
   php please stache:warm
   ```

   Configure the web server's full-measure cache rewrite behavior as described in
   [Statamic static caching](https://statamic.dev/static-caching). Do not put
   `php please static:warm` in the build: a first build cannot warm an unreachable URL.
4. Verify preview HTML includes noindex/nofollow, robots disallows all, non-HTML
   responses carry the robots header, and `/cp` returns 404.
5. At cutover, with Aidan's go-ahead for that site, follow the MCP
   `add-custom-domain` skill with `cloudflare_strategy: dns_proxy`,
   `allow_downtime: false`, and `www_redirect: www_to_root`. Add Cloud's
   `_acme-challenge` CNAMEs as **DNS-only** and wait for SSL verification.
   Keep those records DNS-only permanently for certificate renewal.
6. Set `SITE_ENV=production`, set `APP_URL` to the production HTTPS apex,
   restore the response-header robots tag to `index, follow`, and deploy.
   Then switch the apex and `www` to proxied CNAMEs targeting `to.laravel.cloud`.
   Follow workspace DNS guardrails: export before changes, verify and record after;
   Aidan handles DNS when the zone is outside the authorized account.
7. Turn off Cloud's vanity domain and remove any client preview hostname with
   Aidan's go-ahead. Verify the certificate, HTTP and www redirects, live URLs,
   sitemap, form feedback and absence of production noindex directives.

Only production may be indexable. Preview environments use their own URL and
independent caches. This template has no GitHub Actions deployment job.

## Forge CP checklist

These are setup tasks for the licensed editing server. Aidan owns the server,
domain/DNS, Cloudflare zone and Access policy. The template does not provision them.

- [ ] License **Statamic Pro for every live editing CP** and license the site's SEO
  addon. Set `STATAMIC_PRO_ENABLED=true` and `STATAMIC_LICENSE_KEY` securely. Git
  automation is a Pro feature; see [licensing](https://statamic.dev/getting-started/licensing)
  and [Git automation](https://statamic.dev/control-panel/git-automation).
- [ ] Set up a PHP 8.4 Forge site with an ordinary, persistent checkout and `public/`
  web root. The kit stub rejects release-directory deployments because pending CP
  edits must remain in the same checkout. Use Node 24/pnpm 12 to build assets.
- [ ] Arrange the `cp.` hostname, certificate and Cloudflare Access through Aidan.
  Set `APP_URL` to that origin, `APP_ENV=production`, `APP_DEBUG=false`,
  `SITE_ENV=preview`, `CP_ENABLED=true`, and
  `STATAMIC_STATIC_CACHING_STRATEGY=null` to disable caching on the editing server.
- [ ] Give the server a write-enabled deploy key for this one site's repository.
  Check out `main` with an `origin/main` upstream. The server needs working Git
  identity settings and write access to tracked content and storage directories.
- [ ] Install Composer dependencies and build Vite assets. Create the site's editor
  through `php please make:user` and configure mail if password reset is needed.
- [ ] Configure the Git variables below. Keep the template's `[BOT]` commit subject
  prefix and review `config/statamic/git.php` tracked paths for any new content/addon
  storage. Never include `.env`, keys, logs or caches in those paths.
- [ ] Copy `vendor/cottontail/statamic-kit/stubs/deploy.sh` into the Forge deploy
  script. Add the site's pnpm install/build at its marked frontend-build location.
  The stub exits for `[BOT]`; otherwise it flushes pending CP changes with
  `please git:commit` and stops if that command is unavailable or leaves uncommitted
  changes. It pulls with rebase, pushes any remaining local commits, installs
  dependencies and clears caches. It warms static pages only when a caching
  strategy is configured; the uncached CP setup skips warming.
- [ ] Make a test CP save, confirm its `[BOT]` commit reaches GitHub and the public
  Cloud deployment updates. Confirm the Forge deploy for that subject exits early.
  Resolve rejected pushes or rebase conflicts explicitly; never force-push or reset
  away pending edits. Back up the persistent checkout and non-Git assets.

| Git variable | Zero-delay CP setup | Purpose |
| --- | --- | --- |
| `STATAMIC_GIT_ENABLED` | `true` | Enable integration; leave false on public Cloud |
| `STATAMIC_GIT_AUTOMATIC` | `true` | Commit content saves automatically |
| `STATAMIC_GIT_PUSH` | `true` | Push the resulting commits |
| `STATAMIC_GIT_DISPATCH_DELAY` | `0` | Delay in **minutes**; sync queues cannot delay |
| `STATAMIC_GIT_QUEUE_CONNECTION` | `sync` | Explicit queue connection |
| `STATAMIC_GIT_USER_NAME` | Set per deployment | Fallback commit author name |
| `STATAMIC_GIT_USER_EMAIL` | Set per deployment | Fallback author address; do not commit real addresses here |
| `STATAMIC_GIT_BINARY` | Optional; defaults to `git` | Override the executable path if needed |

Authenticated users supply commit authors by default. Set nonempty
`STATAMIC_GIT_USER_NAME` and `STATAMIC_GIT_USER_EMAIL` on the CP server, or leave
both unset to use the template's `Content Bot <content-bot@example.invalid>`
fallback. Blank values override the fallback and can make Git commits fail.
For delayed/coalesced commits, configure a queue supporting delays
and its worker before choosing a nonzero delay. The template has no `content:sync`
command. Any local-only Core site can enable Pro locally for CP features, but its
public frontend must not depend on Pro-only multisite, REST or GraphQL features.

## Swap SEO Pro for Aardvark SEO

Do this in the new site's repository with its own addon license, before cutover
or as a separately reviewed SEO change. The kit does not depend on either addon.

```sh
herd composer remove statamic/seo-pro
herd composer require 'justkidding96/aardvark-seo:^6.0'
herd php artisan vendor:publish --provider='Justkidding96\AardvarkSeo\ServiceProvider'
```

Replace `{{ seo_pro:meta }}` with `{{ aardvark-seo:head }}`. Add Aardvark's body
and footer tags in the locations specified by its [documentation](https://statamic.com/addons/justkidding96/aardvark-seo/docs).
Migrate entry/default SEO values and redirects explicitly; the two addons' stored
fields are not interchangeable. Review generated titles, descriptions, canonicals,
robots directives and `/sitemap.xml` against the old output.

For CP Git synchronization, add `storage_path('statamic/addons/aardvark-seo')` to
`config/statamic/git.php` paths. Adjust `storage/statamic/.gitignore` so the parent
and addon data directory can be tracked while other storage stays ignored:

```gitignore
/*
!/.gitignore
!/addons/
/addons/*
!/addons/aardvark-seo/
```

Review the staged addon data for credentials and private content. Update the
SEO-specific fixture assertions and addon-removal job for the chosen addon; retain
the sitemap trait, static robots-file guard and preview/full-cache assertions.
Run preview and production checks, including a fresh-checkout build. The template
proves SEO Pro and no-addon operation; it does not claim an Aardvark migration has
been executed. No addon swap should change the kit's preview behavior.

## Dependencies and releases

The Composer repository entry includes both `type: vcs` and the name
`cottontail/statamic-kit`, which lets Renovate identify the public Git dependency.
The kit constraint is `^1.0.0`, with its resolved release recorded in
`composer.lock`; shared CI uses the exact `@v1.0.0` tag. No tokens are needed to
install the public kit. Keep Composer's stable minimum stability and update the
lockfile when changing the kit constraint.

`renovate.json` extends `github>Cottontail-Creative/renovate-config`. Keep both
lockfiles, `.nvmrc`, the exact pnpm packageManager pin and the shared CI caller.
See [CHANGELOG.md](CHANGELOG.md) and [RELEASING.md](RELEASING.md).
