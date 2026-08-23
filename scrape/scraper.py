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
#
# autodoc.cz sits behind Cloudflare's JS challenge, which a plain HTTP client
# cannot pass. We drive a headless Chromium (playwright): warm the homepage to
# clear the challenge, then read each search result page. Selectors target the
# `listing-item-inline` product cards (name + `product-price-new-wrap` price).

# Our canonical repair-item names → Czech search queries on autodoc.cz.
# Only parts we have a keyword for are scraped; unknown parts are skipped.
PART_KEYWORDS = {
    "Water pump": "vodní čerpadlo",
    "Water pump (electric)": "elektrické vodní čerpadlo",
    "Timing belt + water pump": "řasový řemen s vodním čerpadlem",
    "Timing chain": "řetěz rozvodu",
    "Oil filter housing gasket leak": "těsnění krytu olejového filtru",
    "High-pressure fuel pump (HPFP)": "vysokotlaké palivové čerpadlo",
    "Injectors (N54)": "vstřikovače",
    "Turbocharger": "turbodmychadlo",
    "Turbocharger (rebuild)": "turbodmychadlo",
    "Turbocharger (carbon/actuator)": "turbodmychadlo",
    "EGR valve": "ventil EGR",
    "EGR valve + cooler clean/replace": "ventil EGR",
    "DPF (diesel particulate filter)": "filtr pevných částic DPF",
    "DPF": "filtr pevných částic DPF",
    "Catalytic converter": "katalyzátor",
    "Oxygen sensor": "lambda sonda",
    "Brake pads + rotors (full set)": "brzdové destičky a kotouče",
    "Brake pads + rotors (full)": "brzdové destičky a kotouče",
    "Brakes (pads+rotors all)": "brzdové destičky a kotouče",
    "Front suspension bushings": "silentbloky přední náprava",
    "Struts (front pair)": "tlumiče přední",
    "Air suspension strut (if equipped)": "vzduchový tlumič",
    "Air suspension strut (Airmatic, rear)": "vzduchový tlumič zadní",
    "Fuel pump": "palivové čerpadlo",
    "Camshaft position sensor": "snímač valového hřídele",
    "Transmission service (full)": "servis převodovky",
    "Clutch kit": "spojka sestava",
    "Clutch kit (heavy duty)": "spojka sestava",
    "Dual-mass flywheel + clutch": "dvouhmotové setrvačník a spojka",
    "DSG mechatronic unit": "mechatronik DSG",
    "DSG service (if auto) / Clutch (if manual)": "servis DSG",
    "Injection pump service": "servis vstřikovače",
    "Front axle seals + wheel bearings": "zalisování přední náprava",
    "Leaf spring bushings": "žabice listových pružin",
    "Motor mounts (set of 3)": "podělovače motoru",
    "Window regulators (rear)": "zadní okenní mechanismus",
    "Coil pack + spark plugs": "zapašovací cívka a svíčky",
    "7G-Tronic conductor plate": "vodící deska 7G-Tronic",
    "CV axle boots": "kryty nábojů kol",
}

BROWSER_UA = (
    "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
    "(KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
)


def fetch_search_html(page, keyword, timeout=25000):
    """Load an autodoc.cz search page and return rendered HTML.

    autodoc.cz sits behind Cloudflare. The challenge clears on the homepage but
    re-triggers when the SPA re-navigates to search in rapid succession. We wait
    on the actual product selector (reliable signal the data has rendered) and,
    if it never appears, recover by re-warming the homepage and retrying.
    """
    search_url = "https://www.autodoc.cz/search?keyword=" + keyword.replace(" ", "%20")

    for attempt in range(3):
        page.goto(search_url, wait_until="commit", timeout=timeout)
        try:
            page.wait_for_selector(".listing-item-inline__product-name", timeout=15000)
        except Exception:
            # Products never rendered — likely a challenge re-trigger. Recover
            # by re-warming the homepage before trying again.
            page.goto("https://www.autodoc.cz/", wait_until="commit", timeout=timeout)
            for _ in range(8):
                time.sleep(2)
                if "AUTODOC" in page.title():
                    break
            time.sleep(2)
            continue

        # Selector matched; grab content (retry the transient SPA-routing error).
        for _ in range(5):
            try:
                return page.content()
            except Exception:
                time.sleep(1.5)
        try:
            return page.content()
        except Exception:
            return ""

    return ""


