# Statamic template

Minimal site scaffold based on Statamic skeleton v6.5.6, using PHP 8.4,
Node 24, pnpm 12, Pest 5 and the Cottontail Statamic kit.

```sh
herd composer install
cp .env.example .env
herd php artisan key:generate
nvm use
pnpm install --frozen-lockfile
pnpm build
herd php vendor/bin/pest
herd php artisan serve
```

Use `pnpm dev` in a second terminal for frontend development.
Local editing uses `CP_ENABLED=true`, `SITE_ENV=preview` and disabled static
caching. Pro is controlled only by `STATAMIC_PRO_ENABLED` and defaults off.
The kit defaults to full static caching when no override is set.

Do not restore `public/robots.txt`: it would bypass the kit's preview route.

During initial consumer validation the kit uses `dev-main`. The release
handoff changes this to `^0.1.0` and refreshes the lockfile after tagging.
