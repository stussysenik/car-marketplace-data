# Capability: car-listing

## Purpose

The car listing is the product's front door. It shows every car in the dataset,
ranked by longevity by default, and lets a buyer narrow the field by longevity,
price, make, transmission, fuel, body type, and a curated "timeless" flag. Filtering
is live: the page updates without a full reload. The listing supports two view modes
(list and gallery), geolocation-aware distance ranking, market context on every row,
and honest inventory/freshness badges. The same filter logic powers both the HTML
view (via server-rendered htmx partials) and the JSON API (`/api/cars`) — one
filter implementation, two render targets.

## Requirements

### Requirement: Filterable listing page
The system SHALL render a listing page at `/` that displays all cars as cards or rows,
each showing year, make, model, trim, mileage, transmission, annual repair cost,
longevity score, asking price, market comparison, and inventory freshness. Cards
link to the car detail page.

#### Scenario: Default view
- **WHEN** a user visits `/`
- **THEN** the page renders all cars, sorted by longevity score descending
- **AND** each card links to `/car.php?id=<id>`

#### Scenario: Timeless badge
- **WHEN** a car has `timeless: true` in the dataset
- **THEN** its card displays a "TIMELESS" badge with the `timeless_note` as a tooltip

#### Scenario: Market context on each row
- **WHEN** the feed renders a car with market stats
- **THEN** each row/card shows the price vs. market percentage (e.g. "+4%" or "-8%")
- **AND** cars above market are tinted with warning color, below market with success color

#### Scenario: Inventory freshness badge
- **WHEN** a car has a `freshness_status` of `fresh`, `stale`, or `expired`
- **THEN** each row/card shows an inventory badge: "AVAILABLE · checked 2h ago",
  "STALE · checked 26h ago", or "EXPIRED"
- **AND** cars from disabled sources show "REFERENCE DATA · not live inventory"

### Requirement: Live filtering via htmx
The system SHALL filter the listing live as the user adjusts controls, without a full
page reload. Filters: min longevity (range), max price (number), make (dropdown),
transmission (dropdown), fuel (dropdown), body type (dropdown), timeless-only
(checkbox), sort. The htmx request returns rendered HTML card partials (not JSON).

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

#### Scenario: Filter by body type
- **WHEN** a user selects "suv"
- **THEN** only SUV-bodied cars are shown

#### Scenario: Timeless-only toggle
- **WHEN** a user checks "Timeless only"
- **THEN** only cars with `timeless: true` are shown

#### Scenario: Combined filters
- **WHEN** a user sets make=Toyota AND min_longevity=80
- **THEN** only Toyota cars with longevity >= 80 are shown

#### Scenario: Empty result set
- **WHEN** filters exclude every car
- **THEN** the results container shows a "No cars match" empty state

#### Scenario: htmx returns HTML partials
- **WHEN** a filter changes and htmx fires a request for filtered results
- **THEN** the server returns rendered card HTML (not JSON)
- **AND** htmx swaps the results container with the new cards

### Requirement: Geolocation and distance ranking
The system SHALL support geolocation-aware filtering and sorting when the user grants
location access. Distance is computed via the Haversine formula.

#### Scenario: Use my location
- **WHEN** a user clicks "use my location" and grants geolocation permission
- **THEN** the feed filters to cars within a configurable distance (default 25 km)
- **AND** the sort mode switches to distance (nearest first)

#### Scenario: Max distance selector
- **WHEN** the user has shared their location
- **THEN** a distance selector appears with options: any, 5, 10, 25, 50, 100 km

#### Scenario: Distance shown on rows
- **WHEN** the user's location is known
- **THEN** each row shows the distance in km from the user's location

#### Scenario: Clear location
- **WHEN** a user clicks "clear" on the location filter
- **THEN** the distance filter is removed and sort reverts to longevity

#### Scenario: Cars without coordinates excluded from distance sort
- **WHEN** sorting by distance
- **THEN** cars without lat/lng are excluded from results (cannot compute distance)

### Requirement: Two view modes
The system SHALL support list view (text-dense, no images) and gallery view
(image-forward, CSS grid). The toggle is client-side Alpine state — no page reload.

#### Scenario: Default is list view
- **WHEN** a user visits `/`
- **THEN** the feed renders in list view by default (text-dense rows)

#### Scenario: Toggle to gallery
- **WHEN** a user clicks the gallery toggle button
- **THEN** the feed switches to gallery view: image-forward cards in a CSS Grid
  (`grid-template-columns: repeat(auto-fill, minmax(280px, 1fr))`)

#### Scenario: Toggle persists during session
- **WHEN** the user switches to gallery and applies a filter
- **THEN** the gallery view is preserved across htmx partial swaps

#### Scenario: Hero card in gallery
- **WHEN** in gallery view with no filters active
- **THEN** the top car renders as a large hero card above the grid

### Requirement: Sort options
The system SHALL offer sort modes: longevity (default, desc), price (asc/desc),
best value (desc), newest (desc), distance (asc, when location known).

#### Scenario: Best value sort
- **WHEN** a user selects "best value"
- **THEN** cars are sorted by `longevity_score / (price_czk / 100000)` descending

#### Scenario: Newest sort
- **WHEN** a user selects "newest"
- **THEN** cars are sorted by `scraped_at` descending

### Requirement: Filter facets derived from data
The system SHALL derive filter dropdown values (makes, transmissions, fuels, body
types) and range bounds (min/max longevity, max price) from the dataset — not
hardcoded.

#### Scenario: Make dropdown
- **WHEN** the listing page loads
- **THEN** the make dropdown contains every unique make present in the dataset
- **AND** makes are sorted alphabetically

#### Scenario: Longevity range bounds
- **WHEN** the listing page loads
- **THEN** the longevity slider min/max reflect the dataset's min/max longevity scores

### Requirement: Scrape freshness footer
The system SHALL display the time since last scrape, total cars, and available count
in the feed footer.

#### Scenario: Freshness footer
- **WHEN** the feed renders
- **THEN** the footer shows "Updated 3h ago · 847 cars · 312 available now"

### Requirement: Alpine drives htmx
The system SHALL use Alpine.js to hold client-side filter state and htmx to perform
server interactivity. Alpine state is the single source of truth for the query
string; htmx reads it and triggers the request.

#### Scenario: Alpine state serializes to query string
- **WHEN** a user interacts with any filter control
- **THEN** Alpine serializes the current filter state into a query string
- **AND** htmx includes that query string in the request
