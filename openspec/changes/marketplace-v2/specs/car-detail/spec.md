# Capability: Car Detail — Analytics & Market Intelligence

## Purpose

The car detail page gains a new analytics panel that shows how this car compares
to the market — not just in price, but in cost-to-own trajectory, repair cost
distribution, and depreciation curve. This is the "truth and real data" layer
that turns a listing into an informed decision.

## Requirements

### Requirement: Market price comparison
The system SHALL display the car's price against the market average for its
make/model/year band, showing the percentage difference and a visual indicator.

#### Scenario: Above market
- **WHEN** a car's price is >5% above its market average
- **THEN** the price is tagged "above market" in warning color

#### Scenario: Below market
- **WHEN** a car's price is >5% below its market average
- **THEN** the price is tagged "below market" in success color

#### Scenario: At market
- **WHEN** a car's price is within ±5% of its market average
- **THEN** the price is tagged "market price" in neutral color

### Requirement: Total cost of ownership (TCO)
The system SHALL compute and display a "true purchase cost": asking price +
total remaining repair cost to 200k km. This is the number that actually matters.

#### Scenario: TCO display
- **WHEN** a user views a car detail
- **THEN** the page shows "price to drive" = price_czk + total_remaining_czk
- **AND** this is compared to similar cars' TCO

### Requirement: Cost-to-own comparison chart
The system SHALL display a visual comparison of this car's annual repair cost
against the market average for its make/model band. A simple horizontal bar
suffices — no charting library needed.

#### Scenario: Bar comparison
- **WHEN** a car's avg_annual_repair_czk is compared to market
- **THEN** a bar chart with two bars renders: this car vs. market average

### Requirement: Depreciation projection
The system SHALL project the car's estimated value at 200k km based on the
depreciation curve of similar Prague listings. A simple linear model based on
the dataset's year/price distribution.

### Requirement: Individual car analytics
The system SHALL show the following per-car analytics:
1. "How this car compares" — percentile rankings for longevity, price, repair cost
   within its make/model band
2. "What to budget" — year-by-year repair cost projection with confidence
   (deterministic from current data)
3. "Repair timeline" — a visual timeline showing when each failure typically hits
   and what it costs
4. "Parts sourcing" — cheapest available source for each part, with link

### Requirement: Similarity transparency
The system SHALL show the similarity score breakdown for each similar car:
cost proximity, longevity proximity, transmission match, fuel match. This makes
the "why is this similar" question answerable.
