# Timeless — know the car you buy

Buy the car, not the repair bill. Every car ranked by what it actually costs to
keep alive to **200,000 km** — common failures, researched repair costs, longevity.
Prague. Built API-first.

## Run it

```sh
php -S localhost:8123 -t .
```

No build step. No framework. No dependencies. PHP + Alpine.js + htmx + Tachyons.

- `/`            — live filterable listing
- `/car.php?id=` — repair profile · projection to 200k · similar cars
- `/api/cars`    — JSON list (same filters as the UI)
- `/api/car.php?id=` — JSON single car + projection + similar

## The philosophy

*Zen and the Art of Motorcycle Maintenance*, applied to cars. Preventive care.
Knowing your machine. The cars engineered to be tended to and to last —
**timeless** over trendy. CNC-grade precision in the data, not guesswork.

## Stack

Vanilla PHP · Alpine.js (client state) · htmx (server interactivity) ·
Tachyons (tokens, CDN) · vanilla JS. The viewer consumes the same JSON API —
the API is the product; the viewer is a product.

## Honest bound

Seed data is hand-sourced, not scraped live. Repair costs are researched
estimates; longevity is model-derived from known reliability, not per-VIN
history. See `PRODUCT.md`.
