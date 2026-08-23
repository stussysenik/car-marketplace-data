# Capability: geolocation

## Purpose

Let buyers find cars near them. When a user grants browser geolocation permission,
the system computes the distance to each car using the Haversine formula, filters by
maximum distance, and ranks by proximity. Distance also feeds into the car-similarity
score so nearby cars rank as more similar. The system degrades gracefully when
coordinates are missing — cars without coordinates are excluded from distance-sorted
results but remain visible under other sort modes.

## Requirements

### Requirement: Haversine distance computation
The system SHALL compute the great-circle distance between two lat/lng points using
the Haversine formula, returning distance in kilometers.

#### Scenario: Distance between two Prague points
- **WHEN** computing distance between (50.0755, 14.4378) and (50.0800, 14.4300)
- **THEN** the result is approximately 0.82 km

#### Scenario: Same point returns zero
- **WHEN** computing distance between two identical coordinates
- **THEN** the result is 0.0 km

#### Scenario: International distance
- **WHEN** computing distance between Prague (50.0755, 14.4378) and Berlin (52.5200, 13.4050)
- **THEN** the result is approximately 280 km

### Requirement: Distance in feed
When the user shares their location, the system SHALL display distance on each feed
row/card and support distance-based sorting and filtering.

#### Scenario: Distance displayed
- **WHEN** a user has shared their location and views the feed
- **THEN** each car row/card shows a "📍 X.X km" tag
- **AND** the tag is omitted for cars without coordinates

#### Scenario: Distance sort
- **WHEN** the user's location is known and they select "nearest" sort
- **THEN** cars are sorted by ascending distance (closest first)
- **AND** cars without coordinates are excluded from results

#### Scenario: Max distance filter
- **WHEN** the user sets a maximum distance (e.g. 25 km)
- **THEN** only cars within that distance are shown

#### Scenario: Distance in API
- **WHEN** a client requests `/api/cars?lat=50.08&lng=14.42`
- **THEN** each car in the response includes a `distance_km` field
- **AND** cars without coordinates have `distance_km: null`

### Requirement: Distance in similarity
The system SHALL incorporate geographic distance into the car-similarity score.
Closer cars are more similar. Distance contribution is capped to prevent geography
from dominating.

#### Scenario: Nearby cars more similar
- **WHEN** computing similar cars for a car with coordinates
- **THEN** a candidate car within 5 km contributes less to the similarity score than
  one 50 km away

#### Scenario: Distance contribution capped
- **WHEN** a candidate car is very far away (>15 km)
- **THEN** the geo component of the similarity score is capped at 30 points

#### Scenario: No coordinates → no geo contribution
- **WHEN** either the origin or candidate car lacks coordinates
- **THEN** the geo component contributes 0 to the similarity score
- **AND** the similarity computation proceeds normally on other dimensions

### Requirement: Location stored per car
The system SHALL store latitude and longitude on each car record. Coordinates may be
coarse (city-level) or precise (exact address-level) depending on the source.

#### Scenario: Coordinates from scrape
- **WHEN** a scraper imports a listing with location data
- **THEN** `lat` and `lng` are stored on the `cars` row

#### Scenario: Missing coordinates
- **WHEN** a car has no location data
- **THEN** `lat` and `lng` are NULL
- **AND** the car is excluded from distance-sorted results but visible otherwise
