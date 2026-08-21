# Design — Marketplace V2

## Architecture

```
┌──────────────────────────────────────────────────────────┐
│                    Docker Compose                        │
│                                                          │
│  ┌──────────────┐    ┌──────────────┐    ┌───────────┐  │
│  │  php-server   │    │  scheduler   │    │  shared    │  │
│  │  port 8080    │    │  (cron)      │    │  volume    │  │
│  │              │    │              │    │           │  │
│  │  reads SQLite│◄───│  writes to   │───►│  timeless │  │
│  │  serves API  │    │  SQLite via  │    │  .db      │  │
│  │  renders HTML│    │  Python      │    │           │  │
│  └──────────────┘    └──────────────┘    └───────────┘  │
└──────────────────────────────────────────────────────────┘
```

## Data Flow

### Read path
1. User requests `/` or `/api/cars`
2. PHP `CarService::load_cars()` queries SQLite
3. `filter_cars()`, `sort_cars()`, `car_facets()` operate on SQLite results
4. HTML partials rendered server-side, JSON for API

### Write path
1. Cron triggers `python /scrape/sbazar.py`
2. Scraper fetches pages from sbazar.cz
3. Parser extracts car data
4. Upsert into `cars` table
5. Recompute `market_stats`
6. Log run in `scrape_log`

### Freshness
- Car listings: every 6 hours
- Parts prices: daily
- Market stats: recomputed after each successful scrape
- Scrape log: every run

## Database: Migration Path

1. Export existing `data/cars.json` to SQLite on first boot
2. `CarService::load_cars()` opens the SQLite DB and runs `SELECT * FROM cars`
3. All existing filter/sort/project/similar functions work unchanged — they
   receive arrays, and `load_cars` returns the same shape
4. JSON file kept as fallback seed if DB is empty

## Frontend: Design System

### Theme application
```html
<html data-theme="dark">
```
- Inline script in `<head>` reads `localStorage.theme` and applies before CSS loads
- Theme toggle button in header, persists to localStorage
- Default: `prefers-color-scheme` media query

### Layout tokens
- `--font-sans`: Inter system stack
- `--font-mono`: SF Mono / Fira Code for all numbers
- `--space-1` through `--space-8`: 4, 8, 12, 16, 24, 32, 48px
- `--radius`: 2px (barely rounded)

### Feed layout
```
Header: timeless.  [theme] [/analytics] [/api/cars]
───────────────────────────────────────────────────
Filters: [longevity] [price] [make] [trans] [fuel] [body] [sort]
         [≡ list] [⊞ gallery]
───────────────────────────────────────────────────
┌─────────────────────────────────────────────────┐
│  Car row (list) or card (gallery)                │
│  ...                                             │
└─────────────────────────────────────────────────┘
───────────────────────────────────────────────────
Updated 3h ago · 847 cars · 312 today
```

### Gallery mode
- CSS Grid: `grid-template-columns: repeat(auto-fill, minmax(280px, 1fr))`
- Card: image on top, details below, compact
- No border, 1px `--border` separator
- Image placeholder: car initials on `--surface-2` background

### List mode
- Single column, full width
- Each row: text-only, no image
- 1px bottom border separator
- Monospace numbers for price, mileage, score

### Car detail layout
```
← back to all cars
───────────────────────────────────────────────────
[Car header: year, make, model, trim, mileage, ...]
[Price vs market] [Longevity] [Cost to 200k] [TCO]
───────────────────────────────────────────────────
[Repair items — expandable rows]
───────────────────────────────────────────────────
[Cost projection — year-by-year]
───────────────────────────────────────────────────
[Similar cars]
───────────────────────────────────────────────────
[Parts sourcing — grouped by category]
───────────────────────────────────────────────────
API: GET /api/car.php?id=...
```

### Expandable repair item
```
▶ Water pump                    engine · 150 000 km · 9 000 Kč
  ┌─────────────────────────────────────────────────────┐
  │  Category: engine                                   │
  │  Labor: 3.5h  ·  Difficulty: shop                   │
  │  Cost trend: stable                                 │
  │                                                     │
  │  Sources:                                           │
  │    autodoc.cz    8 200 Kč  ← cheapest               │
  │    alza.cz       9 100 Kč                           │
  │    partsouq.com  7 800 Kč                           │
  │                                                     │
  │  Alternatives:                                      │
  │    Aftermarket: 5 400 Kč                            │
  │    Used: 3 200 Kč                                   │
  └─────────────────────────────────────────────────────┘
```

## Similarity Score Transparency

Each similar car shows its score breakdown:
```
2015 Toyota Camry · score: 18.4
  cost proximity: +8.4  longevity: +4  transmission: +5  fuel: +1
```

## Analytics Page Layout

```
┌───────────────────────────────────────────┐
│  847 cars · avg 268 000 Kč · avg 78       │
│  longevity · 14 makes · updated 2h ago    │
├───────────────────────────────────────────┤
│  Price by make    │  Common repairs        │
│  ████████ Lexus   │  Brake pads  (23)      │
│  ██████   Toyota  │  Water pump (18)       │
│  █████    Honda   │  Catalytic (15)        │
│  ████     Škoda   │  Turbo     (12)        │
│  ████     BMW     │  DSG serv  (10)        │
├───────────────────┤  EGR valve  (9)        │
│  Longevity/make   │  DPF       (8)         │
│  Land Cru 97      │  Clutch    (7)         │
│  Camry   93       │  Timing    (6)         │
│  RX350   94       │  ...                    │
├───────────────────┴───────────────────────┤
│  Best value picks                          │
│  1. 2005 Toyota Land Cruiser · score: 2.11│
│  2. 2012 Lexus RX350     · score: 1.94   │
│  3. ...                                    │
└───────────────────────────────────────────┘
```

## API Surface (unchanged + new)

```
GET /api/cars                    → list (filtered, sorted)
GET /api/car.php?id=             → single car + projection + similar
GET /api/analytics               → market overview + trends
GET /api/health                  → uptime + last scrape + total cars
GET /api/repair-items?car_id=    → parts & sourcing for a car
```
