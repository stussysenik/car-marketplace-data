## Context

The Timeless app is a no-build, no-framework PHP app: `index.php` front controller,
`src/CarService.php` (pure functions over `data/cars.json`), Tachyons + htmx + Alpine
loaded from unpkg CDN, PHP built-in server for local runs. It works locally (verified:
listing, repair profiles, 200 km projection, profile-vector similarity, JSON API).

The blocker to "sell it fast / build in public" is that the product is invisible — it
only runs on localhost. The deploy must produce a **public URL** with the smallest
possible operational surface, no new runtime dependencies, and no build pipeline to
provision. Assets stay on the CDN; only the PHP app + JSON data ship.

## Goals / Non-Goals

**Goals:**
- One-command deploy to a public URL (`https://<host>/`).
- Run-anywhere portability: `php -S` locally, identical artifact in production.
- Environment-aware URLs: car detail links and the API callout are absolute when
  deployed, relative when local — no localhost links leaking into production.
- `/health` endpoint for uptime checks.
- Zero new runtime dependencies; CDN assets unchanged.

**Non-Goals:**
- Auth, accounts, DB, live auto.cz scraping, custom domain, multi-region, CI pipeline,
  asset vendoring/bundling, server hardening beyond defaults. (Each is a later change.)

## Decisions

### Decision 1 — Hosting: Fly.io primary, environment-agnostic runtime

**Chosen:** Fly.io via a minimal Dockerfile + `flyctl`, with the app itself remaining
host-agnostic (anywhere PHP 8.x runs: `php -S`, php-fpm+nginx, Fly, a $5 VPS).

**Alternatives considered:**
- *Vercel serverless PHP* — needs a serverless adapter layer; adds friction for a
  no-framework app and couples us to Vercel's function model. Rejected: more moving
  parts than the app itself.
- *Raw $5 VPS (Hetzner/DO)* — most control, but the user provisions nginx, php-fpm,
  TLS, hardening. Rejected for v1 deploy: ops overhead defeats "tonight."
- *Static export* — impossible; the API and projection are server-computed. N/A.

**Rationale:** Fly.io gives a free-tier public URL, auto TLS, a trivial Dockerfile, and
`flyctl deploy` in one command. The Dockerfile runs PHP's built-in server (matching
local dev exactly), so what you run locally is what ships. The app reads config from
env vars, so the same image runs locally, on Fly, or on a VPS without code changes.

### Decision 2 — Config via a single env var: `APP_URL`

**Chosen:** One env var, `APP_URL` (e.g. `https://timeless.fly.dev`). When set, the
front controller emits absolute URLs for car links and the API callout; when unset
(local dev), it emits relative URLs. Base-tag optional.

**Alternatives considered:**
- *`<base href>` tag* — fragile with htmx partial swaps and relative asset paths.
  Rejected.
- *Two separate vars (scheme + host)* — no benefit over one URL; more surface. Rejected.

**Rationale:** Single source of truth, trivial to set in Fly/local, no template logic
duplication.

### Decision 3 — `/health` as a dedicated route

**Chosen:** `/health` returns `200 OK` with a small JSON payload
(`{"status":"ok","cars":<count>}`), computed by loading the data file — so it also
proves the data path is readable.

**Rationale:** Uptime checks need a cheap, dependency-light endpoint; computing the car
count makes the check meaningful (catches a missing/broken `data/cars.json`).

## Risks / Trade-offs

- **[Risk] CDN dependency in production** → The entire UI depends on unpkg (Tachyons,
  htmx, Alpine). **Mitigation:** CDN is the explicit stack choice (zero build). If it
  becomes a resilience concern, a later change vendors the three files locally; the
  layout references them by relative path, so the swap is a one-line change per file.
- **[Risk] Built-in PHP server under real traffic** → `php -S` is single-threaded; fine
  for a demo/showcase, not for production load. **Mitigation:** acceptable for the
  "demonstrable asset" stage. Scaling to php-fpm+nginx is a later change (same app
  image, different Dockerfile CMD) — flagged as an open question, not solved now.
- **[Risk] Seed data drift** → `data/cars.json` is the source of truth and ships in the
  image; edits require a redeploy. **Mitigation:** correct for v1 (deterministic, sourced
  data). Live ingestion is a later change.

## Migration Plan

1. Add `APP_URL` handling + `/health` to `index.php` (image change only).
2. Add minimal `Dockerfile` + `README` deploy section.
3. `flyctl launch && flyctl deploy` → public URL.
4. Verify: `curl https://<host>/health`, open `/`, confirm car links are absolute.
5. **Rollback:** `flyctl rollback` (previous release) — stateless app, instant.

## Open Questions

- Exact host for v1: Fly.io (recommended) vs VPS — user to confirm; design supports both.
- Whether to vendor the 3 CDN assets now for resilience (recommend: defer; revisit if
  uptime matters). Layout already uses relative paths, so it's a one-line swap later.
- php-fpm vs built-in server for the shipped image (recommend: built-in server for v1
  simplicity; single-threaded is fine for a showcase).
