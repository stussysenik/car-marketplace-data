import time
from playwright.sync_api import sync_playwright
import scraper
UA=("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36")
kws=["brzdové destičky","vodní čerpadlo","turbodmychadlo","ventil EGR","spojka sestava","katalyzátor","palivové čerpadlo","lambda sonda"]
with sync_playwright() as p:
    b = p.chromium.launch(headless=True, args=["--no-sandbox","--disable-blink-features=AutomationControlled"])
    ctx = b.new_context(user_agent=UA, locale="cs-CZ", viewport={"width":1440,"height":900})
    page = ctx.new_page()
    t_start=time.time()
    page.goto("https://www.autodoc.cz/", wait_until="commit", timeout=25000)
    for _ in range(10):
        time.sleep(2)
        if "AUTODOC" in page.title(): break
    print(f"warmup {time.time()-t_start:.0f}s home={page.title()[:30]}")
    ok=0
    for kw in kws:
        t0=time.time()
        html=scraper.fetch_search_html(page, kw)
        res=scraper.parse_autodoc_results(html) if html else []
        priced=[r for r in res if r["price_czk"]]
        if priced:
            ok+=1
            c=min(priced,key=lambda r:r["price_czk"])
            print(f"  [{kw}] {time.time()-t0:.0f}s {len(priced)} priced → cheapest {c['price_czk']}Kč")
        else:
            print(f"  [{kw}] {time.time()-t0:.0f}s NO PRICES")
        time.sleep(2)
    print(f"\n{ok}/{len(kws)} succeeded in {time.time()-t_start:.0f}s total")
    b.close()
