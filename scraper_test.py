import sys
sys.path.insert(0, "/data/car-marketplace-data/scrape")
import scraper
# Clear any prior test rows so we measure only this run
db = scraper.get_db()
before = db.execute("SELECT COUNT(*) FROM parts_price_history WHERE source='autodoc.cz'").fetchone()[0]
print("autodoc rows before:", before)
scraper.scrape_parts()
after = db.execute("SELECT COUNT(*) FROM parts_price_history WHERE source='autodoc.cz'").fetchone()[0]
print("autodoc rows after:", after, "(+", after-before, "new)")
# Show sample
rows = db.execute("SELECT part_name, price_czk, scraped_at FROM parts_price_history WHERE source='autodoc.cz' ORDER BY price_czk ASC LIMIT 8").fetchall()
for r in rows:
    print(f"  {r['part_name'][:40]:40} {r['price_czk']} Kč")
# Trends written back?
trends = db.execute("SELECT DISTINCT cost_trend FROM repair_items WHERE cost_trend IS NOT NULL").fetchall()
print("repair_items with cost_trend set:", [t['cost_trend'] for t in trends])
