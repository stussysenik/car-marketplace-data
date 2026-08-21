# Capability: cost-projection

## Purpose

The cost projection is the product's core intellectual property: a deterministic,
sourced answer to "what will this car actually cost me to keep alive to 200,000 km?"
It takes the car's current mileage, its common failures (each with a typical trigger
mileage and researched repair cost), and the owner's annual mileage, and produces a
year-by-year schedule of expected failures and their cost. No guesswork, no
probabilities — a pure function of (car, annual_km, target_km).

## Requirements

### Requirement: Deterministic projection
The system SHALL compute a cost projection that is a pure function of the car data,
annual km, and target km. Given the same inputs, the output is always identical —
no randomness, no external calls, no hidden state.

#### Scenario: Same inputs, same output
- **WHEN** the projection is computed twice for the same (car, annual_km, target_km)
- **THEN** the results are byte-identical

### Requirement: Year-by-year schedule
The system SHALL produce a schedule of expected failures, each assigned to the year
in which its trigger mileage is reached, plus a per-year cost total.

#### Scenario: Failure year assignment
- **WHEN** a failure has trigger_km=160000 and the car has current_km=148000 with
  annual_km=15000
- **THEN** the failure is assigned to year ceil((160000-148000)/15000) = year 1

#### Scenario: Year total aggregation
- **WHEN** multiple failures fall in the same year
- **THEN** the year's total cost is the sum of those failures' costs

#### Scenario: Chronological ordering
- **WHEN** the projection is rendered
- **THEN** year buckets are ordered chronologically (year 1, year 2, ...)

### Requirement: Boundary conditions
The system SHALL exclude failures that are already due or beyond the target horizon.

#### Scenario: Already-due failures excluded
- **WHEN** a failure has trigger_km <= current mileage
- **THEN** it is excluded from the projection (already done or overdue)

#### Scenario: Beyond-target failures excluded
- **WHEN** a failure has trigger_km > 200,000
- **THEN** it is excluded from the projection (past the ownership horizon)

#### Scenario: No failures in horizon
- **WHEN** all failures are either already due or beyond 200,000 km
- **THEN** the projection shows zero remaining cost and an "all clear" message

### Requirement: Summary metrics
The system SHALL compute and expose summary metrics for the projection.

#### Scenario: Total remaining cost
- **WHEN** the projection is computed
- **THEN** `total_remaining_czk` is the sum of all included failures' costs

#### Scenario: km remaining
- **WHEN** the projection is computed
- **THEN** `km_remaining` is max(0, target_km - current_km)

#### Scenario: Years to target
- **WHEN** the projection is computed
- **THEN** `years_to_target` is km_remaining / annual_km, rounded to 1 decimal

### Requirement: Configurable annual km
The system SHALL accept an `annual_km` parameter to customize the projection to the
owner's driving habits, defaulting to 15,000 km/year.

#### Scenario: Default annual km
- **WHEN** no `annual_km` is provided
- **THEN** the projection uses 15,000 km/year

#### Scenario: Custom annual km
- **WHEN** `annual_km=20000` is provided
- **THEN** failures are assigned to earlier years (higher annual mileage reaches
  triggers sooner)

#### Scenario: Minimum annual km floor
- **WHEN** `annual_km` is provided below 1,000
- **THEN** the system clamps to 15,000 (prevents division-by-zero-scale distortion)

### Requirement: Target km
The system SHALL project to a configurable target mileage, defaulting to 200,000 km.

#### Scenario: Default target
- **WHEN** no target is specified
- **THEN** the projection targets 200,000 km
