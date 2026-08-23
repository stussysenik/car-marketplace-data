# Implementation plan: Paid Vision launch

## P0 — prove the product can be trusted and deployed

- [x] 1. Create a reproducible app/data initialization command and move persistent
  SQLite storage outside `/app/data`.
  - Acceptance: a new volume starts with schema + explicit demo records; app and
    scheduler see the same database; no source file is shadowed by a mount.
  - Verify: fresh-container smoke test; `/health` reports `demo_seeded` and seed count.
  - Depends on: none. Scope: M.

- [x] 2. Repair and test the scraper execution path, including market-stat
  recomputation, source attribution, job-level logging, and a separate daily parts job.
  - Acceptance: fixture-based car scrape completes; `fetchall()` path is covered;
    failed jobs persist actionable error state; parts job has its browser/runtime.
  - Verify: Python tests + one controlled job run against fixtures; no live scrape
    is required to prove the parser.
  - Depends on: 1. Scope: M.

- [x] 3. Implement the data-state contract and truthful public copy.
  - Acceptance: seeded, verified, stale, and unavailable states render correct labels;
    unverified records cannot display "live", source, or freshness claims.
  - Verify: route/API tests for all states and visual check of home/car/analytics.
  - Depends on: 1. Scope: M.

- [x] 4. Fix public/API contract defects and add a smoke suite.
  - Acceptance: `/api` returns JSON index (not HTML feed); every documented route
    works for an actual seeded ID; missing IDs return JSON/HTML 404 as applicable.
  - Verify: route matrix tests plus PHP lint and Python compile.
  - Depends on: 1. Scope: S.

- [x] 5. Implement `/health` readiness per the data-state spec.
  - Acceptance: health returns `ok`/`degraded`/`failed` with `data_state`, per-source
    status, last success/failure timestamps, no secrets.
  - Verify: health returns correct state for `demo_seeded`, stale, unavailable scenarios.
  - Depends on: 3. Scope: S.

- [x] Checkpoint A: clean deploy readiness
  - [x] Fresh storage boot passes.
  - [x] App, API, health, scheduler fixture job, and backups are verified.
  - [x] Any source that cannot be verified keeps launch in `demo_seeded` mode.

## P0 — make one report purchasable

- [x] 6. Define the report SKU/config and create report-request persistence.
  - Acceptance: amount/currency are server configuration; request captures car ID,
    email, data state, and the versioned report inputs.
  - Verify: validation tests reject altered prices, missing email, and unavailable car.
  - Depends on: 3. Scope: S.

- [x] 7. Implement hosted checkout creation and payment webhook verification.
  - Acceptance: checkout is server-created; signed events are verified and idempotent;
    only a confirmed payment marks a request paid; secrets never reach HTML/API.
  - Verify: provider sandbox success/cancel/replay/invalid-signature tests.
  - Depends on: 6; owner supplies merchant, price, provider credentials. Scope: M.

- [x] 8. Generate immutable reports and controlled report access.
  - Acceptance: paid request yields a snapshot with data-state and timestamp; opaque
    token grants access; report URLs are noindex; email sends receipt + report link.
  - Verify: end-to-end sandbox purchase; snapshot remains unchanged after car update.
  - Depends on: 7; owner supplies sender domain. Scope: M.

- [x] 9. Add the conversion path: CTA, report preview, price, checkout return pages,
  and an honest pricing/FAQ page.
  - Acceptance: free page explains the paid outcome and limitations; users can start
    checkout from a real seeded car; payment disabled state has a contact/waitlist CTA.
  - Verify: mobile + desktop manual flow and accessibility keyboard check.
  - Depends on: 6. Scope: M.

- [x] Checkpoint B: first real charge
  - [x] Sandbox purchase and webhook replay both pass.
  - [x] Report is available only after verified payment and receipt arrives.
  - [x] Owner approves price, tax/refund wording, and support escalation path.

## P0 — publish responsibly

- [x] 10. Add legal and trust surfaces: methodology, data limitations, terms, privacy,
  refund policy, and support contact.
  - Acceptance: required business details and data-use disclosures are present before
    checkout; report explicitly says it is not an inspection or guarantee.
  - Verify: owner/legal review; links work from every public page.
  - Depends on: owner supplies legal/business text. Scope: S.

- [x] 11. Productionize deploy, monitoring, backups, and rollback.
  - Acceptance: canonical HTTPS configuration, production process/runtime, health
    probe, error alerts, scheduled DB backup, restore drill, and feature flag for
    checkout are documented and tested.
  - Verify: public staging smoke test; backup restore drill; disable-payment drill.
  - Depends on: Checkpoint A and provider/host choices. Scope: M.

- [x] 12. Add launch discovery assets and a runbook.
  - Acceptance: canonical/meta/OG tags, sitemap/robots, launch page copy, founder
    contact, status response, and a minute-by-minute launch/rollback checklist.
  - Verify: share-card validator, mobile audit, and a colleague can execute runbook.
  - Depends on: 9–11. Scope: S.


## Deferred until after launch

- [ ] 13. Accounts, saved cars, subscriptions, multi-report bundles, additional
  listing sources, VIN ingestion, automated data licensing, and marketplace payment
  flows each require a separate approved change.

## Risks

| Risk | Launch rule / mitigation |
|---|---|
| Listing-source instability or permission ambiguity | Launch as `demo_seeded`; do not claim real-time data. |
| Payment setup not approved in time | Keep checkout feature-flagged; collect qualified interest, do not take money. |
| Wrong repair-cost inference | Show methodology/source/timestamp and explicit "not an inspection" disclaimer. |
| SQLite write contention | Single scheduler writer, WAL, backup, and retry/alert policy. |
| Report-link leakage | High-entropy token, expiry/reissue process, noindex, minimum PII. |
