# Timeless — know the car you buy

Know the cost before you commit. Every car is ranked by what it may cost to keep
alive to **200,000 km** — common failures, researched repair costs, longevity,
and price context. Browse free; the one-time Buyer Decision Report is 299 Kč.

## Run it

```sh
./serve
```

It takes the port back automatically if something's already there — no
manual `kill` hunting. Override with `PORT=9000 ./serve`.

No build step. No framework. No dependencies. PHP + Alpine.js + htmx + Tachyons.

## Build a static site (SSG)

Pre-render the magazine home and all 208 car pages to plain HTML in `dist/` —
then deploy to any static host (Netlify, GitHub Pages, a CDN, a USB stick) with
**no PHP at runtime**:

```sh
php build.php            # → dist/  (index.html + 208 /car/X/ pages + assets)
php build.php --serve    # build, then preview at localhost:8900
```

The magazine deck works fully offline: it reads an embedded JSON payload and runs
a vanilla CoverFlow controller (pure CSS 3D transforms), so no PHP, htmx, or
Alpine is needed to browse. URLs are emitted clean and root-relative (`/car/X/`),
so the output runs at any depth with no rewrite rules.

Tune parallelism with `BUILD_JOBS` (defaults to CPU count, capped at 8):

```sh
BUILD_JOBS=16 php build.php
```

## Magazine mode

The home feed now defaults to **magazine** — a 3D CoverFlow surface where every
car is a full-bleed "spread" you flip through (arrows, wheel, touch, or click).
Toggle the classic views with the pills in the header:

- `/`              — live filterable feed (magazine · list · gallery · table)
- `/car.php?id=`   — repair profile · projection · sourcing · similar cars
- `/analytics`     — market trends · common repairs · best value
- `/api/cars`      — JSON list (same filters as the UI)
- `/api/car.php?id=` — JSON single car + projection + similar + sourcing
- `/api/analytics` — market stats
- `/health`        — uptime + data-integrity check
- `/openspecs`     — browse specs & changes

## Run with Docker (app + scheduler)

```sh
docker compose up
```

The app runs on port 8080. The scheduler container runs the Python scrapers
every 6 hours. SQLite file lives in a shared volume.

```sh
# app only
docker compose up app

# run scrapers manually
docker compose run scheduler python /scrape/sbazar.py
```

## Deploy

One command to a public URL (Fly.io):

```sh
flyctl launch
flyctl deploy
```

Set `APP_URL` so car links are absolute in production:

```sh
flyctl secrets set APP_URL=https://your-app.fly.dev
```

Or run anywhere PHP 8.x is available — the same artifact, no code changes:

```sh
# built-in server (auto-reclaims port)
./serve

# Docker
docker build -t timeless . && docker run -p 8080:8080 -e APP_URL=https://your-host timeless
```

`APP_URL` is the only env var. When unset (local dev), all links are relative.
When set, car detail links, the API callout, and the JSON `url` field are absolute.

## The philosophy

*Zen and the Art of Motorcycle Maintenance*, applied to cars. Preventive care.
Knowing your machine. The cars engineered to be tended to and to last —
**timeless** over trendy. CNC-grade precision in the data, not guesswork.

## Stack

Vanilla PHP · Alpine.js (client state) · htmx (server interactivity) ·
Tachyons (tokens, CDN) · vanilla JS · SQLite · Python scrapers · Docker Compose.

## Honest bound

- Scraped data is as fresh as the last scrape (every 6h for cars, daily for parts).
- Repair costs are researched estimates; longevity is model-derived, not per-VIN.
- See `openspec/` for full capability specs and `CONTEXT.md` for domain language.

#### New notes

It'd be interesting if you could see:
```
<span class="tag tag--timeless></span>
```
If particularly you could like search css by its decorator or like definition
