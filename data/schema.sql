-- Timeless Car Marketplace — SQLite schema
-- Auto-created on first boot. Do not edit manually.

PRAGMA journal_mode=WAL;
PRAGMA foreign_keys=ON;

-- Core car table
CREATE TABLE IF NOT EXISTS cars (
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
  exterior_color TEXT,
  image_url TEXT,
  longevity_score INTEGER NOT NULL,
  avg_annual_repair_czk INTEGER NOT NULL,
  timeless INTEGER DEFAULT 0,
  timeless_note TEXT,
  scraped_at TEXT NOT NULL,
  source_url TEXT,
  source_name TEXT,
  lat REAL,
  lng REAL
);

-- Provider registry and listing evidence. These tables are additive so the
-- existing cars projection remains compatible with the current viewer.
CREATE TABLE IF NOT EXISTS sources (
  source_key TEXT PRIMARY KEY,
  name TEXT NOT NULL,
  access_mode TEXT NOT NULL CHECK(access_mode IN ('open','partner','licensed','manual')),
  countries TEXT NOT NULL DEFAULT '[]',
  refresh_interval_minutes INTEGER,
  enabled INTEGER NOT NULL DEFAULT 1,
  configured_at TEXT NOT NULL,
  last_success_at TEXT
);

CREATE TABLE IF NOT EXISTS listing_observations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  car_id TEXT NOT NULL REFERENCES cars(id) ON DELETE CASCADE,
  source_key TEXT NOT NULL REFERENCES sources(source_key),
  observed_at TEXT NOT NULL,
  last_seen_at TEXT NOT NULL,
  availability TEXT NOT NULL CHECK(availability IN ('available','unavailable','unknown')),
  raw_ref TEXT,
  UNIQUE(car_id, source_key, observed_at)
);

CREATE TABLE IF NOT EXISTS listing_media (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  car_id TEXT NOT NULL REFERENCES cars(id) ON DELETE CASCADE,
  source_key TEXT REFERENCES sources(source_key),
  media_url TEXT NOT NULL,
  media_type TEXT NOT NULL DEFAULT 'image',
  provenance TEXT NOT NULL DEFAULT 'advert',
  status TEXT NOT NULL DEFAULT 'unverified' CHECK(status IN ('verified','unverified','missing','blocked')),
  license_note TEXT,
  position INTEGER NOT NULL DEFAULT 0,
  fetched_at TEXT,
  UNIQUE(car_id, media_url)
);

CREATE TABLE IF NOT EXISTS source_coverage (
  source_key TEXT NOT NULL REFERENCES sources(source_key) ON DELETE CASCADE,
  country_code TEXT NOT NULL,
  region TEXT,
  listing_count INTEGER NOT NULL DEFAULT 0,
  last_observed_at TEXT,
  status TEXT NOT NULL DEFAULT 'configured' CHECK(status IN ('configured','active','degraded','disabled')),
  PRIMARY KEY(source_key, country_code, region)
);

-- Individual repair/parts per car
CREATE TABLE IF NOT EXISTS repair_items (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  car_id TEXT NOT NULL REFERENCES cars(id) ON DELETE CASCADE,
  part TEXT NOT NULL,
  category TEXT NOT NULL CHECK(category IN ('engine','brakes','suspension','electrical','drivetrain','exhaust','body','other')),
  trigger_km INTEGER NOT NULL,
  cost_czk INTEGER NOT NULL,
  labor_hours REAL,
  difficulty TEXT CHECK(difficulty IN ('DIY','shop')),
  source_urls TEXT,  -- JSON array
  cost_trend TEXT CHECK(cost_trend IN ('rising','stable','falling')),
  aftermarket_cost_czk INTEGER,
  used_cost_czk INTEGER,
  UNIQUE(car_id, part)
);

-- Market analytics — materialized on each scrape
CREATE TABLE IF NOT EXISTS market_stats (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  make TEXT NOT NULL,
  model TEXT NOT NULL,
  year INTEGER NOT NULL,
  avg_price_czk INTEGER,
  min_price_czk INTEGER,
  max_price_czk INTEGER,
  total_listings INTEGER,
  computed_at TEXT NOT NULL,
  UNIQUE(make, model, year)
);

