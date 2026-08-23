import time
from playwright.sync_api import sync_playwright
import scraper
UA=("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36")
kws=["brzdové destičky","vodní čerpadlo","turbodmychadlo","ventil EGR","spojka sestava","katalyzátor","řasový řemen s vodním čerpadlem","palivové čerpadlo","lambda sonda","tlumiče přední"]
with sync_playwright() as p:
    b = p.chromium.launch(headless=True, args=["--no-sandbox","--disable-blink-features=AutomationControlled"])
    ctx = b.new_context(user_agent=UA, locale="cs-CZ", viewport={"width":1440,"height":900})
    page = ctx.new_page()
    page.goto("https://www.autodoc.cz/", wait_until="commit", timeout=25000)
    for _ in range(10):
        time.sleep(2)
        if "AUTODOC" in page.title(): break
    print("home:", page.title())
    ok=0
    for kw in kws:
        t0=time.time()
        html=scraper.fetch_search_html(page, kw)
        n=html.count("listing-item-inline__product-name") if html else 0
        res=scraper.parse_autodoc_results(html)
        priced=[r for r in res if r["price_czk"]]
        status=f"cards={n} priced={len(priced)}" if priced else "NO PRICES"
        if priced: ok+=1
        print(f"  [{kw}] {time.time()-t0:.0f}s {status}")
        time.sleep(3)
    print(f"\n{ok}/{len(kws)} succeeded")
    b.close()
