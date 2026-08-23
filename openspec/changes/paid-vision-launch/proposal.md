# Change: Paid Vision launch

## Why

Timeless has a working demo with deterministic repair-cost intelligence, but it is not
launchable as a paid product on 2026-08-23. The live database claim is unproven: the
current rows are seeded, there is no successful scrape, and the Docker scheduler has
reliability issues. There is also no conversion path, payment flow, fulfilment
entitlement, legal surface, public deployment configuration, or operational evidence.

The first paid product must be narrower than a marketplace transaction. Timeless will
launch as a free-to-browse buyer-intelligence tool with one paid unit: a per-car
**Buyer Decision Report**. It makes the existing repair-cost thesis chargeable without
holding money for vehicles or requiring accounts/subscriptions on launch day.

## Outcomes

1. A clean deploy produces a working public app, seeded demo data, health evidence,
   and a recoverable scrape/data pipeline.
2. Every user-visible data claim is truthful: seeded/demo versus source-verified,
   freshness, source link, model limitations, and report-generation timestamp.
3. A buyer can select a listing, see a clear fixed price, pay through hosted checkout,
   return to a gated report, and receive a durable report link by email.
4. The report is immutable — a frozen snapshot of inputs, projection, data state,
   sources, and generation timestamp.
5. Operators can see payment/webhook failures, scrape failures, last success, and
   stale-data status without accessing the database directly.
6. Public launch has a canonical URL, share metadata, pricing/FAQ, privacy/terms,
   a contact route, and a launch checklist with rollback.

## Non-goals

- Direct vehicle purchase, deposits, escrow, financing, or seller payouts.
- Subscriptions, user accounts/passwords, saved favourites, or multi-car bundles.
- Claiming VIN-specific inspection, legal/financial advice, or independently
  verified market prices before source verification exists.
- Adding sources beyond the first supported listing source for launch.

## Launch decision

**Recommended offer:** free listing preview; fixed-price Buyer Decision Report in CZK
(launch price and tax posture supplied by the owner before checkout is enabled).
The report contains the current deterministic projection, repair profile, price/TCO
context, sources and timestamps, uncertainty labels, and a shareable receipt link.
Hosted checkout limits PCI scope; fulfilment starts only from a verified webhook.

## Verified audit findings — 2026-08-22

- PHP syntax checks pass; local `/health`, `/api/cars`, `/api/analytics`, `/`,
  `/analytics`, and `/openspecs` return 200.
- `/api` is documented as an API index but currently renders the HTML feed.
- Data integrity is OK, but the database contains seeded records, no scrape-log
  successes, null listing sources, and a common seeded timestamp. It must not be
  marketed as real-time Prague inventory.
- `scraper.py` calls SQLite `fetchAll()` rather than `fetchall()`; a successful
  car scrape will fail while recomputing market stats.
- The scheduler runs only `cars` every six hours. It never runs `parts`; its image
  does not install the Playwright browser required by the parts scraper.
- Both containers mount an empty volume over `/app/data`, hiding copied seed/schema
  files on first Compose start. A clean deployment needs a separate durable data path
  and explicit initialization/import.
- No public-host config, payment implementation, tests, privacy/terms, robots/sitemap,
  monitoring, or error alerting was found.

## Capabilities

### New capabilities

- `paid-decision-report`: hosted checkout, verified fulfilment, immutable report
  snapshot, controlled access via opaque token, receipt email, and operator-visible
  payment state.
- `launch-data-integrity`: deterministic data initialization, source/freshness truth
  with data-state machine, atomic scrape execution, stale-data handling, readiness
  health, and backup/restore.
- `launch-conversion-and-trust`: one coherent conversion path, honest data disclosures
  with per-state labeling, legal/contact pages, SEO/share metadata, public launch
  hygiene, and documented rollback.

### Modified capabilities

- `public-deploy`: deployment must work from a clean checkout with persistent data
  and readiness probes, not merely serve the PHP artifact.
- `scraping`: first source must be verified before live claims are enabled; failures
  must not present seeded data as current listings.
- `json-api`: `/api` must return the JSON index (not HTML); list/detail responses must
  include `data_state` and per-source evidence.

## Dependencies and decisions required before implementation

1. Merchant of record, legal entity/address, support email, VAT/tax treatment, and
   refund policy text.
2. Launch price, currency, and whether a report is delivered on-screen only or also
   by email (this proposal assumes both).
3. Checkout provider account, webhook secret, sender domain, and production public URL.
4. A factual source/licensing decision for the first listing source. If permission or
   stable source validation is unavailable by launch, the app launches explicitly as
   a curated demo with no `real-time` wording and no live-market pricing promise.
