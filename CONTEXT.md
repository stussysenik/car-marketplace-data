# CONTEXT — Timeless Car Marketplace

## Domain Language

### Car
A vehicle listing in the Prague market. Has a repair profile (longevity score,
common failures, annual repair cost) and market data (price vs. average, listing
source, scrape freshness). The unit of the product.

### RepairItem
An individual part that commonly fails on a specific car. Has a name, category
(engine, brakes, suspension, electrical, drivetrain, exhaust, body), trigger
mileage, cost, and sourcing information. A car has many RepairItems.

### CostProjection
A year-by-year schedule of expected failures from current mileage to 200,000 km.
Deterministic: pure function of (car, annual_km, target_km). The product's core
intellectual property.

### MarketStats
Aggregated data for a make/model/year band: average price, min/max, total
listings. Materialized after each scrape. Used to show a car's price relative
to the market.

### TotalCostOfOwnership
Asking price + total remaining repair cost to 200k km. The number that actually
matters for buying decisions. Displayed on every car card and detail page.

### Scrape
A single run of a data collector. Has a source, timestamp, status (running/
success/error), and counts (found, new, updated). Logged in `scrape_log`.

### Source
Where a car listing came from. sbazar.cz, auto.cz, etc. Stored on each car record.

## Design Principles

1. **The data is the design.** No decorative elements. Color is reserved for
   semantic meaning (longevity score, price vs. market, repair urgency).
2. **Scandinavian.** Typography-driven, generous whitespace, minimal chrome,
   monospace for numbers, 1px borders, barely-rounded corners.
3. **Light and dark.** CSS custom properties on `data-theme`. No flash on load.
4. **API-first.** Every capability is a JSON endpoint. The viewer consumes
   the same API.
5. **Deterministic.** Cost projections are pure functions. Same inputs, same
   outputs. No probabilities, no randomness.
