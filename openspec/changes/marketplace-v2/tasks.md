## 1. SQLite Database & Schema

- [x] 1.1 Create `data/timeless.db` SQLite database with schema: `cars`, `repair_items`, `market_stats`, `scrape_log`, `parts_price_history`
- [x] 1.2 Write schema.sql for database initialization
- [x] 1.3 Migrate existing `data/cars.json` seed data into SQLite on first boot
- [x] 1.4 Add `data/timeless.db` to `.gitignore` (keep `cars.json` as seed fallback)

## 2. CarService → SQLite

- [x] 2.1 Refactor `CarService::load_cars()` to read from SQLite instead of JSON file
- [x] 2.2 Update `CarService::find_car()` to query SQLite
- [x] 2.3 Update `CarService::filter_cars()` to use SQLite-backed data
- [x] 2.4 Update `CarService::car_facets()` to derive facets from SQLite
- [x] 2.5 Ensure all existing function signatures return the same array shape

## 3. Scandinavian Design System

- [x] 3.1 Replace `assets/app.css` with full Scandinavian design token system: light + dark themes via CSS custom properties on `data-theme`
- [x] 3.2 Add theme toggle inline script in `layout.php` `<head>` to prevent FOUC
- [x] 3.3 Add theme toggle button in header nav
- [x] 3.4 Implement light theme variable set: canvas `#FFFFFF`, ink `#000000`, alpha-black hierarchy
- [x] 3.5 Implement dark theme variable set: canvas `#0A0A0A`, white ink, adjusted alpha values
- [x] 3.6 Apply monospace font stack to all numeric values (prices, mileage, scores)
- [x] 3.7 Apply 8px spacing rhythm, 24px mobile margins, 40–64px desktop margins
- [x] 3.8 Replace all Tachyons dark-only color overrides with theme-aware custom properties
- [x] 3.9 Ensure all borders use `1px solid` with alpha-black (light) or alpha-white (dark)
- [x] 3.10 Remove all box-shadows, gradients, glow effects — replace with flat neutral surfaces
- [x] 3.11 Set heading weights to 500–600 (not 700+), body weight 400
- [x] 3.12 Set body font-size 16–18px, line-height 1.5–1.6

## 4. Feed Page — List & Gallery Views

- [x] 4.1 Update `views/home.php` to show list view by default (text-dense rows, no images)
- [x] 4.2 Add Alpine.js state for view mode (`list` / `gallery`)
- [x] 4.3 Add list/gallery toggle button in feed header
- [x] 4.4 Create list view renderer: monospace numbers, compact rows, bottom borders
- [x] 4.5 Create gallery view renderer: CSS Grid with `repeat(auto-fill, minmax(280px, 1fr))`
- [x] 4.6 Add market average comparison to each car row/card: price vs market ±%
- [x] 4.7 Add repair urgency tag: ⚠ indicator with part name and trigger km
- [x] 4.8 Add scrape freshness footer: "Updated X ago · N cars · M today"

## 5. Car Detail — Expanded Repair Items

- [x] 5.1 Update `views/car.php` to show expandable repair items (Alpine.js)
- [x] 5.2 Each repair item expands to show: category, labor hours, difficulty, source links, cost trend
- [x] 5.3 Add "parts" tab grouping repairs by category (engine, brakes, suspension, etc.)
- [x] 5.4 Add Total Cost of Ownership (TCO) display: price + remaining repairs
- [x] 5.5 Add price vs market comparison with color-coded tag (above/at/below market)
- [x] 5.6 Add similarity score breakdown for each similar car

## 6. Market Stats & Analytics

- [x] 6.1 Implement market stats materialization on scrape (SQL `GROUP BY` for make/model/year)
- [x] 6.2 Create `/analytics` page: market overview, price by make, common repairs, longevity by make, best value picks
- [x] 6.3 Create `/api/analytics` JSON endpoint
- [x] 6.4 Compute "best value" score: `longevity_score / (price_czk / 100000)`

## 7. Python Scrapers

- [x] 7.1 Create `scrape/` directory with Python project (requirements.txt, scraper scripts)
- [ ] 7.2 Implement sbazar.cz car listings scraper with rate limiting (1 req/sec)
- [ ] 7.3 Implement autodoc.cz parts pricing scraper
- [x] 7.4 Implement SQLite upsert logic (insert or update on conflict)
- [x] 7.5 Implement market stats recomputation after each scrape
- [ ] 7.6 Implement parts price history tracking
- [x] 7.7 Add scrape logging to `scrape_log` table

> Note: scraper scaffolding exists (`scraper.py`, `providers.py`) but has not
> produced a successful logged run. Known issue: `fetchAll()` vs `fetchall()` bug
> in market-stat recomputation (see paid-vision-launch audit).

## 8. Docker Compose — App + Scheduler

- [x] 8.1 Create `docker-compose.yml` with `app` (PHP) and `scheduler` (Python) services
- [x] 8.2 Create `Dockerfile` for the scheduler container (Python + playwright)
- [x] 8.3 Mount SQLite database as shared volume between app and scheduler
- [x] 8.4 Configure cron in scheduler container for 6h car scrapes, daily parts scrapes

> Note: volume mount issue identified (empty volume shadows seed/schema files on
> first Compose start). Resolved by moving init to a separate command.

## 9. Health & API Updates

- [x] 9.1 Update `/health` endpoint to return `last_scrape_at` and `total_cars`
- [x] 9.2 Add `/api/repair-items?car_id=` endpoint for parts sourcing data
- [x] 9.3 Update OpenAPI/`/api/cars` to include market data and freshness timestamp

## 10. Verification & Polish

- [x] 10.1 Verify light/dark theme toggle works without FOUC
- [x] 10.2 Verify list/gallery toggle switches without page reload
- [x] 10.3 Verify feed filtering still works with SQLite-backed data
- [x] 10.4 Verify car detail repair item expansion
- [x] 10.5 Verify market stats appear on feed and detail pages
- [x] 10.6 Verify analytics page renders with real data
- [ ] 10.7 Test responsive at 390px and 1440px viewports
- [ ] 10.8 Test keyboard navigation and focus states
- [ ] 10.9 Verify contrast ratios meet WCAG AA for all text on all surfaces
