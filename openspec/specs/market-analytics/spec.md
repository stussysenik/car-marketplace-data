# Capability: market-analytics

## Purpose

A dedicated analytics page (`/analytics`) that surfaces market-level intelligence:
price trends over time, most common repairs across the inventory, longevity
distribution by make, and the best-value picks at any given moment. This is the
"truth and real data" layer — not per-car intelligence (that lives on the detail
page), but across the entire Prague market.

## Requirements

### Requirement: Analytics page at `/analytics`
The system SHALL render an analytics dashboard at `/analytics` with the
following sections:

1. **Market overview** — total cars, average price, average longevity, makes count,
   listing date range, last scrape
2. **Price by make** — average price per make, ranked
3. **Most common repairs** — which parts fail most often across all cars, with
   frequency and average cost
4. **Longevity by make** — average longevity score per make, ranked, with listing count
5. **Best value picks** — top 10 cars by value score (longevity / price ratio)

### Requirement: Market overview stats
The system SHALL compute and display:
- Total active listings in the database
- Average price across all cars
- Average longevity score
- Number of makes represented
- Newest and oldest listing timestamps
- Last scrape timestamp

#### Scenario: Overview totals
- **WHEN** the analytics page loads
- **THEN** the overview section shows total cars, average price, average longevity,
  and make count

### Requirement: Price by make
The system SHALL compute and display average price per make as a ranked list or bar
visualization. Makes are ordered by average price descending.

#### Scenario: Price bars
- **WHEN** the analytics page renders the price-by-make section
- **THEN** each make shows its average price with a bar proportional to the maximum

### Requirement: Most common repairs
The system SHALL aggregate `repair_items` across all cars to show:
- The 10 most frequently occurring repair items
- Their average cost
- Their frequency (how many cars have this failure)

#### Scenario: Repair ranking
- **WHEN** the analytics page renders the common repairs section
- **THEN** parts are ranked by frequency descending (most common first)
- **AND** each shows the part name, frequency count, and average cost

### Requirement: Longevity by make
The system SHALL compute average longevity score per make and display as a ranked
list. Each make shows: count of listings, avg longevity, avg price.

#### Scenario: Longevity ranking
- **WHEN** the analytics page renders the longevity-by-make section
- **THEN** makes are ranked by average longevity descending
- **AND** each shows make name, avg longevity, listing count, avg price

### Requirement: Best value picks
The system SHALL compute a "value score" for each car:
```
value_score = longevity_score / (price_czk / 100000)
```
And display the top 10, with a link to each car's detail page.

#### Scenario: Value ranking
- **WHEN** the analytics page renders the best value section
- **THEN** cars are ranked by value score descending
- **AND** each shows the car name, year, price, longevity, and value score
- **AND** each links to its detail page

### Requirement: Analytics API
The system SHALL expose analytics data via `/api/analytics` returning all computed
stats as JSON.

#### Scenario: Analytics JSON
- **WHEN** a client requests `GET /api/analytics`
- **THEN** the response includes `overview`, `price_by_make`, `common_repairs`,
  `longevity_by_make`, and `best_value` sections matching the HTML page
