"""Enrich the seed dataset for a visual-first, paywall-ready product.

Reads data/cars.json (the 12 hand-sourced cars) and produces
data/cars.enriched.json with:
  - body_type, exterior_color, image (local path) on every car
  - 8 new Prague-market cars added
  - repair-item sourcing: source_urls, cost_trend, aftermarket + used costs

Run: python scrape/enrich_seed.py
"""

import json
from pathlib import Path

ROOT = Path(__file__).parent.parent
SRC = ROOT / "data" / "cars.json"
DST = ROOT / "data" / "cars.json"
BACKUP = ROOT / "data" / "cars.seed-12.json"

# body type + exterior color for the 12 existing cars
EXISTING_META = {
    "lexus-rx350-2012-manual":       {"body_type": "SUV",        "exterior_color": "Silver"},
    "infiniti-fx35-2005":            {"body_type": "SUV",        "exterior_color": "Graphite"},
    "acura-tl-2007-manual":          {"body_type": "sedan",      "exterior_color": "White Pearl"},
    "toyota-landcruiser-2005":       {"body_type": "SUV",        "exterior_color": "Sand"},
    "honda-civic-2014-manual":      {"body_type": "hatchback",  "exterior_color": "Red"},
    "skoda-octavia-2016":            {"body_type": "liftback",   "exterior_color": "Grey"},
    "vw-passat-2015-dsg":            {"body_type": "wagon",      "exterior_color": "Black"},
    "bmw-335i-2010-n54":             {"body_type": "sedan",      "exterior_color": "Carbon Black"},
    "toyota-camry-2015":             {"body_type": "sedan",      "exterior_color": "Beige"},
    "mazda-3-2015-manual":           {"body_type": "hatchback",  "exterior_color": "Soul Red"},
    "kia-sportage-2017":             {"body_type": "SUV",        "exterior_color": "White"},
    "mercedes-e220-2012":            {"body_type": "sedan",      "exterior_color": "Obsidian Black"},
}

# sourcing enrichment per repair part: (urls, trend, aftermarket, used)
SOURCING = {
    "Water pump": (["https://www.autodoc.cz/homolog/search?..."], "stable", 0.7, 0.4),
    "Front suspension bushings": ([], "stable", 0.6, 0.3),
    "Catalytic converter (wear)": ([], "rising", 0.5, 0.3),
    "Brake pads + rotors (full set)": (["https://www.autodoc.cz/brembo"], "stable", 0.6, 0.3),
    "Brake pads + rotors (full)": ([], "stable", 0.6, 0.3),
    "Brakes (pads+rotors all)": ([], "stable", 0.6, 0.3),
    "Oxygen sensor": ([], "stable", 0.5, 0.3),
    "Fuel pump": ([], "stable", 0.6, 0.3),
    "Air suspension strut (if equipped)": ([], "rising", 0.4, 0.2),
    "Camshaft position sensor": ([], "stable", 0.5, 0.3),
    "Transmission service (full)": ([], "stable", 0.0, 0.0),
    "Clutch kit": ([], "stable", 0.6, 0.3),
    "Timing belt + water pump": (["https://www.autodoc.cz/gates"], "stable", 0.6, 0.0),
    "Motor mounts (set of 3)": ([], "stable", 0.5, 0.3),
    "Window regulators (rear)": ([], "stable", 0.5, 0.3),
    "Turbocharger (rebuild)": ([], "rising", 0.4, 0.2),
    "Clutch kit (heavy duty)": ([], "stable", 0.6, 0.3),
    "Front axle seals + wheel bearings": ([], "stable", 0.5, 0.3),
    "Leaf spring bushings": ([], "stable", 0.5, 0.2),
    "Injection pump service": ([], "rising", 0.0, 0.0),
    "Turbocharger (carbon/actuator)": ([], "rising", 0.4, 0.2),
    "Coil pack + spark plugs": (["https://www.autodoc.cz/ngk"], "stable", 0.5, 0.0),
    "DSG service (if auto) / Clutch (if manual)": ([], "stable", 0.0, 0.0),
    "DSG mechatronic unit": ([], "rising", 0.3, 0.2),
    "EGR valve + cooler clean/replace": ([], "stable", 0.5, 0.3),
    "DPF (diesel particulate filter)": ([], "rising", 0.4, 0.2),
    "Dual-mass flywheel + clutch": ([], "rising", 0.5, 0.3),
    "Turbocharger": ([], "rising", 0.4, 0.2),
    "High-pressure fuel pump (HPFP)": ([], "rising", 0.5, 0.3),
    "Turbo wastegate rattle / replacement": ([], "rising", 0.4, 0.2),
    "Injectors (N54)": ([], "rising", 0.4, 0.2),
    "Oil filter housing gasket leak": ([], "stable", 0.5, 0.3),
    "Water pump (electric)": ([], "rising", 0.4, 0.2),
    "CV axle boots": ([], "stable", 0.5, 0.2),
    "Catalytic converter": ([], "rising", 0.5, 0.3),
    "Struts (front pair)": (["https://www.autodoc.cz/bilstein"], "stable", 0.6, 0.3),
    "EGR valve": ([], "stable", 0.5, 0.3),
    "Air suspension strut (Airmatic, rear)": ([], "rising", 0.4, 0.2),
    "7G-Tronic conductor plate": ([], "rising", 0.3, 0.2),
    "Diesel particulate filter": ([], "rising", 0.4, 0.2),
}

