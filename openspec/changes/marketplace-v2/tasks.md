## 1. SQLite Database & Schema

- [ ] 1.1 Create `data/timeless.db` SQLite database with schema: `cars`, `repair_items`, `market_stats`, `scrape_log`, `parts_price_history`
- [ ] 1.2 Write schema.sql for database initialization
- [ ] 1.3 Migrate existing `data/cars.json` seed data into SQLite on first boot
- [ ] 1.4 Add `data/timeless.db` to `.gitignore` (keep `cars.json` as seed fallback)

## 2. CarService → SQLite

- [ ] 2.1 Refactor `CarService::load_cars()` to read from SQLite instead of JSON file
- [ ] 2.2 Update `CarService::find_car()` to query SQLite
- [ ] 2.3 Update `CarService::filter_cars()` to use SQLite-backed data
- [ ] 2.4 Update `CarService::car_facets()` to derive facets from SQLite
- [ ] 2.5 Ensure all existing function signatures return the same array shape

## 3. Scandinavian Design System

- [ ] 3.1 Replace `assets/app.css` with full Scandinavian design token system: light + dark themes via CSS custom properties on `data-theme`
- [ ] 3.2 Add theme toggle inline script in `layout.php` `<head>` to prevent FOUC
- [ ] 3.3 Add theme toggle button in header nav
- [ ] 3.4 Implement light theme variable set: canvas `#FFFFFF`, ink `#000000`, alpha-black hierarchy
- [ ] 3.5 Implement dark theme variable set: canvas `#0A0A0A`, white ink, adjusted alpha values
- [ ] 3.6 Apply monospace font stack to all numeric values (prices, mileage, scores)
- [ ] 3.7 Apply 8px spacing rhythm, 24px mobile margins, 40–64px desktop margins
- [ ] 3.8 Replace all Tachyons dark-only color overrides with theme-aware custom properties
- [ ] 3.9 Ensure all borders use `1px solid` with alpha-black (light) or alpha-white (dark)
- [ ] 3.10 Remove all box-shadows, gradients, glow effects — replace with flat neutral surfaces
- [ ] 3.11 Set heading weights to 500–600 (not 700+), body weight 400
- [ ] 3.12 Set body font-size 16–18px, line-height 1.5–1.6

## 4. Feed Page — List & Gallery Views

- [ ] 4.1 Update `views/home.php` to show list view by default (text-dense rows, no images)
- [ ] 4.2 Add Alpine.js state for view mode (`list` / `gallery`)
- [ ] 4.3 Add list/gallery toggle button in feed header
- [ ] 4.4 Create list view renderer: monospace numbers, compact rows, bottom borders
- [ ] 4.5 Create gallery view renderer: CSS Grid with `repeat(auto-fill, minmax(280px, 1fr))`
- [ ] 4.6 Add market average comparison to each car row/card: price vs market ±%
- [ ] 4.7 Add repair urgency tag: ⚠ indicator with part name and trigger km
- [ ] 4.8 Add scrape freshness footer: "Updated X ago · N cars · M today"

## 5. Car Detail — Expanded Repair Items

- [ ] 5.1 Update `views/car.php` to show expandable repair items (Alpine.js)
- [ ] 5.2 Each repair item expands to show: category, labor hours, difficulty, source links, cost trend
- [ ] 5.3 Add "parts" tab grouping repairs by category (engine, brakes, suspension, etc.)
- [ ] 5.4 Add Total Cost of Ownership (TCO) display: price + remaining repairs
- [ ] 5.5 Add price vs market comparison with color-coded tag (above/at/below market)
- [ ] 5.6 Add similarity score breakdown for each similar car

## 6. Market Stats & Analytics

- [ ] 6.1 Implement market stats materialization on scrape (SQL `GROUP BY` for make/model/year)
- [ ] 6.2 Create `/analytics` page: market overview, price by make, common repairs, longevity by make, best value picks
- [ ] 6.3 Create `/api/analytics` JSON endpoint
- [ ] 6.4 Compute "best value" score: `longevity_score / (price_czk / 100000)`

## 7. Python Scrapers

- [ ] 7.1 Create `scrape/` directory with Python project (requirements.txt, scraper scripts)
- [ ] 7.2 Implement sbazar.cz car listings scraper with rate limiting (1 req/sec)
- [ ] 7.3 Implement autodoc.cz parts pricing scraper
- [ ] 7.4 Implement SQLite upsert logic (insert or update on conflict)
- [ ] 7.5 Implement market stats recomputation after each scrape
- [ ] 7.6 Implement parts price history tracking
- [ ] 7.7 Add scrape logging to `scrape_log` table

## 8. Docker Compose — App + Scheduler

- [ ] 8.1 Create `docker-compose.yml` with `app` (PHP) and `scheduler` (Python) services
- [ ] 8.2 Create `Dockerfile` for the scheduler container (Python + playwright)
- [ ] 8.3 Mount SQLite database as shared volume between app and scheduler
- [ ] 8.4 Configure cron in scheduler container for 6h car scrapes, daily parts scrapes

## 9. Health & API Updates

- [ ] 9.1 Update `/health` endpoint to return `last_scrape_at` and `total_cars`
- [ ] 9.2 Add `/api/repair-items?car_id=` endpoint for parts sourcing data
- [ ] 9.3 Update OpenAPI/`/api/cars` to include market data and freshness timestamp

## 10. Verification & Polish

- [ ] 10.1 Verify light/dark theme toggle works without FOUC
- [ ] 10.2 Verify list/gallery toggle switches without page reload
- [ ] 10.3 Verify feed filtering still works with SQLite-backed data
- [ ] 10.4 Verify car detail repair item expansion
- [ ] 10.5 Verify market stats appear on feed and detail pages
- [ ] 10.6 Verify analytics page renders with real data
- [ ] 10.7 Test responsive at 390px and 1440px viewports
- [ ] 10.8 Test keyboard navigation and focus states
- [ ] 10.9 Verify contrast ratios meet WCAG AA for all text on all surfaces
