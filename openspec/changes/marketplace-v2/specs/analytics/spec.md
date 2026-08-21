# Capability: Market Analytics Dashboard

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

1. **Market overview** — total cars, average price, average longevity, last update
2. **Price trends** — average price by make, trend over time (if historical data)
3. **Most common repairs** — which parts fail most often across all cars
4. **Longevity by make** — average longevity score per make, ranked
5. **Best value picks** — top 10 cars by (longevity / price) ratio

### Requirement: Market overview stats
The system SHALL compute and display:
- Total active listings in the database
- Average price across all cars
- Average longevity score
- Date range of listings (newest / oldest)
- Number of makes represented

### Requirement: Price trends
The system SHALL display average price per make as a bar chart or sortable table.
When historical data exists (from `parts_price_history` or a new `price_history`
table), show trend over time.

### Requirement: Most common repairs
The system SHALL aggregate `repair_items` across all cars to show:
- The 10 most frequently occurring repair items
- Their average cost
- The makes/models most affected

### Requirement: Longevity distribution
The system SHALL compute average longevity score per make and display as a
ranked list. Each make shows: count of listings, avg longevity, avg price.

### Requirement: Best value picks
The system SHALL compute a "value score" for each car:
```
value_score = longevity_score / (price_czk / 100000)
```
And display the top 10, with a link to each car's detail page.

### Requirement: Analytics API
The system SHALL expose analytics data via `/api/analytics` returning all
computed stats as JSON.