# 8 new Prague-market cars (id matches image_manifest.json)
NEW_CARS = [
    {
        "id": "volvo-xc60-2018", "make": "Volvo", "model": "XC60", "year": 2018,
        "mileage_km": 130000, "price_czk": 420000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0800, "lng": 14.4300, "trim": "D4 AWD Geartronic",
        "timeless": True, "timeless_note": "SPA platform D4 — understated, overbuilt. The default choice of people who keep cars for 300k km.",
        "longevity_score": 86, "avg_annual_repair_czk": 16000,
        "body_type": "SUV", "exterior_color": "Crystal White",
        "common_failures": [
            {"part": "Turbocharger", "trigger_km": 160000, "cost_czk": 32000},
            {"part": "Diesel particulate filter", "trigger_km": 180000, "cost_czk": 28000},
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 150000, "cost_czk": 16000},
            {"part": "Front suspension bushings", "trigger_km": 160000, "cost_czk": 9000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 145000, "cost_czk": 10000},
        ],
    },
    {
        "id": "mercedes-c205-2016", "make": "Mercedes-Benz", "model": "C-Class", "year": 2016,
        "mileage_km": 140000, "price_czk": 380000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0900, "lng": 14.4000, "trim": "C200 9G-Tronic",
        "timeless": False, "timeless_note": None,
        "longevity_score": 74, "avg_annual_repair_czk": 20000,
        "body_type": "sedan", "exterior_color": "Polar White",
        "common_failures": [
            {"part": "Turbocharger", "trigger_km": 170000, "cost_czk": 35000},
            {"part": "7G-Tronic conductor plate", "trigger_km": 160000, "cost_czk": 22000},
            {"part": "Front suspension bushings", "trigger_km": 155000, "cost_czk": 11000},
            {"part": "Water pump", "trigger_km": 165000, "cost_czk": 10000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 150000, "cost_czk": 10000},
        ],
    },
    {
        "id": "audi-a4-2012", "make": "Audi", "model": "A4", "year": 2012,
        "mileage_km": 175000, "price_czk": 210000, "fuel": "diesel", "transmission": "manual",
        "lat": 50.0700, "lng": 14.4500, "trim": "2.0 TDI 6MT",
        "timeless": True, "timeless_note": "B8 2.0 TDI manual — the pragmatic timeless. Engine outlasts everything around it.",
        "longevity_score": 84, "avg_annual_repair_czk": 15000,
        "body_type": "wagon", "exterior_color": "Glacier White",
        "common_failures": [
            {"part": "Dual-mass flywheel + clutch", "trigger_km": 185000, "cost_czk": 26000},
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 180000, "cost_czk": 15000},
            {"part": "Turbocharger", "trigger_km": 195000, "cost_czk": 30000},
            {"part": "Front suspension bushings", "trigger_km": 185000, "cost_czk": 10000},
            {"part": "Diesel particulate filter", "trigger_km": 195000, "cost_czk": 26000},
        ],
    },
    {
        "id": "ford-focus-2015", "make": "Ford", "model": "Focus", "year": 2015,
        "mileage_km": 128000, "price_czk": 195000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0600, "lng": 14.4700, "trim": "1.0 EcoBoost 6MT",
        "timeless": False, "timeless_note": None,
        "longevity_score": 72, "avg_annual_repair_czk": 13000,
        "body_type": "hatchback", "exterior_color": "Race Red",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 150000, "cost_czk": 18000},
            {"part": "Timing belt + water pump", "trigger_km": 145000, "cost_czk": 12000},
            {"part": "Coil pack + spark plugs", "trigger_km": 150000, "cost_czk": 6000},
            {"part": "Front suspension bushings", "trigger_km": 160000, "cost_czk": 7000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 140000, "cost_czk": 8000},
        ],
    },
    {
        "id": "subaru-outback-2016", "make": "Subaru", "model": "Outback", "year": 2016,
        "mileage_km": 145000, "price_czk": 295000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0500, "lng": 14.4200, "trim": "2.5i Lineartronic",
        "timeless": True, "timeless_note": "Boxer + CVT with a real low range. The car people in Český Ráj drive into the ground and rebuild twice.",
        "longevity_score": 83, "avg_annual_repair_czk": 14000,
        "body_type": "wagon", "exterior_color": "Tungsten Metallic",
        "common_failures": [
            {"part": "CV axle boots", "trigger_km": 160000, "cost_czk": 7000},
            {"part": "Front suspension bushings", "trigger_km": 170000, "cost_czk": 9000},
            {"part": "Catalytic converter", "trigger_km": 195000, "cost_czk": 22000},
            {"part": "Water pump", "trigger_km": 175000, "cost_czk": 10000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 155000, "cost_czk": 9000},
        ],
    },
    {
        "id": "porsche-911-2012", "make": "Porsche", "model": "911", "year": 2012,
        "mileage_km": 95000, "price_czk": 1250000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.1000, "lng": 14.4100, "trim": "Carrera S PDK",
        "timeless": True, "timeless_note": "Rear-engine legend. Depreciation curve flattens; maintenance doesn't. The anti-depreciation asset.",
        "longevity_score": 80, "avg_annual_repair_czk": 30000,
        "body_type": "coupe", "exterior_color": "Guards Red",
        "common_failures": [
            {"part": "Water pump", "trigger_km": 120000, "cost_czk": 18000},
            {"part": "Front suspension bushings", "trigger_km": 130000, "cost_czk": 16000},
            {"part": "Transmission service (full)", "trigger_km": 120000, "cost_czk": 25000},
            {"part": "Oxygen sensor", "trigger_km": 140000, "cost_czk": 8000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 110000, "cost_czk": 22000},
        ],
    },
    {
        "id": "dacia-duster-2019", "make": "Dacia", "model": "Duster", "year": 2019,
        "mileage_km": 88000, "price_czk": 195000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0450, "lng": 14.4600, "trim": "1.0 TCe 6MT",
        "timeless": False, "timeless_note": None,
        "longevity_score": 70, "avg_annual_repair_czk": 9000,
        "body_type": "SUV", "exterior_color": "Mercury Grey",
        "common_failures": [
            {"part": "Turbocharger", "trigger_km": 130000, "cost_czk": 20000},
            {"part": "Timing belt + water pump", "trigger_km": 120000, "cost_czk": 9000},
            {"part": "Front suspension bushings", "trigger_km": 130000, "cost_czk": 5000},
            {"part": "Brakes (pads+rotors all)", "trigger_km": 110000, "cost_czk": 6000},
            {"part": "Window regulators (rear)", "trigger_km": 140000, "cost_czk": 4000},
        ],
    },
    {
        "id": "peugeot-308-2018", "make": "Peugeot", "model": "308", "year": 2018,
        "mileage_km": 110000, "price_czk": 215000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0650, "lng": 14.4450, "trim": "1.2 PureTech 6MT",
        "timeless": False, "timeless_note": None,
        "longevity_score": 76, "avg_annual_repair_czk": 11000,
        "body_type": "hatchback", "exterior_color": "Vertigo Blue",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 140000, "cost_czk": 22000},
            {"part": "Timing belt + water pump", "trigger_km": 130000, "cost_czk": 11000},
            {"part": "Coil pack + spark plugs", "trigger_km": 145000, "cost_czk": 5000},
            {"part": "Front suspension bushings", "trigger_km": 150000, "cost_czk": 7000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 125000, "cost_czk": 7000},
        ],
    },
]


