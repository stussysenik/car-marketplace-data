# Capability: car-detail

## Purpose

The car detail page is where the buyer decides. It shows the full repair profile:
longevity score, average annual repair cost, every common failure with its typical
trigger mileage and cost, a year-by-year projection to 200,000 km, and a set of
"similar" cars keyed on cost-to-own similarity — not badge similarity. This is the
product's moat made visible.

## Requirements

### Requirement: Car detail page
The system SHALL render a detail page at `/car.php?id=<id>` that shows the car's
full profile, repair data, cost projection, and similar cars.

#### Scenario: Car found
- **WHEN** a user visits `/car.php?id=lexus-rx350-2012-manual`
- **THEN** the page renders the car's header (year, make, model, trim, mileage,
  transmission, fuel, asking price), at-a-glance stats (longevity, avg repairs/yr,
  cost to 200k, km to 200k), common failures table, cost projection, and similar cars

#### Scenario: Car not found
- **WHEN** a user visits `/car.php?id=nonexistent`
- **THEN** the system returns HTTP 404

#### Scenario: Timeless callout
- **WHEN** a car has `timeless: true`
- **THEN** the detail page renders a "Why it's timeless" callout with the `timeless_note`

### Requirement: At-a-glance stats
The system SHALL compute and display four summary metrics on the detail page.

#### Scenario: Longevity score
- **WHEN** the detail page renders
- **THEN** the longevity score is shown with color coding: >= 85 accent, >= 70 yellow, < 70 red

#### Scenario: Cost to 200k
- **WHEN** the detail page renders
- **THEN** the total remaining repair cost to 200,000 km is shown (sum of all failures
  with trigger_km > current mileage and <= target)

#### Scenario: km to 200k
- **WHEN** the detail page renders
- **THEN** the remaining distance to 200,000 km is shown (target - current mileage)

### Requirement: Common failures table
The system SHALL render every common failure for the car, showing part name, typical
trigger mileage, and repair cost.

#### Scenario: Failures listed
- **WHEN** the detail page renders
- **THEN** each `common_failures` entry is shown as a table row with part, trigger_km, cost_czk

### Requirement: Cost projection to 200,000 km
The system SHALL project ownership costs from the car's current mileage to 200,000 km
and display them year-by-year. The projection is deterministic: a pure function of
(car, annual_km, target_km).

#### Scenario: Default annual km
- **WHEN** the detail page renders without an `annual_km` parameter
- **THEN** the projection assumes 15,000 km/year

#### Scenario: Custom annual km
- **WHEN** a user changes the annual km input
- **THEN** the page reloads with the projection recalculated using the new value

#### Scenario: Projection buckets failures by year
- **WHEN** the projection is computed
- **THEN** each failure is assigned to a year bucket based on (trigger_km - current_km) / annual_km
- **AND** the year-by-year view shows each year's failures and that year's total cost

#### Scenario: No failures expected
- **WHEN** all common failures have trigger_km <= current mileage
- **THEN** the projection shows a "No major failures expected before 200k" message

#### Scenario: Failures beyond target are excluded
- **WHEN** a failure has trigger_km > 200,000
- **THEN** it is excluded from the projection

#### Scenario: Failures already due are excluded
- **WHEN** a failure has trigger_km <= current mileage
- **THEN** it is excluded from the projection

### Requirement: Similar cars
The system SHALL find and display up to 4 "similar" cars, where similarity keys on
the repair-profile vector (cost-to-own proximity + longevity proximity + transmission
match + fuel match), NOT make/model badge similarity.

#### Scenario: Similarity ordering
- **WHEN** the detail page renders
- **THEN** similar cars are ordered by ascending similarity score (most similar first)

#### Scenario: Cross-make similarity
- **WHEN** two cars from different makes have similar cost-to-own and longevity
- **THEN** they rank as more similar than two cars from the same make with different
  cost profiles

#### Scenario: Score breakdown
- **WHEN** similar cars are computed
- **THEN** the score weights cost difference (dominant), longevity difference,
  transmission mismatch (+15), fuel mismatch (+10)

#### Scenario: Self excluded
- **WHEN** similar cars are computed for a given car
- **THEN** the car itself is never included in its own similar set

### Requirement: API callout
The system SHALL show the JSON API endpoint URL for the current car on the detail page.

#### Scenario: API link rendered
- **WHEN** the detail page renders
- **THEN** a code block shows `GET /api/car.php?id=<id>`
