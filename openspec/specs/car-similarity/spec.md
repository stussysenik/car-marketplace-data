# Capability: car-similarity

## Purpose

"Similar" in this product does not mean same make, same body style, or same price.
It means: *will this car cost about the same to own, and will it break in similar
ways?* A cheap-to-own Škoda and a cheap-to-own Toyota are closer purchases than two
Škodas where one is a money pit. Similarity is a distance function over the
repair-profile vector: cost-to-own proximity (dominant), longevity proximity,
transmission match, fuel match, price tier match, body type match, and geographic
proximity.

## Requirements

### Requirement: Repair-profile vector similarity
The system SHALL compute similarity as a weighted distance over the repair-profile
vector. Lower score = more similar.

#### Scenario: Cost proximity dominates
- **WHEN** two cars differ by 2,000 CZK/year in repair cost
- **THEN** this contributes more to the similarity score than a 10-point longevity
  difference (cost is weighted at 2x per 1000 CZK, longevity at 1x per point)

#### Scenario: Longevity proximity
- **WHEN** two cars differ by 15 points in longevity score
- **THEN** this contributes 15 to the similarity score (1x per point)

#### Scenario: Transmission mismatch penalty
- **WHEN** two cars have different transmissions
- **THEN** the score increases by 15 (a moderate penalty — transmission preference
  matters but isn't dominant)

#### Scenario: Fuel mismatch penalty
- **WHEN** two cars have different fuel types
- **THEN** the score increases by 10 (a smaller penalty — fuel is a preference, not
  a cost driver)

#### Scenario: Price tier match
- **WHEN** two cars are within 30% of each other's price
- **THEN** no price penalty is applied
- **AND** cars within 30–60% get +10, cars beyond 60% get +25

#### Scenario: Body type match
- **WHEN** two cars have different body types (e.g. SUV vs sedan)
- **THEN** the score increases by 8

#### Scenario: Geographic proximity
- **WHEN** both cars have coordinates and are within 5 km of each other
- **THEN** the geo contribution to the score is small (nearby = more similar)
- **AND** cars >15 km apart are capped at 30 points
- **AND** when either car lacks coordinates, geo contributes 0

### Requirement: Score breakdown transparency
The system SHALL expose the per-component score breakdown for each similar car so
the buyer can understand *why* it's similar.

#### Scenario: Breakdown shown
- **WHEN** similar cars are rendered on the detail page or returned via API
- **THEN** each similar car includes a `breakdown` object with: `cost_proximity`,
  `longevity`, `transmission`, `fuel`, `price_tier`, `body`, `geo`

#### Scenario: Zero components hidden
- **WHEN** a component contributes 0 (perfect match on that dimension)
- **THEN** it may be omitted from the visual breakdown (no need to show "+0")

### Requirement: Self exclusion
The system SHALL never include the origin car in its own similar set.

#### Scenario: Origin excluded
- **WHEN** computing similar cars for `lexus-rx350-2012-manual`
- **THEN** the result set does not contain `lexus-rx350-2012-manual`

### Requirement: Result ordering and limit
The system SHALL return up to 4 similar cars, ordered by ascending score.

#### Scenario: Most similar first
- **WHEN** similar cars are computed
- **THEN** the result is sorted by ascending score (lowest = most similar)

#### Scenario: Limit of 4
- **WHEN** there are more than 4 candidates
- **THEN** only the 4 lowest-scoring (most similar) are returned

### Requirement: Cross-make similarity
The system SHALL surface cross-make matches when cost-to-own and longevity align.

#### Scenario: Toyota and Honda match
- **WHEN** a Toyota and a Honda have similar avg_annual_repair_czk and longevity_score
- **THEN** they rank as more similar than two cars from the same make with divergent
  cost profiles

### Requirement: Graceful handling of missing origin
The system SHALL return an empty similar set when the origin car is not found.

#### Scenario: Unknown car
- **WHEN** similarity is requested for a non-existent car id
- **THEN** an empty array is returned (not an error)
