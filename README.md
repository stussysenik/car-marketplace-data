# Timeless

A car marketplace ranking each model by what it costs to keep running to 200,000 km.

**Reviewed 2026-11-27** · 2026-08-20 → 2026-08-22 · 5 commits

- **What it is** — PHP and SQLite pages with htmx, Alpine.js and Python scrapers under Compose
- **Focus** — pricing longevity instead of purchase price
- **Learning outcome** — compare repair profiles, projections and live Prague asking prices in one feed
- **Innovation** — `./serve` reclaims an occupied port itself, so no manual process hunt precedes a demo
- **Build** — 2 days, 5 commits

## Screenshots / evidence

No captured visual surface — server-rendered pages have no committed capture

## Run

```bash
./serve
PORT=9000 ./serve
docker compose up
docker compose up app
docker compose run scheduler python /scrape/sbazar.py
flyctl launch
flyctl deploy
flyctl secrets set APP_URL=https://your-app.fly.dev
docker build -t timeless . && docker run -p 8080:8080 -e APP_URL=https://your-host timeless
```

## Details

- `APP_URL` is the only env var; leaving it unset keeps links relative in local dev
- A health route reports uptime and data integrity; scrapers run every six hours
