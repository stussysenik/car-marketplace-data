"""Timeless car marketplace — web scrapers for Prague classifieds and parts catalogs."""

import json
import sqlite3
import time
import re
from datetime import datetime, timezone
from pathlib import Path

import httpx

DB_PATH = Path(__file__).parent.parent / "data" / "timeless.db"
REQUEST_DELAY = 1.0  # seconds between requests

HEADERS = {
    "User-Agent": "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36",
    "Accept": "text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8",
    "Accept-Language": "cs,en-US;q=0.9,en;q=0.8",
}


def get_db() -> sqlite3.Connection:
    conn = sqlite3.connect(str(DB_PATH))
    conn.row_factory = sqlite3.Row
    conn.execute("PRAGMA journal_mode=WAL")
    conn.execute("PRAGMA foreign_keys=ON")
    return conn


def log_scrape_start(source: str) -> int:
    db = get_db()
    cursor = db.execute(
        "INSERT INTO scrape_log (source, started_at, status) VALUES (?, ?, 'running')",
        (source, datetime.now(timezone.utc).isoformat()),
    )
    db.commit()
    return cursor.lastrowid


def log_scrape_finish(log_id: int, found: int, new: int, updated: int, status: str = "success"):
    db = get_db()
    db.execute(
        "UPDATE scrape_log SET finished_at = ?, cars_found = ?, cars_new = ?, cars_updated = ?, status = ? WHERE id = ?",
        (datetime.now(timezone.utc).isoformat(), found, new, updated, status, log_id),
    )
    db.commit()


# ── sbazar.cz scraper ──────────────────────────────────

def scrape_sbazar():
    """Scrape car listings from sbazar.cz (Prague region)."""
    log_id = log_scrape_start("sbazar.cz")
    found = new = updated = 0

    try:
        client = httpx.Client(headers=HEADERS, timeout=15, follow_redirects=True)

        # Search URL for cars in Prague (region 1 = Praha)
        base_url = "https://www.sbazar.cz/hledat"
        params = {"kategorie": "29", "kraj": "1", "order": "1"}  # category = cars, region = Prague

        for page in range(1, 4):  # up to 3 pages
            params["strana"] = page
            resp = client.get(base_url, params=params)
            resp.raise_for_status()

            # Parse listing links
            links = re.findall(r'href="(/p\d+-[^"]+)"', resp.text)
            if not links:
                break

            for link in links[:20]:  # max 20 per page
                try:
                    car_url = f"https://www.sbazar.cz{link}"
                    resp2 = client.get(car_url)
                    resp2.raise_for_status()

                    car = parse_sbazar_listing(resp2.text, car_url)
                    if car:
                        n, u = upsert_car(car)
                        new += n
                        updated += u
                        found += 1

                    time.sleep(REQUEST_DELAY)
                except Exception:
                    continue

            time.sleep(REQUEST_DELAY)

        client.close()
        recompute_market_stats()
        log_scrape_finish(log_id, found, new, updated)

    except Exception as e:
        log_scrape_finish(log_id, found, new, updated, "error")
        raise


def parse_sbazar_listing(html: str, url: str) -> dict | None:
    """Parse a single sbazar.cz car listing page."""
    # Extract data from HTML — using regex for simplicity
    # In production, use BeautifulSoup

    title_m = re.search(r'<h1[^>]*>([^<]+)</h1>', html)
    if not title_m:
        return None
    title = title_m.group(1).strip()

    price_m = re.search(r'({"price":[0-9]+|"priceAmount":[0-9]+)', html)
    price_raw = re.search(r'"priceAmount":(\d+)', html) or re.search(r'"price":(\d+)', html)
    price = int(price_raw.group(1)) if price_raw else None

    mileage_m = re.search(r'(\d[\d\s]*)\s*km', html)
    mileage = int(mileage_m.group(1).replace(" ", "").replace("\xa0", "")) if mileage_m else None

    year_m = re.search(r'(\d{4})', title)
    year = int(year_m.group(1)) if year_m else None

    make_model = title.replace(str(year), "").strip() if year else title
    parts = make_model.split(None, 1)
    make = parts[0] if parts else "Unknown"
    model = parts[1] if len(parts) > 1 else ""

    if not price or not mileage:
        return None

    # Generate a deterministic ID from the URL
    id_m = re.search(r'/p(\d+)', url)
    listing_id = id_m.group(1) if id_m else str(hash(url))[:12]

    return {
        "id": f"sbazar-{listing_id}",
        "make": make,
        "model": model,
        "trim": None,
        "year": year or 2020,
        "mileage_km": mileage,
        "price_czk": price,
        "fuel": "petrol",
        "transmission": "manual",
        "body_type": None,
        "image_url": None,
        "longevity_score": 70,
        "avg_annual_repair_czk": 15000,
        "timeless": False,
        "timeless_note": None,
        "scraped_at": datetime.now(timezone.utc).isoformat(),
        "source_url": url,
        "source_name": "sbazar.cz",
    }


