# ADR: SQLite + Python Scrapers

- **Status:** Accepted
- **Date:** 2026-08-21

## Context

The app needs live car listings and parts pricing from Prague classifieds. The data
layer must handle thousands of rows, support complex queries (filtering, aggregation,
market stats), and run with zero operational overhead. The scrapers need a proper
HTTP/parsing ecosystem.

## Decision

Use SQLite as the single data store and Python as the scraping language. The PHP
app reads from SQLite. A separate scheduler container runs the Python scrapers on
a cron schedule.

## Consequences

- **Positive:** Zero ops (SQLite is a single file). Python has superior scraping
  libraries (httpx, BeautifulSoup, Playwright). PHP stays simple — it only reads.
  The existing CarService function signatures remain unchanged.
- **Negative:** SQLite is single-writer (fine for this scale — one scraper writes at
  a time). No concurrent user writes (read-only product). Python adds a second
  runtime to the Docker setup.
- **Neutral:** The JSON seed file stays as a fallback if the database is empty.

## Alternatives Considered

| Alternative | Why Not |
|---|---|
| PostgreSQL | Requires a running DB process, connection management, separate container. Overkill for this scale. |
| PHP scrapers | PHP's HTTP ecosystem (Guzzle) works but parsing HTML in PHP is painful. BeautifulSoup is far better. |
| JSON file with lock | No aggregation queries. Computing market stats requires loading all data. Race conditions on concurrent writes. |
| Managed DB (PlanetScale, Neon) | External dependency, network latency, cost. Defeats the "run anywhere" principle. |