def parse_autodoc_results(html):
    """Parse a search page into `{part_number, name, price_czk}` dicts.

    Price is in Czech format: main units + superscript decimal + " Kč"
    (e.g. "309, <sup>99</sup> Kč" → 310 Kč rounded).
    """
    blocks = re.split(r"listing-item-inline__product-name", html)[1:]
    results = []
    for block in blocks:
        nm = re.match(r"[^>]*>([^<]+)<", block)
        if not nm:
            continue
        name = nm.group(1).strip()
        pm = re.search(r"product-price-new-wrap[^>]*>(.*?)</div>", block, re.S)
        price_czk = None
        if pm:
            sup = re.search(r"superscript[^>]*>(\d+)<", pm.group(1))
            main = re.match(r"([\d.,\s]+)", pm.group(1).strip())
            if main:
                whole = main.group(1).replace(" ", "").replace("\xa0", "").replace(",", "").replace(".", "")
                try:
                    price_czk = int(whole)
                    if sup:
                        # superscent is the decimal part: 309 + 99 → 309.99
                        price_czk = round(price_czk + int(sup.group(1)) / 100)
                except ValueError:
                    price_czk = None
        part_number = name.split()[0] if name else ""
        results.append({
            "part_number": part_number,
            "name": name,
            "price_czk": price_czk,
        })
    return results


def scrape_parts():
    """Scrape parts prices from autodoc.cz for tracked repair items.

    Each keyword gets a fresh browser context — Cloudflare flags accumulate on
    a shared context and break rapid successive searches, so we isolate every
    search. Each tracked part is searched by its Czech keyword and the cheapest
    priced result is recorded.
    """
    from playwright.sync_api import sync_playwright

    db = get_db()
    parts = [r["part"] for r in db.execute(
        "SELECT DISTINCT part FROM repair_items"
    ).fetchall()]
    now = datetime.now(timezone.utc).isoformat()

    keywords = [(p, PART_KEYWORDS[p]) for p in parts if p in PART_KEYWORDS]
    if not keywords:
        return

    with sync_playwright() as pw:
        browser = pw.chromium.launch(
            headless=True, args=["--no-sandbox", "--disable-blink-features=AutomationControlled"]
        )

        for part, keyword in keywords:
            try:
                html = _scrape_keyword(browser, keyword)
                results = parse_autodoc_results(html)
                priced = [r for r in results if r["price_czk"]]
                if not priced:
                    print(f"  {part} -> no priced results")
                    continue
                cheapest = min(priced, key=lambda r: r["price_czk"])
                db.execute(
                    "INSERT INTO parts_price_history (part_name, source, price_czk, scraped_at) VALUES (?, ?, ?, ?)",
                    (part, "autodoc.cz", cheapest["price_czk"], now),
                )
                db.commit()
                print(f"  {part} -> {cheapest['price_czk']} Kc")
            except Exception as e:
                print(f"  autodoc scrape failed for '{part}': {e}")

        browser.close()

    compute_cost_trends()


def _scrape_keyword(browser, keyword):
    """Scrape one keyword in a fresh browser context (avoids CF tainting)."""
    context = browser.new_context(
        user_agent=BROWSER_UA, locale="cs-CZ", viewport={"width": 1440, "height": 900}
    )
    try:
        page = context.new_page()
        return fetch_search_html(page, keyword)
    finally:
        context.close()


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
        record_listing_observation(db, car)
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
        record_listing_observation(db, car)
        db.commit()
        return (1, 0)


def record_listing_observation(db: sqlite3.Connection, car: dict) -> None:
    """Persist source, freshness, and advert-media evidence for one listing."""
    source_name = car.get("source_name") or "unknown-source"
    source_key = re.sub(r"[^a-z0-9]+", "-", source_name.lower()).strip("-") or "unknown"
    observed_at = car.get("scraped_at") or datetime.now(timezone.utc).isoformat()
    db.execute(
        "INSERT OR IGNORE INTO sources (source_key, name, access_mode, countries, enabled, configured_at) VALUES (?, ?, ?, ?, ?, ?)",
        (source_key, source_name, "manual" if source_key == "unknown-source" else "open", '["CZ"]', 0 if source_key == "unknown-source" else 1, observed_at),
    )
    db.execute(
        "INSERT OR IGNORE INTO listing_observations (car_id, source_key, observed_at, last_seen_at, availability) VALUES (?, ?, ?, ?, 'available')",
        (car["id"], source_key, observed_at, observed_at),
    )
    if car.get("image_url"):
        db.execute(
            "INSERT OR IGNORE INTO listing_media (car_id, source_key, media_url, provenance, status, fetched_at) VALUES (?, ?, ?, 'advert', 'unverified', ?)",
            (car["id"], source_key, car["image_url"], observed_at),
        )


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
