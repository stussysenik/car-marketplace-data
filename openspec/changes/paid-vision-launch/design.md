# Design: Paid Vision launch

## Product boundary

```
Free public listing
  └─ car preview + honest data label
       └─ report offer / fixed price
            └─ hosted checkout
                 └─ signed webhook verifies payment
                      ├─ creates report entitlement
                      ├─ sends receipt/report link
                      └─ unlocks immutable report snapshot
```

The product sells information, not a vehicle. A report must use a frozen snapshot of
the car inputs, projection version, sources, data state, and generation time so a
buyer can understand what was purchased even if the listing later changes.

## Data-state contract

Every listing and report has one of these states:

| State | Meaning | Evidence required | Permitted UI claim |
|---|---|---|---|
| `demo_seeded` | Curated seed with no verified listing source | None beyond the seed file | "Demo / curated example" |
| `source_verified` | Valid source URL and successful source run within freshness window | Source URL exists AND recent successful scrape | "Source verified" + timestamp |
| `stale` | Source-verified but past configured freshness threshold | Source URL exists AND last scrape succeeded, but beyond threshold | "Data may be stale" |
| `unavailable` | Source is down or last scrape failed | Last scrape returned error | No current-market claim; preserve last known data with warning |

**Transitions:**
- `demo_seeded` → `source_verified`: source adapter successfully fetches and parses
- `source_verified` → `stale`: freshness threshold passes without new scrape
- `source_verified` → `unavailable`: scrape fails
- `stale` → `source_verified`: new successful scrape
- `stale` → `unavailable`: scrape fails
- `unavailable` → `source_verified`: new successful scrape

**Aggregate rule:** an aggregate's (analytics) data state is the LEAST verified
state among its constituents.

**Forbidden copy:** "live", "real-time", "today", "current market" — permitted only
when the required source/freshness evidence exists.

## Payments and fulfilment

Use a hosted payment checkout to keep card data outside the application. The app
creates a server-side checkout session containing only the report SKU, fixed amount,
currency, opaque report request ID, and return URLs. Price and report inputs are
never trusted from browser parameters.

The provider webhook is the sole source of truth for `paid`. Verify the provider
signature, deduplicate events by provider event ID, persist the payment lifecycle,
then create one immutable report entitlement. Success/cancel URLs are informational;
they never unlock a report. Entitlement links use high-entropy opaque tokens (32+
bytes), expire for new access after a configured period, and may be reissued only
by support.

Minimal records:

```
report_requests(id, car_id, email, amount_czk, currency, status, data_state,
                projection_version, created_at, paid_at)
payments(id, request_id, provider_session_id, provider_event_id, status, paid_at)
reports(id, request_id, snapshot_json, access_token_hash, generated_at, expires_at)
operations_events(id, type, severity, payload_json, created_at, resolved_at)
```

No customer passwords are needed. Store the minimum personal data necessary for a
receipt/link and document retention/deletion handling.

### Checkout flow

1. Buyer clicks "Get the Report" on car page
2. Server validates car exists + email is valid → creates `report_request` (status `pending`)
3. Server creates hosted checkout session with provider (fixed SKU, amount, currency,
   `report_request_id` as client reference, success + cancel return URLs)
4. Buyer redirected to hosted payment page
5. Buyer completes (or cancels) payment
6. Provider sends webhook → server verifies signature → records `payment` (status `confirmed`)
7. Server marks `report_request` as `paid`, generates report snapshot, sends receipt email
8. Success redirect takes buyer to report page (which checks payment before rendering)

### Idempotency and replay protection

- `provider_event_id` is UNIQUE in the `payments` table
- Duplicate webhook → acknowledged but not acted upon (no double payment, no double report)
- Report generation is triggered only once per paid request

## Report snapshot contents

The frozen JSON snapshot at fulfilment time:

```json
{
  "car": { "id": "...", "make": "Lexus", "model": "RX350", ... },
  "projection": { "annual_km": 15000, "by_year": [...], "total_remaining_czk": 42000 },
  "repair_items": [ { "part": "Water pump", "trigger_km": 150000, "cost_czk": 9000 } ],
  "market": { "avg_price_czk": 302000, "price_vs_market_pct": 4 },
  "longevity_score": 94,
  "data_state": "demo_seeded",
  "sources": [ {"name": "Curated", "url": null, "verified_at": null} ],
  "projection_version": "v1",
  "generated_at": "2026-08-23T12:00:00Z"
}
```

## Deployment and operations

`/app` is immutable application code. Persistent SQLite data lives at a configurable
path outside the copied application tree (for example `/var/lib/timeless/timeless.db`).
An explicit init command applies schema and imports the seed only when the database is
empty. App and scheduler share that path; schema/seed assets remain readable in the
image. Back up the database before schema changes and alert on WAL/lock errors.

The scheduler performs independent car and parts jobs. Each job logs start/finish,
exit status, row counts, and error details. A scrape marks data fresh only after
upserts and market-stat recomputation complete. The health endpoint distinguishes
`ok`, `degraded`, and `failed` and exposes data state, last successful job per source,
and database readiness without secrets.

Production must use a process model appropriate for concurrent requests; the PHP
built-in server is a local/demo tool, not the production runtime. Provision a canonical
HTTPS URL, production environment variables, backups, uptime probe, and error alert.

## Conversion and trust

The home and car pages get one primary CTA: "Get the Buyer Decision Report." The
pricing/offer section shows exactly what is included, what is not, the current data
state, a sample report preview, refund/contact path, and no fabricated testimonials
or metrics. Footer links to privacy, terms, methodology, and contact on every page.
Public pages have canonical URLs, Open Graph metadata, sitemap, robots policy, and a
noindex rule for report URLs.

## Rollback

Payment can be disabled with an environment feature flag while free browsing remains
available. If the data pipeline fails, automatically downgrade display state to stale
or unavailable; do not hide it. A deployment rollback restores the prior image; a
database restore uses the latest verified backup.
