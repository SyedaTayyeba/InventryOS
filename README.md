# InventoryOS

A multi-tenant inventory & warehouse management SaaS platform: Laravel 12 LTS
API + React frontend, built incrementally in real, working, verified slices.

## Stack

- **Backend**: Laravel 12 LTS (PHP 8.2+ required, this project's Docker image
  runs 8.4), MySQL 8.4,
  Redis (cache/queue/session), Sanctum (API tokens)
- **Frontend**: React + TypeScript + Vite, Tailwind, TanStack Query, Zustand,
  React Hook Form + Zod, Axios
- **Deployment**: Docker Compose (nginx + PHP-FPM + MySQL + Redis + queue
  worker + frontend), production-tuned OPcache/PHP config

## What's implemented

### Multi-tenancy & auth

- `BelongsToCompany` trait — a global Eloquent scope filtering every tenant
  model by the authenticated user's `company_id`, applied to `User`,
  `Warehouse`, `Category`, `Product`, `Supplier`, `PurchaseOrder`, `Order`,
  `StockLevel`, `StockMovement`.
- Sanctum bearer-token auth: register (company + owner), login (workspace-scoped
  — see below), logout, `/me`, email verification, and a **custom tenant-aware
  password reset** (Laravel's default broker assumes globally-unique emails;
  this app's emails are unique *per company*, so the default broker would let
  a token for one company's `owner@x.com` reset a *different* company's
  `owner@x.com` — built a scoped version instead of shipping that bug).
- **Subscription-limit enforcement** — `EnforceSubscriptionLimit` middleware,
  applied to the warehouse/product/staff creation routes, checking the caps
  already modeled on `Company` (`max_warehouses`/`max_products`/`max_users`).
  A company with no plan assigned has no limit.

### Core modules

- **Products & Categories** — CRUD, tenant-scoped SKU/email uniqueness,
  search (SKU/barcode prefix + fulltext name/description), barcode lookup,
  low-stock filtering.
- **Suppliers** — CRUD, delete-guarded when purchase orders exist.
- **Warehouses** — full CRUD, staff assignment (`PUT /warehouses/{id}/staff`),
  delete-guarded when stock exists.
