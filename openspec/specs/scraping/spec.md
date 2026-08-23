# Capability: scraping

## Purpose

A scheduled data pipeline that collects car listings and parts pricing from Prague
classifieds and parts catalogs, normalizes the data, upserts it into SQLite,
recomputes market statistics, and logs every run. The scraper is the write path —
the PHP app is the read path. Scrapes are atomic: data is marked fresh only after
parsing, upsert, and market-stat recomputation all succeed.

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

## Data Flow

1. Scheduler triggers a job (car listings every 6 hours, parts daily)
2. Scraper fetches pages from the source (e.g. sbazar.cz)
3. Parser extracts structured data (listing ID, make, model, price, etc.)
4. Provider adapter normalizes to the internal listing shape
5. Upsert into SQLite (insert new, update changed)
6. Recompute `market_stats` for all affected make/model/year bands
7. Log the run in `scrape_log` with counts and status

If any step 4–6 fails, the entire run is marked `error`, freshness is NOT advanced,
and the error is logged in `scrape_log` and as an `operations_event`.

## Requirements

### Requirement: Provider adapter protocol
The system SHALL define a provider adapter interface. Each adapter implements:
`source_key`, `discover`, `fetch_listing`, and `status`. Adapters are disabled when
credentials are absent.

#### Scenario: Adapter registration
- **WHEN** the scheduler starts a job
- **THEN** it loads the adapter for the configured source
- **AND** the adapter's `status` method reports coverage and health

#### Scenario: Disabled adapter
- **WHEN** a provider's credentials are absent from the environment
- **THEN** the adapter is disabled and reports its status rather than failing the feed

### Requirement: Scraper writes to SQLite
The Python scraper SHALL insert/update cars in the SQLite database. Upsert
logic: if a car with the same `id` exists, update its `price_czk`, `scraped_at`,
and related fields. Otherwise, insert.

#### Scenario: New listing
- **WHEN** the scraper encounters a listing not in the database
- **THEN** a new row is inserted into `cars` with all fields populated
- **AND** a `listing_observations` record is created

#### Scenario: Updated listing
- **WHEN** the scraper encounters a listing that already exists
- **THEN** the existing row is updated with new `price_czk`, `scraped_at`, etc.
- **AND** the `listing_observations` record is updated with `last_seen_at`

#### Scenario: Listing no longer present
- **WHEN** a previously seen listing is absent from the latest scrape
- **THEN** its `availability` is set to `unavailable`
- **AND** its `data_state` may transition to `stale` or `unavailable`

### Requirement: Market stats materialization
After each successful scrape, the system SHALL recompute `market_stats` for all
make/model/year bands present in the database. This is a simple `GROUP BY` query.

#### Scenario: Stats recomputed after scrape
- **WHEN** a scrape completes successfully
- **THEN** `market_stats` is cleared and rebuilt from current `cars` data
- **AND** each row includes `avg_price_czk`, `min_price_czk`, `max_price_czk`,
  `total_listings`, and `computed_at`

#### Scenario: Stats recomputation fails
- **WHEN** an error occurs during market-stat recomputation
- **THEN** the scrape run is marked `error`
- **AND** freshness is NOT advanced

### Requirement: Scrape logging
Every scrape run SHALL be logged in `scrape_log` with source, timestamps, counts,
and status.

#### Scenario: Successful run logged
- **WHEN** a scrape completes successfully
- **THEN** a `scrape_log` row is created with `status='success'`, `finished_at`,
  `cars_found`, `cars_new`, `cars_updated`

#### Scenario: Failed run logged
- **WHEN** a scrape fails
- **THEN** a `scrape_log` row is created with `status='error'`, `finished_at`,
  and error details

#### Scenario: Running state
- **WHEN** a scrape starts
- **THEN** a `scrape_log` row is created with `status='running'` and `started_at`

### Requirement: Atomic scrape marking data fresh
The system SHALL mark source data as fresh only AFTER parsing, upserting, and
market-stat recomputation all succeed. A failed job SHALL preserve prior data state.

#### Scenario: All steps succeed
- **WHEN** a scrape completes parsing, upserts all rows, and recomputes market stats
  without error
- **THEN** the run is marked `success`
- **AND** affected listings' `data_state` transitions to `source_verified`

#### Scenario: Mid-run failure
- **WHEN** the scraper encounters an error after partial processing
- **THEN** the run is marked `error`
- **AND** no partial data is marked fresh
- **AND** prior data state is preserved

### Requirement: Parts price history tracking
The system SHALL record every parts price observed by the scraper in
`parts_price_history`. A scheduled query computes trends (rising/stable/falling)
based on recent data.

#### Scenario: Price recorded
- **WHEN** the parts scraper observes a price for a part
- **THEN** a row is inserted into `parts_price_history` with `part_name`, `source`,
  `price_czk`, `scraped_at`

#### Scenario: Trend computed
- **WHEN** a part has sufficient price history
- **THEN** its `cost_trend` in `repair_items` is set to `rising`, `stable`, or
  `falling` based on recent price movement

### Requirement: Rate limiting and respect
The scraper SHALL rate-limit requests (default: 1 req/sec) and respect robots.txt.

#### Scenario: Rate limiting
- **WHEN** the scraper makes requests to a source
- **THEN** it does not exceed 1 request per second
- **AND** it identifies itself with a descriptive User-Agent string

### Requirement: Docker scheduler
The system SHALL run scrapers in a separate scheduler container that shares the
SQLite database volume with the app container.

#### Scenario: Scheduler container
- **WHEN** `docker compose up` is run
- **THEN** the scheduler container starts alongside the app container
- **AND** both share the same persistent volume for the SQLite database