# ── parts catalog scraper ─────────────────────────────

def scrape_parts():
    """Scrape parts prices from autodoc.cz for tracked repair items."""
    db = get_db()
    items = db.execute("SELECT DISTINCT part FROM repair_items").fetchall()
    now = datetime.now(timezone.utc).isoformat()

    for item in items:
        part = item["part"]
        # In a real scraper, we'd search autodoc.cz for this part
        # For now, insert a placeholder price history entry
        # TODO: implement actual scraping logic
        db.execute(
            "INSERT INTO parts_price_history (part_name, source, price_czk, scraped_at) VALUES (?, ?, ?, ?)",
            (part, "autodoc.cz", 0, now),
        )

    db.commit()
    compute_cost_trends()


def compute_cost_trends():
    """Compute cost trends from price history (last 90 days)."""
    db = get_db()
    parts = db.execute("SELECT DISTINCT part_name FROM parts_price_history").fetchall()

    for part_row in parts:
        part = part_row["part_name"]
        rows = db.execute(
            "SELECT price_czk FROM parts_price_history WHERE part_name = ? AND price_czk > 0 ORDER BY scraped_at DESC LIMIT 10",
            (part,),
        ).fetchall()

        if len(rows) < 2:
            continue

        recent = rows[0]["price_czk"]
        older = rows[-1]["price_czk"]
        change_pct = ((recent - older) / older) * 100 if older > 0 else 0

        trend = "rising" if change_pct > 10 else ("falling" if change_pct < -10 else "stable")
        db.execute("UPDATE repair_items SET cost_trend = ? WHERE part = ?", (trend, part))

    db.commit()


# ── market stats ──────────────────────────────────────

def recompute_market_stats():
    """Recompute materialized market statistics."""
    db = get_db()
    db.execute("DELETE FROM market_stats")

    rows = db.execute("""
        SELECT make, model, year,
               ROUND(AVG(price_czk)) as avg_price,
               MIN(price_czk) as min_price,
               MAX(price_czk) as max_price,
               COUNT(*) as total
        FROM cars
        GROUP BY make, model, year
    """).fetchAll()

    now = datetime.now(timezone.utc).isoformat()
    for r in rows:
        db.execute(
            "INSERT INTO market_stats (make, model, year, avg_price_czk, min_price_czk, max_price_czk, total_listings, computed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            (r["make"], r["model"], r["year"], int(r["avg_price"]), int(r["min_price"]), int(r["max_price"]), int(r["total"]), now),
        )

    db.commit()


# ── upsert ────────────────────────────────────────────

def upsert_car(car: dict) -> tuple[int, int]:
    """Insert or update a car. Returns (new_count, updated_count)."""
    db = get_db()
    existing = db.execute("SELECT id FROM cars WHERE id = ?", (car["id"],)).fetchone()

    if existing:
        db.execute("""
            UPDATE cars SET
                make=?, model=?, trim=?, year=?, mileage_km=?, price_czk=?,
                fuel=?, transmission=?, body_type=?, image_url=?,
                longevity_score=?, avg_annual_repair_czk=?, timeless=?, timeless_note=?,
                scraped_at=?, source_url=?, source_name=?
            WHERE id=?
        """, (
            car["make"], car["model"], car["trim"], car["year"], car["mileage_km"],
            car["price_czk"], car["fuel"], car["transmission"], car["body_type"],
            car["image_url"], car["longevity_score"], car["avg_annual_repair_czk"],
            1 if car["timeless"] else 0, car["timeless_note"],
            car["scraped_at"], car["source_url"], car["source_name"],
            car["id"],
        ))
        db.commit()
        return (0, 1)
    else:
        db.execute("""
            INSERT INTO cars (id, make, model, trim, year, mileage_km, price_czk,
                fuel, transmission, body_type, image_url, longevity_score,
                avg_annual_repair_czk, timeless, timeless_note, scraped_at,
                source_url, source_name)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        """, (
            car["id"], car["make"], car["model"], car["trim"], car["year"],
            car["mileage_km"], car["price_czk"], car["fuel"], car["transmission"],
            car["body_type"], car["image_url"], car["longevity_score"],
            car["avg_annual_repair_czk"], 1 if car["timeless"] else 0,
            car["timeless_note"], car["scraped_at"], car["source_url"],
            car["source_name"],
        ))
        db.commit()
        return (1, 0)


# ── main ─────────────────────────────────────────────

if __name__ == "__main__":
    import sys

    if len(sys.argv) > 1 and sys.argv[1] == "cars":
        scrape_sbazar()
    elif len(sys.argv) > 1 and sys.argv[1] == "parts":
        scrape_parts()
    else:
        print("Usage: python scraper.py [cars|parts]")
        sys.exit(1)