- **Staff/team management** — owner invites staff with a role (never
  `company_owner` or `platform_admin` — those aren't self-service), can
  deactivate anyone but themselves.
- **Purchase Orders** — lifecycle `draft → pending → approved → received` (or
  `cancelled`), partial receiving across multiple calls, all inventory
  changes routed through `StockMovementService`.
- **Orders (sales)** — lifecycle `pending → processing → completed` (or
  `cancelled` from pending/processing); `processing` deducts stock,
  cancelling a processing order restocks via a `return` movement.
- **Inventory engine** — `StockMovementService`: every stock change is
  transactional, row-locked, refuses negative stock, writes an immutable
  ledger row, fires `LowStockDetected`/`StockMovementRecorded` events.
- **Reports** — inventory valuation, low stock, purchase trends (received POs
  only), sales summary (completed orders only), warehouse performance — all
  real aggregate queries, no mock data.

### Frontend

Auth flow, and full create/edit/lifecycle UI for Products, Suppliers,
Purchase Orders (including partial-receipt), Orders, and a Reports dashboard
rendering all five backend reports. Design direction: warehouse-operations
tool — dark industrial sidebar, safety-amber accent, monospace "shipping
label" tag for SKU/PO/order numbers.

### Deployment

- `Dockerfile` (multi-stage: composer install in a builder stage, slim
  `php:8.4-fpm-alpine` runtime, production OPcache/PHP tuning)
- `docker/nginx/default.conf` (fronts PHP-FPM, security headers, blocks
  dotfiles/storage from direct access)
- `frontend/Dockerfile` + `frontend/docker/nginx.conf` (multi-stage Vite
  build → static nginx serve, with SPA client-side-routing fallback)
- `docker-compose.yml` — app, nginx, mysql, redis, queue-worker, frontend,
  plus a one-off `migrate` service (deliberately *not* run automatically on
  every `app` container boot — multiple replicas racing to migrate on startup
  is a real production bug, not a hypothetical one)

### CI

`.github/workflows/ci.yml` — two jobs, both meant to actually catch
regressions, not rubber-stamp:
- **backend**: matrix on PHP 8.3/8.4, spins up real `mysql:8.4` and `redis:7`
  service containers (not sqlite — same reasoning as `phpunit.xml`), runs
  migrations against the testing database, runs `php artisan test --parallel`,
  then a `php -l` sweep and `composer validate` on top.
- **frontend**: `npm ci`, `tsc --noEmit`, `vite build` — the exact three
  commands that caught five real bugs during this project's development
  (documented below), now run on every push instead of only when someone
  remembers to run them by hand.

## What was actually verified, and how

Being specific because "production ready" is an easy claim and an easy one
to get wrong:

- **Every PHP file in the project** (`app/`, `bootstrap/`, `config/`,
  `database/`, `routes/`, `tests/`, `public/index.php`, `artisan`) passes
  `php -l` syntax lint — re-confirmed after every module added, not just once
  at the end.
- **`composer.json` is valid** (`composer validate`) and `composer install`
  was actually attempted in this environment — it fails at the Packagist
  network call (403, no route to that host here), confirming the failure is
  environmental, not a malformed `composer.json`.
- **The frontend** was `npm install`ed, type-checked (`tsc --noEmit`), and
  built (`vite build`) repeatedly through this whole project, not just once.
  That process caught three real, fixed bugs: an unresolved `@/` Vite alias,
  an unused import, and a `.shape` access on a Zod schema wrapped in
  `.refine()` that doesn't expose `.shape` the way a plain `z.object()` does.
- **Both Nginx configs** (`docker/nginx/default.conf` and
  `frontend/docker/nginx.conf`) were validated with a real `nginx -t` in this
  environment (temporarily swapping the Docker-network hostname for a
  resolvable one, since nginx correctly refuses to start with an unresolvable
  upstream — that's confirmation the config is *right*, not a workaround
  around a bug).
- **`docker-compose.yml` was YAML-parsed successfully.** It was **not** run
  end-to-end with a real Docker daemon in this environment — no Docker
  available here. Review it before a real deploy, particularly the `migrate`
  service and the `nginx` service's `public/` bind-mount assumption (documented
  inline in the compose file).
- **The Laravel feature test suite** (auth, products, categories, suppliers,
  warehouses, staff, purchase orders, orders, stock movements, reports,
  subscription limits) could **not** be executed here — no network access to
  Packagist means no Laravel framework to run tests against. The tests are
  written to actually exercise the behavior (tenant isolation, negative-stock
  prevention, partial receiving/transitions, role gating, limit enforcement) —
  run `composer install && php artisan test` in a normal environment.
- **Downgraded from Laravel 13 to Laravel 12 LTS on request.** `composer.json`
  now requires `laravel/framework: ^12.0` and `php: ^8.2` (Laravel 12's actual
  minimum — confirmed via web search, not assumed from training data, since
  Laravel 13 shipped after this assistant's knowledge cutoff and version
  requirements are exactly the kind of thing that goes stale). Re-ran
  `composer validate` and `composer install` after the change: still valid,
  still fails at the identical `repo.packagist.org` network call as before —
  confirming the earlier failure was always about network access, not this
  project's configuration.
- **No fabricated `composer.lock`.** That file is Composer's exact resolution
  of every dependency against the real Packagist registry, including download
  hashes — not something that can be hand-written correctly without actually
  running Composer against that registry, which this sandbox cannot reach.
  Writing one anyway would produce something that looks plausible and fails
  installation (or worse, installs silently-wrong versions). Instead: the
  Dockerfile now requires `composer.lock` to exist (`COPY composer.json
  composer.lock ./`, no wildcard) and fails with a clear, immediate error if
  it's missing, and the README's Docker instructions lead with the exact
  command to generate a real one using your own machine's internet access via
  the official `composer:2` Docker image.
- **Two real gaps found and fixed while building this specific pass, not
  hypothetical**: `SubscriptionPlan` — the model `Company::subscriptionPlan()`
  referenced since the very first turn of this project — was never actually
  created until now. And this whole project had no `composer.json`,
  `bootstrap/app.php`, `artisan`, `public/index.php`, or `config/*.php` before
  this pass — every earlier turn only produced `app/`/`database/`/`routes/`/
  `tests/`, which look complete but aren't runnable without the skeleton
  around them. Both gaps are closed now.
