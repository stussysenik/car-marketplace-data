# PRODUCT — Timeless Car Marketplace (Prague)

Locked 2026-08-21. Anything not on this page is a later change.

## The product, in one line

**Know which car to buy by what it may cost to keep alive to 200,000 km — repair
cost, common failures, longevity, and price context — not by the sticker price.**
API-first, viewer-second. Live data from Prague classifieds.

## The philosophy

*Zen and the Art of Motorcycle Maintenance*, applied to cars. Preventive care.
Knowing your machine. The cars that are engineered to be tended to and to last —
"timeless" over "trendy." CNC-grade precision in the data, not guesswork.

## What a person can do

1. **Find cars.** Browse cars available (Prague-sourced), filtered by longevity,
   cost-to-own, make, price, transmission, fuel, body type. Curated and, when
   verified, source-backed data from Czech classifieds.
2. **See the true cost.** For any car: average annual repair cost, the most common
   failure parts with their typical trigger mileage and price, and a year-by-year
   projection to 200k km.
3. **Compare to market.** Every car shows its price vs. the market average for
   its make/model/year band. Know if you're overpaying.
4. **Source parts.** Every repair item has sourcing links — autodoc.cz, alza.cz,
   partsouq.com — with the cheapest option highlighted and cost trends.
5. **Find similar cars.** "Similar" = similar cost-to-own + failure pattern +
   longevity, not just same make.
6. **Browse the market.** Analytics dashboard with price trends, most common
   repairs, longevity by make, and best-value picks.
7. **Use the API.** Every capability is a JSON endpoint first; the viewer
   consumes the same API.

## The data model

- `Car` = listing + embedded repair profile + market data + scrape freshness.
- `RepairItem` = individual part with category, trigger mileage, cost, labor
  hours, difficulty, sourcing links, and cost trend.
- `MarketStats` = materialized aggregates per make/model/year band.
- `CostProjection` = deterministic year-by-year schedule to 200k km.
- `TotalCostOfOwnership` = price + remaining repairs to 200k.

## Stack

Vanilla PHP (no framework) + Alpine.js + htmx + Tachyons (CDN) + vanilla JS.
SQLite for data. Python scrapers. Docker Compose for app + scheduler. No build
step. PHP built-in server. API returns JSON; viewer uses htmx partials + Alpine
micro-interactions.

## Design

Scandinavian design system. Light and dark themes via CSS custom properties.
Typography-driven, generous whitespace, monospace numbers, 1px borders, no
decorative effects. The data is the design.

## Honest bound

- Scraped data is as fresh as the last scrape (every 6h for cars, daily for parts).
- Repair costs are researched estimates cross-referenced with parts catalog prices.
- Longevity scores are model-derived from known reliability, not per-VIN history.
- Scraping depends on source site availability and structure.
