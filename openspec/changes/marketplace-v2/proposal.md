# Change: Marketplace V2

## Proposal

### Problem

The current product is a curated, static dataset of 13 hand-sourced cars with a
clean but dark-only UI. The data is fixed — no scraping, no real-time pricing,
no market context. The repair profiles are flat. There's no analytics layer and
no light theme. The product demonstrates the concept but doesn't deliver on the
core promise of "know what it actually costs to keep a car alive" because the
data isn't live and the market context is absent.

### Outcomes

1. **Real-time data.** Cars and parts scraped from Prague classifieds, stored in
   SQLite, refreshed every 6 hours. The database grows organically.
2. **Scandinavian design system.** Light and dark themes via CSS custom properties.
   Typography-driven, minimal chrome, no decorative effects.
3. **Rich repair profiles.** Every common failure is expandable with sourcing
   links, labor hours, difficulty, and cost trend.
4. **Market intelligence.** Every car shows its price vs. market average. The
   analytics page surfaces market-wide trends.
5. **Two feed views.** List view (text-dense, Craigslist-style) and gallery
   view (image-forward). Toggle is client-side state.
6. **TCO focus.** Total cost of ownership — price + repairs to 200k — is the
   primary comparison metric, not sticker price.

### Non-goals

- User accounts, authentication, favorites
- Direct purchasing or transaction facilitation
- Email alerts or notifications
- Mobile app (responsive web is enough)

### Trade-offs

| Decision | Alternative Considered | Reason |
|---|---|---|
| SQLite over Postgres | PostgreSQL | Zero ops, single file, sufficient for this scale. No need for a separate DB process. |
| Python scrapers alongside PHP | PHP scrapers | Python has better scraping ecosystem (httpx, bs4, playwright). Isolates failures. |
| Separate scheduler container | Cron on host | Docker-compose keeps it self-contained. The scheduler container runs the Python scripts. |
| Alpine.js for view toggle | htmx server-side toggle | View toggle is purely cosmetic — no server data needed. Alpine is the right tool. |
| No build step | Vite/webpack | Keeping the zero-build-step constraint. Tachyons via CDN, vanilla JS, no compilation. |

### Scope

**In scope:**
- SQLite schema and migration from JSON
- CarService refactored to read from SQLite
- Python scrapers for sbazar.cz (cars) and autodoc.cz (parts)
- Scandinavian design system (light + dark)
- Feed page with list/gallery toggle
- Enhanced car detail with repair item expansion
- Market stats materialization
- Analytics page
- Docker-compose for app + scheduler

**Out of scope (future):**
- Additional scrape sources (auto.cz, bazos, Facebook Marketplace)
- Price history trend charts (needs historical data accumulation)
- Internationalization
- API rate limiting / authentication