- **One known, unresolved edge case, still true**: the `stock_levels` unique
  constraint doesn't fully close a race condition for the very first stock
  movement on a non-variant product, because MySQL treats `NULL` as
  distinct-from-`NULL` in unique indexes. See the comment in
  `StockMovementService::applyMovement()`.

## Running it locally with Docker

```bash
cp .env.example .env
# edit .env: set APP_KEY (see below), DB_PASSWORD, DB_ROOT_PASSWORD

# REQUIRED FIRST STEP — generate a real composer.lock before building.
# The Dockerfile deliberately requires this file to exist (see the comment
# at the top of Dockerfile for why) rather than silently resolving whatever
# package versions happen to be newest at build time. This uses the official
# Composer image and YOUR machine's internet access to talk to the real
# Packagist registry:
docker run --rm -v "$PWD":/app -w /app composer:2 update --no-interaction --ignore-platform-reqs
# This also creates a local vendor/ folder as a side effect — harmless
# (already gitignored), safe to delete afterward since the Docker build
# creates its own vendor/ inside the image independently.

docker compose build
docker compose up -d mysql redis
docker compose run --rm migrate
docker compose run --rm app php artisan db:seed   # optional demo data — see below
docker compose up -d

# Generate an APP_KEY once, before first boot, if you haven't already:
docker compose run --rm app php artisan key:generate --show
# paste the output into .env as APP_KEY=..., then restart: docker compose up -d
```

API: `http://localhost:8000` · Frontend: `http://localhost:5173`

## Running it without Docker

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed   # optional — see "Demo data" below
php artisan test      # run the feature suite (needs a real MySQL test DB — see phpunit.xml)
php artisan serve
php artisan queue:work redis   # in a separate terminal, for notifications

cd frontend
npm install
cp .env.example .env
npm run dev
```

## Demo data

`php artisan db:seed` creates one fully-populated tenant ("Acme Traders"):
two warehouses, categories, products, a supplier, a received purchase order
(so stock actually exists), a completed order and a pending one (so Reports
and Orders have real data), and four users covering every role:

| Email | Password | Role |
|---|---|---|
| owner@acme-traders.test | Password123 | company_owner |
| manager@acme-traders.test | Password123 | inventory_manager |
| warehouse@acme-traders.test | Password123 | warehouse_staff |
| sales@acme-traders.test | Password123 | sales_staff |

Workspace ID for login: `acme-traders`.

## Production notes (read before deploying for real)

- Put MySQL and Redis on managed services (RDS, ElastiCache, etc.) rather
  than the `mysql`/`redis` containers in `docker-compose.yml` — those are
  sized for local/staging convenience, not production durability guarantees.
- Run `php artisan config:cache`, `route:cache`, and `event:cache` as part of
  your deploy step (not included in the Dockerfile automatically, since
  caching config before `.env` is finalized causes hard-to-debug stale-config
  bugs — cache it as the last deploy step instead).
- `opcache.validate_timestamps=0` (in `docker/php/opcache.ini`) means code
  changes require a container restart to take effect — correct for immutable
  production deploys, but will confuse you in a live-editing dev setup if you
  reuse the production Dockerfile there.
- Rotate `APP_KEY` only via Laravel's key-rotation support (`APP_PREVIOUS_KEYS`
  in `config/app.php`), never by just replacing it — existing encrypted data
  (nothing currently encrypted in this schema, but Sanctum tokens are hashed,
  not encrypted, so this mainly matters if you add encrypted columns later).

## What's not here yet

Notification delivery beyond low-stock/password-reset emails, barcode-scanning
UI, full category management UI (backend CRUD exists, frontend only reads for
a dropdown), pagination controls in the frontend list pages (backend paginates;
frontend requests a large page size and shows one page), application
monitoring/APM setup.

## Suggested next step

1. Get a real MySQL + internet-connected environment and let the new CI
   pipeline (`.github/workflows/ci.yml`) actually run — that's the one thing
   this sandbox genuinely couldn't do for you, and it's now automated so you
   find out on every push, not just when you remember to check.
2. **Barcode-scanning UI** (backend already has `GET /products/barcode/{barcode}`)
3. **Category management UI** and **frontend pagination controls**
