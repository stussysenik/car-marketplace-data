# Capability: car-listing

## Purpose

The car listing is the product's front door. It shows every car in the dataset,
ranked by longevity by default, and lets a buyer narrow the field by longevity,
price, make, transmission, fuel, and a curated "timeless" flag. Filtering is live:
the page updates without a full reload. The same filter logic powers both the HTML
view (via server-rendered htmx partials) and the JSON API (`/api/cars`) — one
filter implementation, two render targets.

## Requirements

### Requirement: Filterable listing page
The system SHALL render a listing page at `/` that displays all cars as cards,
each showing year, make, model, trim, mileage, transmission, annual repair cost,
longevity score, and asking price. Cards link to the car detail page.

#### Scenario: Default view
- **WHEN** a user visits `/`
- **THEN** the page renders all cars as cards, sorted by longevity score descending
- **AND** each card links to `/car.php?id=<id>`

#### Scenario: Timeless badge
- **WHEN** a car has `timeless: true` in the dataset
- **THEN** its card displays a "TIMELESS" badge with the `timeless_note` as a tooltip

#### Requirement: Live filtering via htmx
The system SHALL filter the listing live as the user adjusts controls, without a
full page reload. Filters: min longevity (range), max price (number), make
(dropdown), transmission (dropdown), fuel (dropdown), timeless-only (checkbox).
The htmx request returns rendered HTML card partials (not JSON).

#### Scenario: Filter by minimum longevity
- **WHEN** a user sets the longevity slider to 70
- **THEN** only cars with `longevity_score >= 70` are shown
- **AND** the result set updates within 200ms of the input

#### Scenario: Filter by make
- **WHEN** a user selects "Toyota" from the make dropdown
- **THEN** only Toyota cars are shown

#### Scenario: Filter by transmission
- **WHEN** a user selects "manual"
- **THEN** only manual-transmission cars are shown

#### Scenario: Filter by fuel
- **WHEN** a user selects "diesel"
- **THEN** only diesel cars are shown

#### Scenario: Timeless-only toggle
- **WHEN** a user checks "Timeless only"
- **THEN** only cars with `timeless: true` are shown

#### Scenario: Combined filters
- **WHEN** a user sets make=Toyota AND min_longevity=80
- **THEN** only Toyota cars with longevity >= 80 are shown

#### Scenario: Empty result set
- **WHEN** filters exclude every car
- **THEN** the results container is empty (no cards rendered)

#### Scenario: htmx returns HTML partials
- **WHEN** a filter changes and htmx fires a request for filtered results
- **THEN** the server returns rendered card HTML (not JSON)
- **AND** htmx swaps the results container with the new cards

### Requirement: Filter facets derived from data
The system SHALL derive filter dropdown values (makes, transmissions, fuels) and
range bounds (min/max longevity, max price) from the dataset — not hardcoded.

#### Scenario: Make dropdown
- **WHEN** the listing page loads
- **THEN** the make dropdown contains every unique make present in the dataset
- **AND** makes are sorted alphabetically

#### Scenario: Longevity range bounds
- **WHEN** the listing page loads
- **THEN** the longevity slider min/max reflect the dataset's min/max longevity scores

### Requirement: Alpine drives htmx
The system SHALL use Alpine.js to hold client-side filter state and htmx to perform
server interactivity. Alpine state is the single source of truth for the query
string; htmx reads it and triggers the request.

#### Scenario: Alpine state serializes to query string
- **WHEN** a user interacts with any filter control
- **THEN** Alpine serializes the current filter state into a query string
- **AND** htmx includes that query string in the request
