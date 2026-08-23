# Capability: Trustworthy Inventory

## Requirement: Source-aware listings

The system SHALL retain the source identity and source URL for every listing.
It SHALL expose configured source coverage separately from listing count.

## Requirement: Freshness and availability

The system SHALL classify listings as fresh, stale, or expired from their last
observation. Fresh means checked within 24 hours; stale means older than 24 hours;
expired means not observed for 72 hours. Only fresh listings SHALL appear in an
available-now result unless the caller explicitly requests historical records.

## Requirement: Advert image integrity

The system SHALL distinguish advert media from model reference imagery. A feed
card SHALL show advert media when available, a labeled missing-image state when
not available, and SHALL NOT imply that a reference image depicts the advert.

## Requirement: Location

The system SHALL preserve the source location and coordinate precision. It SHALL
support distance calculation and location relevance without requiring coordinates
for every listing.

## Requirement: Provider readiness

The system SHALL load provider credentials from environment configuration and keep
providers disabled when credentials are absent. A disabled provider SHALL report
its coverage/status rather than fail the feed.

