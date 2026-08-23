# Change: European Inventory Foundation

## Proposal

Make the feed trustworthy and provider-ready before adding paid API credentials.
Every listing must retain source identity, image provenance, location, freshness,
and availability state. Curated picks remain a ranking over the same inventory.

## Outcomes

- The database can represent multiple European sources without changing the UI
  contract for each provider.
- Listing images are first-class records with explicit status and provenance.
- Freshness and availability are visible and enforceable in feed/API responses.
- Location filters and distance ranking work with coarse or precise coordinates.
- Provider adapters can be enabled later with credentials, without schema churn.

## Non-goals

- No provider credentials, paid marketplace integration, or legal scraping bypass.
- No claim of complete European coverage before a source/region is configured.
- No user accounts, alerts, purchasing, or internationalized copy in this slice.

## Existing work audited

`marketplace-v2` already contains partial SQLite, feed, image, map, and scraper
work in the dirty worktree. This change treats those parts as unverified until
they pass the new trust/freshness checks; it does not discard them.

