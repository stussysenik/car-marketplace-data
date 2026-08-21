# Capability: json-api

## Purpose

The API is the product; the viewer is a product. Every capability — listing,
detail, projection, similarity — is available as a JSON endpoint first. The HTML
viewer consumes the same data shapes (via htmx partials for listing, server-rendered
detail for the rest). The API is CORS-enabled, returns pretty-printed JSON, and is
the primary integration surface for any future client (mobile, partner, scraper).

## Requirements

### Requirement: JSON list endpoint
The system SHALL expose `GET /api/cars` that returns the filtered, sorted car list
as JSON. It respects the same filters as the HTML listing: min_longevity, max_price,
make, transmission, fuel, timeless.

#### Scenario: List all cars
- **WHEN** a client requests `GET /api/cars`
- **THEN** the response is JSON with `count` and `cars` array, sorted by longevity
  descending by default

#### Scenario: Filter by make via API
- **WHEN** a client requests `GET /api/cars?make=Toyota`
- **THEN** only Toyota cars are returned in the `cars` array
- **AND** `count` matches the number of Toyota cars

#### Scenario: Filter by multiple criteria
- **WHEN** a client requests `GET /api/cars?make=Honda&transmission=manual&min_longevity=80`
- **THEN** only Honda manual cars with longevity >= 80 are returned

#### Scenario: Timeless filter
- **WHEN** a client requests `GET /api/cars?timeless=1`
- **AND** `timeless=1` is provided
- **THEN** only cars with `timeless: true` are returned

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

### Requirement: Car summary shape
The system SHALL include a consistent car summary object in both list and detail
responses. Fields: id, make, model, year, mileage_km, price_czk, fuel, transmission,
trim, timeless, longevity_score, avg_annual_repair_czk, common_failures,
timeless_note, url.

#### Scenario: Summary in list response
- **WHEN** a client requests `GET /api/cars`
- **THEN** each car in the `cars` array has the full summary shape

#### Scenario: Summary in detail response
- **WHEN** a client requests `GET /api/car.php?id=...`
- **THEN** the `car` object has the full summary shape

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
- **THEN** the `similar` array contains objects with `score` (number) and `car`
  (full summary shape)
