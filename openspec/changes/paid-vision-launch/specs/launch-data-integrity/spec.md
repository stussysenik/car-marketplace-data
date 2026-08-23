# Capability: Launch Data Integrity

## Purpose

Ensure that every data claim visible to the public matches the underlying evidence.
The system must boot cleanly from a persistent volume, distinguish demo-seeded data
from source-verified data, execute scrapes atomically, and degrade gracefully when
sources fail — never silently presenting curated sample records as live Prague
inventory. This is the contract that makes the product's public claims defensible.

## Data State Machine

Every car and aggregate carries exactly one of these states:

| State | Meaning | Evidence required | Permitted public claim |
|---|---|---|---|
| `demo_seeded` | Curated seed data, no verified source | None beyond the seed file | "Demo / curated example" |
| `source_verified` | Valid source URL + successful recent scrape | Source URL exists AND last scrape succeeded within freshness window | "Source verified" + timestamp |
| `stale` | Source-verified but past freshness threshold | Source URL exists AND last scrape succeeded, but beyond threshold | "Data may be stale" |
| `unavailable` | Source down or last scrape failed | Last scrape returned error | No current-market claim; show last-known data with warning |

Transitions:
- `demo_seeded` → `source_verified`: when a source adapter successfully fetches and
  parses the listing
- `source_verified` → `stale`: when the freshness threshold passes without a new
  successful scrape
- `source_verified` → `unavailable`: when a scrape fails
- `stale` → `source_verified`: when a new successful scrape completes
- `stale` → `unavailable`: when a scrape fails
- `unavailable` → `source_verified`: when a new successful scrape completes

## Requirements

### Requirement: Clean deploy initialization

The system SHALL initialize the database schema and seed data from a clean
persistent volume without relying on application files shadowed by a mount point.

#### Scenario: First production boot
- **WHEN** persistent storage is empty (new volume, no database file)
- **THEN** the initialization process creates the schema from `schema.sql` AND
  imports the curated seed data
- **AND** the app begins serving traffic only after initialization completes
- **AND** `/health` reports a readable database with the correct data state
  (`demo_seeded`) and seed count

#### Scenario: Data path outside application tree
- **WHEN** the app is deployed with persistent storage
- **THEN** the SQLite database lives at a configurable path outside the copied
  application directory (e.g. `/var/lib/timeless/timeless.db`)
- **AND** app and scheduler containers share the same database path
- **AND** no seed or schema file is shadowed by a volume mount

#### Scenario: Idempotent re-initialization
- **WHEN** the init command runs against an existing, non-empty database
- **THEN** it is a no-op — schema is already applied and seed data is not duplicated

#### Scenario: Initialization failure is visible
- **WHEN** initialization fails (disk full, permission error, corrupt seed)
- **THEN** the app does not serve traffic
- **AND** `/health` returns a non-ok status with the initialization error reason

### Requirement: Source and freshness truth

Every car and aggregate SHALL carry a data state and sufficient evidence for the UI
to distinguish `demo_seeded`, `source_verified`, `stale`, and `unavailable`.

#### Scenario: No successful scrape → demo_seeded
- **WHEN** no successful source scrape exists in `scrape_log`
- **THEN** the public UI and API label all data as `demo_seeded`
- **AND** no "live", "real-time", or "today" claims appear anywhere

#### Scenario: Successful scrape → source_verified
- **WHEN** a source scrape completes successfully and the listing matches an existing car
- **THEN** the car's `data_state` transitions to `source_verified`
- **AND** the UI shows "source verified" with the verification timestamp

#### Scenario: Freshness window passes → stale
- **WHEN** a `source_verified` car's last successful scrape exceeds the configured
  freshness threshold (default 24 hours)
- **THEN** the car's `data_state` transitions to `stale`
- **AND** the UI shows "data may be stale" with the last verified time

#### Scenario: Scrape failure → unavailable
- **WHEN** a scrape fails for a source
- **THEN** the affected cars transition to `unavailable`
- **AND** the UI shows a warning banner; no current-market claim is made
- **AND** last-known data is preserved and displayed with the warning

#### Scenario: Aggregate data state reflects constituents
- **WHEN** the analytics page shows market averages or aggregates
- **THEN** the aggregate's data state is the LEAST verified state among its
  constituents (e.g. if any car is `demo_seeded`, the aggregate is labeled as such)
