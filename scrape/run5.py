import sys; sys.path.insert(0,"/data/car-marketplace-data/scrape")
import time, scraper
# Only scrape a small subset for the live test
KEYWORDS = {
    "Brake pads + rotors (full set)": "brzdové destičky",
    "Water pump": "vodní čerpadlo",
    "Turbocharger": "turbodmychadlo",
    "EGR valve": "ventil EGR",
    "Catalytic converter": "katalyzátor",
}
from playwright.sync_api import sync_playwright
UA=("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36")
db = scraper.get_db()
now = scraper.datetime.now(scraper.timezone.utc).isoformat()
with sync_playwright() as p:
    b = p.chromium.launch(headless=True, args=["--no-sandbox","--disable-blink-features=AutomationControlled"])
    ctx = b.new_context(user_agent=UA, locale="cs-CZ", viewport={"width":1440,"height":900})
    page = ctx.new_page()
    t0=time.time()
    page.goto("https://www.autodoc.cz/", wait_until="commit", timeout=25000)
    for _ in range(10):
        time.sleep(2)
        if "AUTODOC" in page.title(): break
    print(f"warmup {time.time()-t0:.0f}s", flush=True)
    ok=0
    for part,kw in KEYWORDS.items():
        t1=time.time()
        html=scraper.fetch_search_html(page, kw)
        res=scraper.parse_autodoc_results(html) if html else []
        priced=[r for r in res if r["price_czk"]]
        if priced:
            ok+=1
            c=min(priced,key=lambda r:r["price_czk"])
            db.execute("INSERT INTO parts_price_history (part_name,source,price_czk,scraped_at) VALUES (?,?,?,?)",(part,"autodoc.cz",c["price_czk"],now))
            db.commit()
            print(f"  [OK] {part} → {c['price_czk']} Kč ({time.time()-t1:.0f}s)", flush=True)
        else:
            print(f"  [--] {part} no prices ({time.time()-t1:.0f}s)", flush=True)
        time.sleep(2)
    b.close()
print(f"\nDONE {ok}/{len(KEYWORDS)} in {time.time()-t0:.0f}s", flush=True)
