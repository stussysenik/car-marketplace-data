# PRODUCT — Long-Ownership Car Intelligence (Prague)

Locked 2026-08-20. Anything not on this page is a later change.

## The product, in one line

**Know which car to buy by what it costs to keep alive to 200 km — repair cost, common
failures, and longevity — not by the sticker price.** API-first, viewer-second.

## The philosophy

*Zen and the Art of Motorcycle Maintenance*, applied to cars. Preventive care. Knowing
your machine. The cars that are engineered to be tended to and to last — "timeless" over
"trendy." CNC-grade precision in the data, not guesswork. Greg Isenberg charges for ideas;
this is that, applied: a deterministic, sourced answer to "what should I actually buy."

## What a person can do

1. **Find cars.** Browse cars available (Prague-sourced), filtered by longevity, cost-to-own,
   make, price, transmission, fuel.
2. **See the true cost.** For any car: average annual repair cost, the most common failure
   parts with their typical trigger mileage and price, and a year-by-year projection to
   200k km.
3. **Find similar cars.** "Similar" = similar cost-to-own + failure pattern + longevity, not
   just same make. A cheap-to-own Škoda and a cheap-to-own Toyota are more alike as purchases
   than two Škodas where one is a money pit.
4. **Use the API.** Every capability is a JSON endpoint first; the viewer consumes the same
   API. The API is a product; the viewer is a product.

## The data model (deterministic)

- `Car` = listing + embedded repair profile (one resource).
- Profile: `longevity_score` (0–100, likelihood to reach 200k km), `avg_annual_repair_czk`,
  `common_failures[]` (part, typical_trigger_km, cost_czk).
- Similarity keys on a repair-profile vector: cost band + failure pattern + longevity bucket.

## Stack

Vanilla PHP (no framework) + Alpine.js + htmx + Tachyons (CDN) + vanilla JS. No build step.
PHP built-in server. API returns JSON; viewer uses htmx partials + Alpine micro-interactions.

## Tonight's demo must land

- A landing page that filters cars live (htmx) by longevity / cost / make / price.
- A car detail page: repair profile, common failures, year-by-year cost to 200k, similar cars.
- A working JSON API for both.
- Curated "timeless" anchors present: Infiniti FX35, manual Lexus RX350, Acura TL/MDX.

## Honest bound (NOT PROVEN)

- Seed data is hand-sourced, not scraped live. Real-time auto.cz ingestion is later.
- Repair costs are researched estimates, not a live parts catalog. Named as estimates.
- Longevity scores are model-derived from known reliability, not per-VIN history.