- **AND** the sample size is shown alongside

#### Scenario: API exposes data state
- **WHEN** a client requests `/api/cars` or `/api/car.php?id=`
- **THEN** every car object includes a `data_state` field
- **AND** the list response includes the overall feed data state

### Requirement: Atomic successful scrape

The system SHALL mark source data as fresh only AFTER parsing, upserting, and
market-stat recomputation all succeed. A failed job SHALL preserve prior data state
and log the error.

#### Scenario: All steps succeed → fresh
- **WHEN** a scrape completes parsing, upserts all rows, and recomputes market stats
  without error
- **THEN** the `scrape_log` entry is marked `success` with `finished_at` timestamp
- **AND** affected cars' `data_state` transitions to `source_verified`
- **AND** the scrape's `cars_found`, `cars_new`, `cars_updated` counts are recorded

#### Scenario: Market-stat failure → error
- **WHEN** a scrape raises an error while recomputing market statistics
- **THEN** the run records `error` status in `scrape_log`
- **AND** freshness is NOT advanced — cars retain their previous data state
- **AND** an `operations_event` of type `scrape_error` with severity `error` is created

#### Scenario: Parse failure mid-run → error
- **WHEN** the scraper encounters a parse error after partially processing listings
- **THEN** the run records `error` status
- **AND** no partial data from the failed run is marked fresh
- **AND** the error details are logged in `scrape_log` and an `operations_event`

#### Scenario: Scrape timeout
- **WHEN** a scrape exceeds its configured timeout
- **THEN** the run is terminated and recorded as `error` with a timeout reason
- **AND** the next scheduled run is not blocked by the timed-out one

### Requirement: Readiness health endpoint

The `/health` endpoint SHALL expose database readiness, overall status, data state,
and the last successful/failed run for each enabled source — without exposing
secrets.

#### Scenario: Healthy deployment
- **WHEN** the database is readable AND the most recent scrape is within the
  freshness threshold
- **THEN** `/health` returns HTTP 200 with `{"status":"ok","data_state":"source_verified",
  "cars":<count>,"last_scrape_at":<timestamp>}`

#### Scenario: Degraded — stale source
- **WHEN** the last successful source run exceeds its freshness threshold
- **THEN** `/health` returns HTTP 200 with `{"status":"degraded","data_state":"stale",
  "reason":"last successful scrape exceeded freshness threshold"}`
- **AND** the UI shows a stale-data warning banner

#### Scenario: Degraded — source unavailable
- **WHEN** the most recent scrape failed
- **THEN** `/health` returns HTTP 200 with `{"status":"degraded","data_state":"unavailable",
  "reason":"last scrape failed","last_error":<error_summary>}`

#### Scenario: Failed — database unreadable
- **WHEN** the database file is missing, corrupt, or unreadable
- **THEN** `/health` returns HTTP 503 with `{"status":"error","reason":<error>}`
- **AND** no car data is served

#### Scenario: Per-source status
- **WHEN** a client requests `/health`
- **THEN** the response includes a `sources` array with each enabled source's
  `source_key`, `last_success_at`, `last_error_at`, and `last_error_summary`
  (no secrets, credentials, or signing keys)

#### Scenario: Demo-seeded mode indicated
- **WHEN** no successful scrape has ever occurred
- **THEN** `/health` returns `{"status":"ok","data_state":"demo_seeded","cars":20}`
  (or whatever the seed count is)

### Requirement: Persistence and backup

The SQLite database SHALL be backed up on a schedule, and the backup SHALL be
verifiable restorable.

#### Scenario: Scheduled backup
- **WHEN** the backup schedule triggers (default: daily)
- **THEN** a consistent copy of the database is created at a configurable backup path
- **AND** the backup is verified readable (not corrupt)

#### Scenario: Backup rotation
- **WHEN** the number of backups exceeds the retention limit (default: 7)
- **THEN** the oldest backup is removed

#### Scenario: Restore drill
- **WHEN** a restore is performed from backup
- **THEN** the database is replaced with the backup copy
- **AND** the app serves from the restored database on next boot
- **AND** `/health` reports the restored data state

#### Scenario: WAL checkpoint
- **WHEN** a backup is taken
- **THEN** the system first performs a WAL checkpoint to ensure the main database
  file includes all committed writes
