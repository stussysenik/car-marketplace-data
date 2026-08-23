# Capability: car-detail

## Purpose

The car detail page is where the buyer decides. It shows the full repair profile:
longevity score, average annual repair cost, every common failure with its typical
trigger mileage and cost, a year-by-year projection to 200,000 km, market price
comparison, TCO breakdown, image provenance, individual repair item sourcing, and a
set of "similar" cars keyed on cost-to-own similarity — not badge similarity. This is
the product's moat made visible.

## Requirements

### Requirement: Car detail page
The system SHALL render a detail page at `/car.php?id=<id>` that shows the car's
full profile, repair data, cost projection, market intelligence, and similar cars.

#### Scenario: Car found
- **WHEN** a user visits `/car.php?id=lexus-rx350-2012-manual`
- **THEN** the page renders the car's header (year, make, model, trim, mileage,
  transmission, fuel, asking price), at-a-glance stats (longevity, avg repairs/yr,
  cost to 200k, km to 200k, TCO), common failures table with sourcing, cost
  projection, market comparison, and similar cars

#### Scenario: Car not found
- **WHEN** a user visits `/car.php?id=nonexistent`
- **THEN** the system returns HTTP 404

#### Scenario: Timeless callout
- **WHEN** a car has `timeless: true`
- **THEN** the detail page renders a "Why it's timeless" callout with the `timeless_note`

#### Scenario: Inventory badge
- **WHEN** a car has a `freshness_status` and source info
- **THEN** the header shows the inventory badge (AVAILABLE / STALE / EXPIRED /
  REFERENCE DATA)

### Requirement: At-a-glance stats
The system SHALL compute and display five summary metrics on the detail page.

#### Scenario: Longevity score
- **WHEN** the detail page renders
- **THEN** the longevity score is shown with color coding: >= 85 success, >= 70 warning, < 70 danger

#### Scenario: Total cost of ownership (TCO)
- **WHEN** the detail page renders
- **THEN** the total cost of ownership (asking price + total remaining repair cost to
  200,000 km) is shown prominently
- **AND** a breakdown bar shows the percentage split between asking price and repairs

#### Scenario: Cost to 200k
- **WHEN** the detail page renders
- **THEN** the total remaining repair cost to 200,000 km is shown (sum of all failures
  with trigger_km > current mileage and <= target)

#### Scenario: km to 200k
- **WHEN** the detail page renders
- **THEN** the remaining distance to 200,000 km is shown (target - current mileage)

#### Scenario: Repairs per year
- **WHEN** the detail page renders
- **THEN** the average annual repair cost is shown

### Requirement: Market price comparison
The system SHALL display the car's price against the market average for its
make/model/year band.

#### Scenario: Above market
- **WHEN** a car's price is >5% above its market average
- **THEN** the price is tagged "above market" in warning color with the percentage

#### Scenario: Below market
- **WHEN** a car's price is >5% below its market average
- **THEN** the price is tagged "below market" in success color

#### Scenario: At market
- **WHEN** a car's price is within ±5% of its market average
- **THEN** the price is tagged "market price" in neutral color

#### Scenario: No market data
- **WHEN** no market stats exist for the make/model/year band
- **THEN** no market comparison badge is shown

### Requirement: Common failures table with sourcing
The system SHALL render every common failure for the car in a tabbed, categorized
table. Each failure is expandable to show sourcing, labor, difficulty, and cost trend.

#### Scenario: Failures grouped by category
- **WHEN** the detail page renders
- **THEN** failures are grouped into tabs by category (engine, brakes, suspension,
  electrical, drivetrain, exhaust, body)
- **AND** each tab shows the count of failures in that category

#### Scenario: Failures listed
- **WHEN** a category tab is active
- **THEN** each failure in that category shows: part name, trigger mileage, repair cost,
  urgency tag, and source link

#### Scenario: Expandable repair detail
- **WHEN** a user clicks a failure row
- **THEN** the row expands to show: category, labor hours, difficulty, cost trend,
  source URLs (with cheapest highlighted), and alternative costs (aftermarket, used)

#### Scenario: Urgency color coding
- **WHEN** a failure's trigger mileage is within 5,000 km of current mileage
- **THEN** the urgency tag uses danger color
- **AND** when within 15,000 km, warning color
- **AND** when overdue (trigger <= current), "overdue" label

### Requirement: Cost projection to 200,000 km
The system SHALL project ownership costs from the car's current mileage to 200,000 km
and display them year-by-year. The projection is deterministic: a pure function of
(car, annual_km, target_km).

#### Scenario: Default annual km
- **WHEN** the detail page renders without an `annual_km` parameter
- **THEN** the projection assumes 15,000 km/year

#### Scenario: Custom annual km
- **WHEN** a user changes the annual km input
- **THEN** the projection section reloads via htmx with the new value recalculated

#### Scenario: Projection buckets failures by year
- **WHEN** the projection is computed
- **THEN** each failure is assigned to a year bucket based on (trigger_km - current_km) / annual_km
- **AND** the year-by-year view shows each year's failures and that year's total cost

#### Scenario: No failures expected
- **WHEN** all common failures have trigger_km <= current mileage or > target
- **THEN** the projection shows a "No major failures expected before 200k" message

#### Scenario: Failures beyond target are excluded
- **WHEN** a failure has trigger_km > 200,000
- **THEN** it is excluded from the projection

#### Scenario: Failures already due are excluded
- **WHEN** a failure has trigger_km <= current mileage
- **THEN** it is excluded from the projection

### Requirement: Image provenance
The system SHALL display car images with clear provenance labeling and handle missing
images with explicit states.

#### Scenario: Advert image displayed
- **WHEN** a car has advert media (the seller's actual listing photo)
- **THEN** the detail page hero shows the advert image
- **AND** an "ADVERT" label is shown on the image

#### Scenario: Reference image labeled
- **WHEN** only reference imagery exists (model photo, not the actual listing)
- **THEN** the image is shown with a "REFERENCE" label indicating it does not depict
  the actual advert

#### Scenario: Missing image state
- **WHEN** a car has no images at all
- **THEN** a muted placeholder with the car's initials is shown
- **AND** no image is implied to depict the actual listing

### Requirement: Similar cars
The system SHALL find and display up to 4 "similar" cars, where similarity keys on
the repair-profile vector (cost-to-own proximity + longevity proximity + transmission
match + fuel match + price tier + body type + geolocation), NOT make/model badge
similarity.

#### Scenario: Similarity ordering
- **WHEN** the detail page renders
- **THEN** similar cars are ordered by ascending similarity score (most similar first)

#### Scenario: Cross-make similarity
- **WHEN** two cars from different makes have similar cost-to-own and longevity
- **THEN** they rank as more similar than two cars from the same make with different
  cost profiles

#### Scenario: Score breakdown
- **WHEN** similar cars are rendered
- **THEN** each shows the score component breakdown: cost proximity, longevity,
  transmission, fuel, price tier, body, geo

#### Scenario: Self excluded
- **WHEN** similar cars are computed for a given car
- **THEN** the car itself is never included in its own similar set

#### Scenario: Geolocation proximity in similarity
- **WHEN** both the origin and candidate cars have coordinates
- **THEN** geographic distance contributes to the similarity score (closer = more similar)

### Requirement: API callout
The system SHALL show the JSON API endpoint URL for the current car on the detail page.

#### Scenario: API link rendered
- **WHEN** the detail page renders
- **THEN** a code block shows `GET /api/car.php?id=<id>`
