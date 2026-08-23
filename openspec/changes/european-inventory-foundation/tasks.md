# Tasks

## Phase 1 — Contract and storage

- [x] Add source, observation, media, and coverage tables with indexes.
- [x] Add migration-safe initialization and seed-source registration.
- [x] Preserve existing listing reads while exposing trust metadata.
- [x] Add tests for freshness states and provider boundary behavior.

## Phase 2 — Ingestion boundary

- [x] Define a provider adapter protocol; credentials remain environment-owned.
- [x] Update sbazar ingestion to write observations and advert media when present.
- [x] Keep unavailable providers disabled with an explicit coverage response.

## Phase 3 — API and feed

- [x] Add source, availability, freshness, image count/status, and location to
  `/api/cars` and `/api/car.php`.
- [x] Add explicit coverage metadata to health/API responses.
- [x] Make image-first gallery cards prefer advert media and label reference images.
- [x] Preserve existing location-aware relevance without hiding valid listings by default.

## Validation

- [x] Run Python unit/compile checks and new deterministic tests.
- [x] Run PHP syntax checks and the project health endpoint.
- [ ] Verify feed/API behavior with fresh, stale, expired, missing-image, and
  missing-location fixtures.
- [x] Record provider credentials and European coverage as deferred until supplied.
