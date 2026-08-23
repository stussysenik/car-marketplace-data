# Capability: json-api

## Purpose

The API is the product; the viewer is a product. Every capability — listing,
detail, projection, similarity, analytics, repair items — is available as a JSON
endpoint first. The HTML viewer consumes the same data shapes (via htmx partials for
listing, server-rendered detail for the rest). The API is CORS-enabled, returns
pretty-printed JSON, and is the primary integration surface for any future client
(mobile, partner, scraper).

## Requirements

### Requirement: API index
The system SHALL expose `GET /api` that returns a JSON index of all available API
endpoints with their paths, methods, and descriptions.

#### Scenario: API index returns JSON
- **WHEN** a client requests `GET /api`
- **THEN** the response is a JSON object with an `endpoints` array
- **AND** each entry includes `path`, `method`, and `description`
- **AND** the response is JSON (not HTML)

#### Scenario: API index lists all endpoints
- **WHEN** a client requests `GET /api`
- **THEN** the index includes: `/api/cars`, `/api/car.php?id=`, `/api/analytics`,
  `/api/repair-items?car_id=`, `/api/openspecs`, `/health`

### Requirement: JSON list endpoint
The system SHALL expose `GET /api/cars` that returns the filtered, sorted car list
as JSON. It respects the same filters as the HTML listing: min_longevity, max_price,
make, transmission, fuel, body_type, timeless, sort, lat, lng, max_dist_km.

#### Scenario: List all cars
- **WHEN** a client requests `GET /api/cars`
- **THEN** the response is JSON with `count`, `last_scrape_at`, `coverage`, and `cars` array
- **AND** cars are sorted by longevity descending by default

#### Scenario: Filter by make via API
- **WHEN** a client requests `GET /api/cars?make=Toyota`
- **THEN** only Toyota cars are returned in the `cars` array
- **AND** `count` matches the number of Toyota cars

#### Scenario: Filter by multiple criteria
- **WHEN** a client requests `GET /api/cars?make=Honda&transmission=manual&min_longevity=80`
- **AND** `min_longevity=80` is provided
- **THEN** only Honda manual cars with longevity >= 80 are returned

#### Scenario: Timeless filter
- **WHEN** a client requests `GET /api/cars?timeless=1`
- **THEN** only cars with `timeless: true` are returned

#### Scenario: Distance filter via API
- **WHEN** a client requests `GET /api/cars?lat=50.08&lng=14.42&max_dist_km=25`
- **THEN** only cars within 25 km of the given coordinates are returned
- **AND** each car includes its `distance_km`

#### Scenario: Data state in list response
- **WHEN** a client requests `GET /api/cars`
- **THEN** each car in the response includes a `data_state` field
  (`demo_seeded`, `source_verified`, `stale`, or `unavailable`)

### Requirement: JSON single-car endpoint
The system SHALL expose `GET /api/car.php?id=<id>` that returns the full car profile,
the cost projection, and similar cars in a single response.

#### Scenario: Car found
- **WHEN** a client requests `GET /api/car.php?id=lexus-rx350-2012-manual`
- **THEN** the response includes `car` (full profile), `projection` (to 200k km),
  and `similar` (up to 4 with scores)

#### Scenario: Car not found
- **WHEN** a client requests `GET /api/car.php?id=nonexistent`
- **THEN** the response is HTTP 404 with `{"error":"not found"}`

#### Scenario: Custom annual km in projection
- **WHEN** a client requests `GET /api/car.php?id=...&annual_km=20000`
- **THEN** the projection uses 20,000 km/year

#### Scenario: Data state in detail response
- **WHEN** a client requests `GET /api/car.php?id=...`
- **THEN** the `car` object includes `data_state`, `freshness_status`, `source_key`,
  `source_enabled`, `source_name`, and `available_now`

### Requirement: Car summary shape
The system SHALL include a consistent car summary object in both list and detail
responses. Fields: id, make, model, year, mileage_km, price_czk, fuel, transmission,
trim, body_type, exterior_color, image_url, media, image_count, image_provenance,
has_advert_image, timeless, longevity_score, avg_annual_repair_czk, common_failures,
market, scraped_at, last_seen_at, freshness_status, availability, available_now,
source_key, source_enabled, source_name, timeless_note, lat, lng, distance_km,
data_state, url.

#### Scenario: Summary in list response
- **WHEN** a client requests `GET /api/cars`
- **THEN** each car in the `cars` array has the full summary shape

#### Scenario: Summary in detail response
- **WHEN** a client requests `GET /api/car.php?id=...`
- **THEN** the `car` object has the full summary shape

### Requirement: Repair items API endpoint
The system SHALL expose `GET /api/repair-items?car_id=<id>` that returns the full
repair profile for a car with sourcing links, labor, difficulty, and cost trends.

#### Scenario: Repair items returned
- **WHEN** a client requests `GET /api/repair-items?car_id=lexus-rx350-2012-manual`
- **THEN** the response includes `car_id`, `count`, and `items` array with part,
  category, trigger_km, cost_czk, labor_hours, difficulty, source_urls, cost_trend,
  aftermarket_cost_czk, used_cost_czk

#### Scenario: Missing car_id parameter
- **WHEN** a client requests `GET /api/repair-items` without a `car_id`
- **THEN** the response is HTTP 400 with `{"error":"car_id required"}`

#### Scenario: Unknown car_id
- **WHEN** a client requests `GET /api/repair-items?car_id=nonexistent`
- **THEN** the response includes `car_id` and `count: 0` with an empty `items` array

### Requirement: Analytics API
The system SHALL expose `GET /api/analytics` that returns market-wide statistics:
overview, price by make, common repairs, longevity by make, and best value picks.

#### Scenario: Analytics overview
- **WHEN** a client requests `GET /api/analytics`
- **THEN** the response includes `overview` with total_cars, avg_price_czk,
  avg_longevity, total_makes, last_scrape_at, newest_listing_at, oldest_listing_at

#### Scenario: Analytics detail sections
- **WHEN** a client requests `GET /api/analytics`
- **THEN** the response includes `price_by_make`, `common_repairs`,
  `longevity_by_make`, and `best_value` arrays

### Requirement: Projection in API response
The system SHALL include the full projection object in the detail API response,
matching the shape used by the HTML viewer.

#### Scenario: Projection shape
- **WHEN** a client requests `GET /api/car.php?id=...`
- **THEN** the `projection` object includes: annual_km, target_km, current_km,
  km_remaining, years_to_target, total_remaining_czk, schedule (flat list),
  by_year (bucketed by year)

### Requirement: Similarity in API response
The system SHALL include scored similar cars in the detail API response.

#### Scenario: Similar shape
- **WHEN** a client requests `GET /api/car.php?id=...`
- **THEN** the `similar` array contains objects with `score` (number), `breakdown`
  (component scores), and `car` (full summary shape)

### Requirement: JSON formatting and headers
The API SHALL return pretty-printed, unescaped Unicode JSON with CORS headers.

#### Scenario: Content-Type
- **WHEN** any API endpoint responds
- **THEN** the Content-Type header is `application/json; charset=utf-8`

#### Scenario: CORS
- **WHEN** any API endpoint responds
- **THEN** the `Access-Control-Allow-Origin: *` header is present

#### Scenario: Pretty print
- **WHEN** any API endpoint responds
- **THEN** the JSON is pretty-printed (human-readable indentation)

#### Scenario: OPTIONS preflight
- **WHEN** a client sends `OPTIONS /api/cars`
- **THEN** the response is HTTP 204 with `Access-Control-Allow-Methods: GET, OPTIONS`
  and `Access-Control-Allow-Headers: Content-Type`
