# Capability: Real-Time SQLite Database & Scraping

## Purpose

Replace the static JSON file with a live, SQLite-backed database that grows via
web scraping of Prague car listings and parts catalogs. The database is the
single source of truth. The PHP app reads from it. Scrapers write to it.

## Architecture

```
┌─────────────┐     SQLite      ┌─────────────┐
│  Scrapers    │ ──────────────→ │  timeless.   │
│  (Python)    │    writes       │  db          │
└─────────────┘                 └──────┬──────┘
                                       │ reads
┌─────────────┐                 ┌──────┴──────┐
│  Frontend    │ ←────────────── │  PHP app     │
│  (htmx)      │    JSON API     │  (CarService) │
└─────────────┘                 └─────────────┘
```

## SQLite Schema

```sql
-- Core car table
CREATE TABLE cars (
  id TEXT PRIMARY KEY,
  make TEXT NOT NULL,
  model TEXT NOT NULL,
  trim TEXT,
  year INTEGER NOT NULL,
  mileage_km INTEGER NOT NULL,
  price_czk INTEGER NOT NULL,
  fuel TEXT NOT NULL,
  transmission TEXT NOT NULL,
  body_type TEXT,
  image_url TEXT,
  longevity_score INTEGER NOT NULL,
  avg_annual_repair_czk INTEGER NOT NULL,
  timeless INTEGER DEFAULT 0,
  timeless_note TEXT,
  scraped_at TEXT NOT NULL,         -- ISO 8601
  source_url TEXT,
  source_name TEXT                  -- 'sbazar', 'auto.cz', etc.
);

-- Individual repair/parts per car
CREATE TABLE repair_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  car_id TEXT NOT NULL REFERENCES cars(id),
  part TEXT NOT NULL,
  category TEXT NOT NULL,           -- 'engine','brakes','suspension','electrical','drivetrain','exhaust','body'
  trigger_km INTEGER NOT NULL,
  cost_czk INTEGER NOT NULL,
  labor_hours REAL,
  difficulty TEXT CHECK(difficulty IN ('DIY','shop')),
  source_urls TEXT,                 -- JSON array of URLs
  cost_trend TEXT CHECK(cost_trend IN ('rising','stable','falling')),
  aftermarket_cost_czk INTEGER,
  used_cost_czk INTEGER
);

-- Market analytics — materialized on each scrape
CREATE TABLE market_stats (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  make TEXT NOT NULL,
  model TEXT NOT NULL,
  year INTEGER NOT NULL,
  avg_price_czk INTEGER,
  min_price_czk INTEGER,
  max_price_czk INTEGER,
  total_listings INTEGER,
  computed_at TEXT NOT NULL
);

-- Scrape log
CREATE TABLE scrape_log (
  id INTEGER PRIMARY PRIMARY KEY AUTOINCREMENT,
  source TEXT NOT NULL,
  started_at TEXT NOT NULL,
  finished_at TEXT,
  cars_found INTEGER DEFAULT 0,
  cars_new INTEGER DEFAULT 0,
  cars_updated INTEGER DEFAULT 0,
  status TEXT DEFAULT 'running' CHECK(status IN ('running','success','error'))
);

-- Parts pricing history (for trend detection)
CREATE TABLE parts_price_history (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  part_name TEXT NOT NULL,
  source TEXT NOT NULL,
  price_czk INTEGER NOT NULL,
  scraped_at TEXT NOT NULL
);
```

## Requirements

### Requirement: SQLite as system of record
The system SHALL use a single SQLite database file (`timeless.db`) as the
authoritative data store. No JSON files in the application path.

### Requirement: Database auto-initialization
The system SHALL create the schema on first run if the database does not exist.
A migration system is unnecessary — a single `schema.sql` file is enough.

### Requirement: CarService reads from SQLite
The PHP `CarService` SHALL read from the SQLite database, not from a JSON file.
The existing function signatures (`load_cars`, `filter_cars`, `sort_cars`,
`project_to_target`, `similar_cars`, `car_facets`) SHALL be preserved — only
the data source changes.

### Requirement: Scraper writes to SQLite
The Python scraper SHALL insert/update cars in the SQLite database. Upsert
logic: if a car with the same `id` exists, update its `price_czk` and
`scraped_at`. Otherwise, insert.

### Requirement: Market stats materialization
After each successful scrape, the system SHALL recompute `market_stats` for
all make/model/year bands present in the database. This is a simple `GROUP BY`
query, fast even with thousands of rows.

### Requirement: Parts price history tracking
The system SHALL record every parts price observed by the scraper in
`parts_price_history`. A scheduled query computes trends (rising/stable/falling)
based on the last 90 days of data.

### Requirement: Scrape freshness API
The system SHALL expose a `/api/health` endpoint (existing) that also returns
`last_scrape_at` and `total_cars` from the database.

## Scraper Design

### Car listings scraper (Python, every 6h)
- Sources: sbazar.cz, auto.cz (start with sbazar — largest inventory)
- Output: upserts into `cars` table
- Rate limiting: 1 req/sec, respect robots.txt

### Parts pricing scraper (Python, daily)
- Sources: autodoc.cz, alza.cz
- Output: inserts into `parts_price_history`
- Only tracks parts that exist in `repair_items`

### Deployment
- Docker: the main PHP app + a separate `scheduler` container that runs the
  scrapers via cron. Single `docker-compose.yml` ties them together.
- The SQLite file lives in a shared volume.