-- Scrape log
CREATE TABLE IF NOT EXISTS scrape_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  source TEXT NOT NULL,
  started_at TEXT NOT NULL,
  finished_at TEXT,
  cars_found INTEGER DEFAULT 0,
  cars_new INTEGER DEFAULT 0,
  cars_updated INTEGER DEFAULT 0,
  status TEXT DEFAULT 'running' CHECK(status IN ('running','success','error'))
);

-- Parts pricing history (for trend detection)
CREATE TABLE IF NOT EXISTS parts_price_history (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  part_name TEXT NOT NULL,
  source TEXT NOT NULL,
  price_czk INTEGER NOT NULL,
  scraped_at TEXT NOT NULL
);

-- Paid Buyer Decision Reports
CREATE TABLE IF NOT EXISTS report_requests (
  id TEXT PRIMARY KEY,
  car_id TEXT NOT NULL REFERENCES cars(id) ON DELETE CASCADE,
  email TEXT NOT NULL,
  amount_czk INTEGER NOT NULL,
  currency TEXT NOT NULL DEFAULT 'CZK',
  status TEXT NOT NULL DEFAULT 'pending' CHECK(status IN ('pending', 'paid', 'cancelled', 'refunded')),
  data_state TEXT NOT NULL DEFAULT 'demo_seeded',
  projection_version TEXT NOT NULL DEFAULT 'v1',
  created_at TEXT NOT NULL,
  paid_at TEXT
);

CREATE TABLE IF NOT EXISTS payments (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  request_id TEXT NOT NULL REFERENCES report_requests(id) ON DELETE CASCADE,
  provider TEXT NOT NULL DEFAULT 'stripe',
  provider_session_id TEXT,
  provider_event_id TEXT UNIQUE,
  status TEXT NOT NULL DEFAULT 'confirmed' CHECK(status IN ('pending', 'confirmed', 'failed', 'refunded')),
  amount_czk INTEGER NOT NULL,
  payload_json TEXT,
  paid_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS reports (
  id TEXT PRIMARY KEY,
  request_id TEXT NOT NULL UNIQUE REFERENCES report_requests(id) ON DELETE CASCADE,
  car_id TEXT NOT NULL REFERENCES cars(id) ON DELETE CASCADE,
  access_token TEXT NOT NULL UNIQUE,
  snapshot_json TEXT NOT NULL,
  generated_at TEXT NOT NULL,
  expires_at TEXT
);

CREATE TABLE IF NOT EXISTS operations_events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  type TEXT NOT NULL,
  severity TEXT NOT NULL DEFAULT 'info' CHECK(severity IN ('info', 'warning', 'error', 'critical')),
  payload_json TEXT,
  created_at TEXT NOT NULL,
  resolved_at TEXT
);

-- Indexes for common queries
CREATE INDEX IF NOT EXISTS idx_cars_make ON cars(make);
CREATE INDEX IF NOT EXISTS idx_cars_price ON cars(price_czk);
CREATE INDEX IF NOT EXISTS idx_cars_longevity ON cars(longevity_score);
CREATE INDEX IF NOT EXISTS idx_cars_scraped_at ON cars(scraped_at);
CREATE INDEX IF NOT EXISTS idx_listing_observations_car ON listing_observations(car_id, last_seen_at);
CREATE INDEX IF NOT EXISTS idx_listing_observations_freshness ON listing_observations(last_seen_at);
CREATE INDEX IF NOT EXISTS idx_listing_media_car ON listing_media(car_id, position);
CREATE INDEX IF NOT EXISTS idx_source_coverage_country ON source_coverage(country_code, status);
CREATE INDEX IF NOT EXISTS idx_repair_items_car_id ON repair_items(car_id);
CREATE INDEX IF NOT EXISTS idx_repair_items_category ON repair_items(category);
CREATE INDEX IF NOT EXISTS idx_market_stats_make_model ON market_stats(make, model);
CREATE INDEX IF NOT EXISTS idx_parts_price_history_part ON parts_price_history(part_name, scraped_at);
CREATE INDEX IF NOT EXISTS idx_report_requests_car ON report_requests(car_id);
CREATE INDEX IF NOT EXISTS idx_report_requests_email ON report_requests(email);
CREATE INDEX IF NOT EXISTS idx_reports_access_token ON reports(access_token);
CREATE INDEX IF NOT EXISTS idx_payments_request_id ON payments(request_id);

