# Capability: car-similarity

## Purpose

"Similar" in this product does not mean same make, same body style, or same price.
It means: *will this car cost about the same to own, and will it break in similar
ways?* A cheap-to-own Škoda and a cheap-to-own Toyota are closer purchases than two
Škodas where one is a money pit. Similarity is a distance function over the
repair-profile vector: cost-to-own proximity (dominant), longevity proximity,
transmission match, fuel match.

## Requirements

### Requirement: Repair-profile vector similarity
The system SHALL compute similarity as a weighted distance over the repair-profile
vector. Lower score = more similar.

#### Scenario: Cost proximity dominates
- **WHEN** two cars differ by 2,000 CZK/year in repair cost
- **THEN** this contributes more to the similarity score than a 10-point longevity
  difference (cost is weighted at 2x per 1000 CZK, longevity at 1x per point)

#### Scenario: Transmission mismatch penalty
- **WHEN** two cars have different transmissions
- **THEN** the score increases by 15 (a moderate penalty — transmission preference
  matters but isn't dominant)

#### Scenario: Fuel mismatch penalty
- **WHEN** two cars have different fuel types
- **THEN** the score increases by 10 (a smaller penalty — fuel is a preference, not
  a cost driver)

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
