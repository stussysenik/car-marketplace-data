# Design — European Inventory Foundation

## Data flow

```text
provider adapter → raw snapshot → normalized listing → media/location evidence
                                      ↓
                              availability + freshness
                                      ↓
                              API → feed + map + picks
```

## Contract

Keep the existing `cars` shape compatible, then add additive tables for
`sources`, `listing_observations`, `listing_media`, and `source_coverage`.
The current `cars` row remains the read-optimized listing projection.

Each source declares country/region coverage, access mode, refresh interval, and
whether it supplies advert images. Each observation records `fetched_at`,
`last_seen_at`, source availability, and the raw payload reference.

## Trust rules

- `fresh`: checked within 24 hours.
- `stale`: checked more than 24 hours ago; excluded from “available now”.
- `expired`: not seen for 72 hours; retained for history, excluded by default.
- A listing detail click may revalidate through an adapter when configured.
- Missing image, location, or source data is represented explicitly, never
  silently replaced with curated model imagery.

## Provider boundary

Adapters implement `source_key`, `discover`, `fetch_listing`, and `status`.
Credentials come from environment variables and are never stored in SQLite.
The initial adapter remains the existing sbazar collector; paid providers are
configuration-ready but disabled.