def enrich_failure(f):
    """Add sourcing fields to a repair item."""
    urls, trend, aft_pct, used_pct = SOURCING.get(f["part"], ([], "stable", 0.0, 0.0))
    return {
        "part": f["part"],
        "trigger_km": f["trigger_km"],
        "cost_czk": f["cost_czk"],
        "source_urls": urls,
        "cost_trend": trend,
        "aftermarket_cost_czk": int(f["cost_czk"] * aft_pct) if aft_pct else None,
        "used_cost_czk": int(f["cost_czk"] * used_pct) if used_pct else None,
    }


def main():
    # back up the original 12-car seed once
    if SRC.exists() and not BACKUP.exists():
        BACKUP.write_text(SRC.read_text())
        print(f"Backed up original seed -> {BACKUP}")
    data = json.loads(SRC.read_text())
    cars = data["cars"]

    # enrich existing 12
    for c in cars:
        meta = EXISTING_META.get(c["id"], {})
        c["body_type"] = meta.get("body_type")
        c["exterior_color"] = meta.get("exterior_color")
        c["image_url"] = f"/assets/cars/{c['id']}.jpg"
        c["common_failures"] = [enrich_failure(f) for f in c["common_failures"]]

    # add 8 new
    for nc in NEW_CARS:
        nc["image_url"] = f"/assets/cars/{nc['id']}.jpg"
        nc["common_failures"] = [enrich_failure(f) for f in nc["common_failures"]]
        cars.append(nc)

    data["source"] = "Timeless curated dataset — Prague market. Repair costs are researched estimates; longevity is model-derived from known reliability, not per-VIN history. Images via Wikimedia Commons."
    data["car_count"] = len(cars)
    DST.write_text(json.dumps(data, indent=2, ensure_ascii=False))
    print(f"Wrote {len(cars)} cars -> {DST}")


if __name__ == "__main__":
    main()
