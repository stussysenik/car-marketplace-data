## Why

The v1 demo (filterable listing, repair profiles, 200k km projection, profile-vector
similarity, JSON API) is built and verified locally — but a local-only demo cannot be
shown, shared, or sold. The whole thesis ("sell it fast, levelsio-style, build in
public") requires a **public URL** so a stranger can see the product land without
installing anything. Right now the moat (deterministic repair-cost intelligence) exists
but is invisible. Deploy makes it a demonstrable asset.

## What Changes

- Add a zero-config deploy target (static-friendly: PHP built-in server behind a cheap
  host, or export the API to a serverless function). Viewer stays Tachyons + htmx +
  Alpine via CDN — no build pipeline to provision.
- Add a `README.md` run section + one-command deploy (`flyctl`, `vercel`, or
  `php -S` behind a $5 VPS) so the project runs anywhere with one command.
- Wire a public `SITE_URL` so car detail links and the API callout are absolute URLs
  when deployed (currently relative/localhost).
- Add a minimal health endpoint (`/health`) for uptime checks.
- Seed data stays the source of truth; deploy does not depend on live scraping.

## Capabilities

### New Capabilities
- `public-deploy`: one-command deploy to a public URL, health check, absolute URL
  generation, and run-anywhere portability for the no-build PHP + CDN stack.

### Modified Capabilities
- *(none — v1 capabilities are unchanged at the spec level; deploy is purely delivery)*

## Impact

- `index.php` — detect environment (local vs deployed) for absolute URLs; add `/health`.
- `views/layout.php` — base URL for CDN/assets stays canonical.
- New `README.md` deploy section + optional deploy config (e.g. `fly.toml`,
  `vercel.json`, or Dockerfile). No new runtime dependencies; CDN assets unchanged.
- Out of scope: auth, DB, live scraping, custom domain/SSL config (later changes).
