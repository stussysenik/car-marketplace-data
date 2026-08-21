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

-- Indexes for common queries
CREATE INDEX IF NOT EXISTS idx_cars_make ON cars(make);
CREATE INDEX IF NOT EXISTS idx_cars_price ON cars(price_czk);
CREATE INDEX IF NOT EXISTS idx_cars_longevity ON cars(longevity_score);
CREATE INDEX IF NOT EXISTS idx_cars_scraped_at ON cars(scraped_at);
CREATE INDEX IF NOT EXISTS idx_repair_items_car_id ON repair_items(car_id);
CREATE INDEX IF NOT EXISTS idx_repair_items_category ON repair_items(category);
CREATE INDEX IF NOT EXISTS idx_market_stats_make_model ON market_stats(make, model);
CREATE INDEX IF NOT EXISTS idx_parts_price_history_part ON parts_price_history(part_name, scraped_at);
