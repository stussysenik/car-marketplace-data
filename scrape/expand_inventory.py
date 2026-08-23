"""Expand the curated inventory with more Prague-market cars.

Adds 30 new cars across budget/mid/premium segments, then seeds them
into the SQLite database alongside the existing 20.

Run: python scrape/expand_inventory.py
"""

import json
import sqlite3
import sys
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).parent.parent
DB_PATH = ROOT / "data" / "timeless.db"
JSON_PATH = ROOT / "data" / "cars.json"

NOW = datetime.now(timezone.utc).isoformat()

# ── 30 new Prague-market cars ──────────────────────────
NEW_CARS = [
    # ── Budget segment (<200k) ──────────────────────────
    {
        "id": "fiat-500-2014", "make": "Fiat", "model": "500", "year": 2014,
        "mileage_km": 98000, "price_czk": 145000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0780, "lng": 14.4350, "trim": "1.2 69 Pop",
        "timeless": False, "timeless_note": None,
        "longevity_score": 74, "avg_annual_repair_czk": 9000,
        "body_type": "hatchback", "exterior_color": "Pasodoble Red",
        "common_failures": [
            {"part": "Coil pack + spark plugs", "trigger_km": 120000, "cost_czk": 4000},
            {"part": "Front suspension bushings", "trigger_km": 140000, "cost_czk": 5000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 110000, "cost_czk": 6000},
            {"part": "Window regulators (rear)", "trigger_km": 150000, "cost_czk": 3500},
            {"part": "Clutch kit", "trigger_km": 130000, "cost_czk": 9000},
        ],
    },
    {
        "id": "opel-corsa-2017", "make": "Opel", "model": "Corsa", "year": 2017,
        "mileage_km": 105000, "price_czk": 175000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0650, "lng": 14.4600, "trim": "1.4 90 Edition",
        "timeless": False, "timeless_note": None,
        "longevity_score": 71, "avg_annual_repair_czk": 10000,
        "body_type": "hatchback", "exterior_color": "Limestone Grey",
        "common_failures": [
            {"part": "Coil pack + spark plugs", "trigger_km": 130000, "cost_czk": 4500},
            {"part": "Timing belt + water pump", "trigger_km": 140000, "cost_czk": 9000},
            {"part": "Front suspension bushings", "trigger_km": 150000, "cost_czk": 5500},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 120000, "cost_czk": 6500},
            {"part": "Clutch kit", "trigger_km": 145000, "cost_czk": 10000},
        ],
    },
    {
        "id": "renault-clio-2016", "make": "Renault", "model": "Clio", "year": 2016,
        "mileage_km": 112000, "price_czk": 165000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0900, "lng": 14.4100, "trim": "0.9 TCe 90 Energy",
        "timeless": False, "timeless_note": None,
        "longevity_score": 69, "avg_annual_repair_czk": 11000,
        "body_type": "hatchback", "exterior_color": "Flamme Red",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 130000, "cost_czk": 16000},
            {"part": "Coil pack + spark plugs", "trigger_km": 125000, "cost_czk": 4000},
            {"part": "Front suspension bushings", "trigger_km": 140000, "cost_czk": 5500},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 115000, "cost_czk": 6000},
            {"part": "Clutch kit", "trigger_km": 135000, "cost_czk": 10000},
        ],
    },
    {
        "id": "hyundai-i30-2015", "make": "Hyundai", "model": "i30", "year": 2015,
        "mileage_km": 125000, "price_czk": 185000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0550, "lng": 14.4400, "trim": "1.6 GDI 120",
        "timeless": True, "timeless_note": "1.6 GDI — simple, timing chain, no turbo. Korean reliability at Czech prices.",
        "longevity_score": 83, "avg_annual_repair_czk": 8500,
        "body_type": "wagon", "exterior_color": "Phantom Black",
        "common_failures": [
            {"part": "Front suspension bushings", "trigger_km": 140000, "cost_czk": 5500},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 130000, "cost_czk": 6500},
            {"part": "Catalytic converter", "trigger_km": 190000, "cost_czk": 14000},
            {"part": "Struts (front pair)", "trigger_km": 160000, "cost_czk": 8000},
            {"part": "Oxygen sensor", "trigger_km": 170000, "cost_czk": 3500},
        ],
    },
    {
        "id": "kia-ceed-2016", "make": "Kia", "model": "Ceed", "year": 2016,
        "mileage_km": 118000, "price_czk": 195000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0700, "lng": 14.4650, "trim": "1.4 MPI 100",
        "timeless": True, "timeless_note": "Pre-turbo Ceed — MPI engine, timing chain. Slow but indestructible.",
        "longevity_score": 82, "avg_annual_repair_czk": 8000,
        "body_type": "wagon", "exterior_color": "Metal Stream",
        "common_failures": [
            {"part": "Front suspension bushings", "trigger_km": 135000, "cost_czk": 5000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 125000, "cost_czk": 6000},
            {"part": "Catalytic converter", "trigger_km": 185000, "cost_czk": 14000},
            {"part": "Struts (front pair)", "trigger_km": 155000, "cost_czk": 7500},
            {"part": "Oxygen sensor", "trigger_km": 165000, "cost_czk": 3500},
        ],
    },
    {
        "id": "seat-leon-2015", "make": "SEAT", "model": "Leon", "year": 2015,
        "mileage_km": 132000, "price_czk": 195000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0820, "lng": 14.4250, "trim": "1.4 TSI 122 FR",
        "timeless": False, "timeless_note": None,
        "longevity_score": 75, "avg_annual_repair_czk": 11000,
        "body_type": "hatchback", "exterior_color": "Emoción Red",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 145000, "cost_czk": 17000},
            {"part": "Timing belt + water pump", "trigger_km": 140000, "cost_czk": 10000},
            {"part": "Coil pack + spark plugs", "trigger_km": 140000, "cost_czk": 5000},
            {"part": "Front suspension bushings", "trigger_km": 150000, "cost_czk": 6000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 135000, "cost_czk": 7000},
        ],
    },
    # ── Mid-range (200-400k) ─────────────────────────────
    {
        "id": "toyota-rav4-2016", "make": "Toyota", "model": "RAV4", "year": 2016,
        "mileage_km": 115000, "price_czk": 345000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0600, "lng": 14.4300, "trim": "2.0 CVT AWD",
        "timeless": True, "timeless_note": "2AR-FE + CVT — the appliance SUV. Outlasts the mortgage.",
        "longevity_score": 91, "avg_annual_repair_czk": 9500,
        "body_type": "SUV", "exterior_color": "Atlantis Blue",
        "common_failures": [
            {"part": "Brakes (pads+rotors all)", "trigger_km": 130000, "cost_czk": 7500},
            {"part": "Water pump", "trigger_km": 165000, "cost_czk": 8500},
            {"part": "Catalytic converter", "trigger_km": 195000, "cost_czk": 16000},
            {"part": "Struts (front pair)", "trigger_km": 170000, "cost_czk": 10000},
            {"part": "Oxygen sensor", "trigger_km": 175000, "cost_czk": 4000},
        ],
    },
    {
        "id": "mazda-6-2016", "make": "Mazda", "model": "6", "year": 2016,
        "mileage_km": 120000, "price_czk": 285000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0750, "lng": 14.4500, "trim": "2.0 Skyactiv-G 145",
        "timeless": True, "timeless_note": "Skyactiv-G 145 + torque-auto — timing chain, no turbo. The driver's appliance.",
        "longevity_score": 87, "avg_annual_repair_czk": 10500,
        "body_type": "liftback", "exterior_color": "Machine Grey",
        "common_failures": [
            {"part": "Brakes (pads+rotors all)", "trigger_km": 135000, "cost_czk": 7000},
            {"part": "Front suspension bushings", "trigger_km": 155000, "cost_czk": 6500},
            {"part": "Catalytic converter", "trigger_km": 190000, "cost_czk": 16000},
            {"part": "Struts (front pair)", "trigger_km": 165000, "cost_czk": 9000},
            {"part": "Oxygen sensor", "trigger_km": 170000, "cost_czk": 4000},
        ],
    },
    {
        "id": "vw-golf-7-2015", "make": "Volkswagen", "model": "Golf", "year": 2015,
        "mileage_km": 135000, "price_czk": 245000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0680, "lng": 14.4150, "trim": "1.4 TSI 122 Comfortline",
        "timeless": False, "timeless_note": None,
        "longevity_score": 76, "avg_annual_repair_czk": 12000,
        "body_type": "hatchback", "exterior_color": "Tornado Red",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 150000, "cost_czk": 18000},
            {"part": "Timing belt + water pump", "trigger_km": 145000, "cost_czk": 10000},
            {"part": "Coil pack + spark plugs", "trigger_km": 145000, "cost_czk": 5000},
            {"part": "Front suspension bushings", "trigger_km": 155000, "cost_czk": 6000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 140000, "cost_czk": 7000},
        ],
    },
    {
        "id": "ford-kuga-2017", "make": "Ford", "model": "Kuga", "year": 2017,
        "mileage_km": 108000, "price_czk": 295000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0500, "lng": 14.4550, "trim": "1.5 EcoBoost 150 Titanium",
        "timeless": False, "timeless_note": None,
        "longevity_score": 73, "avg_annual_repair_czk": 13500,
        "body_type": "SUV", "exterior_color": "Moondust Silver",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 140000, "cost_czk": 19000},
            {"part": "Timing belt + water pump", "trigger_km": 135000, "cost_czk": 11000},
            {"part": "Coil pack + spark plugs", "trigger_km": 140000, "cost_czk": 5500},
            {"part": "Front suspension bushings", "trigger_km": 150000, "cost_czk": 6500},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 125000, "cost_czk": 7000},
        ],
    },
    {
        "id": "skoda-superb-2016", "make": "Škoda", "model": "Superb", "year": 2016,
        "mileage_km": 145000, "price_czk": 325000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0950, "lng": 14.4200, "trim": "2.0 TDI DSG L&K",
        "timeless": False, "timeless_note": None,
        "longevity_score": 72, "avg_annual_repair_czk": 16000,
        "body_type": "liftback", "exterior_color": "Moon White",
        "common_failures": [
            {"part": "DSG mechatronic unit", "trigger_km": 160000, "cost_czk": 42000},
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 155000, "cost_czk": 13000},
            {"part": "DPF", "trigger_km": 175000, "cost_czk": 24000},
            {"part": "Turbocharger", "trigger_km": 170000, "cost_czk": 28000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 150000, "cost_czk": 8500},
        ],
    },
    {
        "id": "audi-a3-2015", "make": "Audi", "model": "A3", "year": 2015,
        "mileage_km": 128000, "price_czk": 275000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0850, "lng": 14.4350, "trim": "1.4 TFSI 122 S tronic",
        "timeless": False, "timeless_note": None,
        "longevity_score": 74, "avg_annual_repair_czk": 13000,
        "body_type": "hatchback", "exterior_color": "Scuba Blue",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 145000, "cost_czk": 19000},
            {"part": "Timing belt + water pump", "trigger_km": 140000, "cost_czk": 10000},
            {"part": "Coil pack + spark plugs", "trigger_km": 140000, "cost_czk": 5000},
            {"part": "Front suspension bushings", "trigger_km": 150000, "cost_czk": 6500},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 135000, "cost_czk": 7500},
        ],
    },
    {
        "id": "bmw-320d-2014", "make": "BMW", "model": "320", "year": 2014,
        "mileage_km": 155000, "price_czk": 295000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0720, "lng": 14.4600, "trim": "320d N47 xDrive",
        "timeless": False, "timeless_note": None,
        "longevity_score": 68, "avg_annual_repair_czk": 22000,
        "body_type": "sedan", "exterior_color": "Mineral White",
        "common_failures": [
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 160000, "cost_czk": 14000},
            {"part": "DPF", "trigger_km": 175000, "cost_czk": 24000},
            {"part": "Turbocharger", "trigger_km": 170000, "cost_czk": 28000},
            {"part": "Timing chain", "trigger_km": 165000, "cost_czk": 18000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 155000, "cost_czk": 9000},
        ],
    },
    {
        "id": "volvo-s60-2015", "make": "Volvo", "model": "S60", "year": 2015,
        "mileage_km": 138000, "price_czk": 265000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0620, "lng": 14.4250, "trim": "D4 Geartronic",
        "timeless": True, "timeless_note": "D4 Drive-E — Volvo's best diesel. Overbuilt block, timing chain, no DPF nightmares.",
        "longevity_score": 84, "avg_annual_repair_czk": 14000,
        "body_type": "sedan", "exterior_color": "Ice White",
        "common_failures": [
            {"part": "Turbocharger", "trigger_km": 165000, "cost_czk": 30000},
            {"part": "Diesel particulate filter", "trigger_km": 185000, "cost_czk": 26000},
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 155000, "cost_czk": 15000},
            {"part": "Front suspension bushings", "trigger_km": 160000, "cost_czk": 8000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 145000, "cost_czk": 8500},
        ],
    },
    {
        "id": "honda-accord-2015", "make": "Honda", "model": "Accord", "year": 2015,
        "mileage_km": 125000, "price_czk": 285000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0580, "lng": 14.4450, "trim": "2.4 i-VTEC Executive",
        "timeless": True, "timeless_note": "K24 i-VTEC — Honda's torque monster V6-killer. Timing chain, 300k+ km standard.",
        "longevity_score": 90, "avg_annual_repair_czk": 10000,
        "body_type": "sedan", "exterior_color": "Alabaster Silver",
        "common_failures": [
            {"part": "Brakes (pads+rotors all)", "trigger_km": 140000, "cost_czk": 7500},
            {"part": "Water pump", "trigger_km": 165000, "cost_czk": 9000},
            {"part": "Catalytic converter", "trigger_km": 195000, "cost_czk": 15000},
            {"part": "Struts (front pair)", "trigger_km": 170000, "cost_czk": 9500},
            {"part": "Oxygen sensor", "trigger_km": 175000, "cost_czk": 4000},
        ],
    },
    {
        "id": "nissan-qashqai-2017", "make": "Nissan", "model": "Qashqai", "year": 2017,
        "mileage_km": 98000, "price_czk": 255000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0670, "lng": 14.4700, "trim": "1.2 Dig-T 115 CVT",
        "timeless": False, "timeless_note": None,
        "longevity_score": 73, "avg_annual_repair_czk": 11000,
        "body_type": "SUV", "exterior_color": "Pearl White",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 130000, "cost_czk": 17000},
            {"part": "Coil pack + spark plugs", "trigger_km": 125000, "cost_czk": 4500},
            {"part": "Front suspension bushings", "trigger_km": 140000, "cost_czk": 5500},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 120000, "cost_czk": 6500},
            {"part": "Catalytic converter", "trigger_km": 185000, "cost_czk": 15000},
        ],
    },
    {
        "id": "mitsubishi-outlander-2016", "make": "Mitsubishi", "model": "Outlander", "year": 2016,
        "mileage_km": 135000, "price_czk": 275000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0480, "lng": 14.4350, "trim": "2.0 CVT AWD",
        "timeless": True, "timeless_note": "4B11 2.0 MIVEC — timing chain, no turbo. Mitsubishi's quiet achiever.",
        "longevity_score": 82, "avg_annual_repair_czk": 11000,
        "body_type": "SUV", "exterior_color": "Cool Silver",
        "common_failures": [
            {"part": "Brakes (pads+rotors all)", "trigger_km": 145000, "cost_czk": 7000},
            {"part": "Front suspension bushings", "trigger_km": 155000, "cost_czk": 6000},
            {"part": "Catalytic converter", "trigger_km": 190000, "cost_czk": 15000},
            {"part": "Struts (front pair)", "trigger_km": 165000, "cost_czk": 8500},
            {"part": "Oxygen sensor", "trigger_km": 170000, "cost_czk": 3500},
        ],
    },
    # ── Premium (400k+) ──────────────────────────────────
    {
        "id": "mercedes-glc-2018", "make": "Mercedes-Benz", "model": "GLC", "year": 2018,
        "mileage_km": 105000, "price_czk": 485000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0880, "lng": 14.4450, "trim": "GLC 220d 9G-Tronic",
        "timeless": False, "timeless_note": None,
        "longevity_score": 70, "avg_annual_repair_czk": 24000,
        "body_type": "SUV", "exterior_color": "Brilliant Blue",
        "common_failures": [
            {"part": "Air suspension strut (Airmatic, rear)", "trigger_km": 150000, "cost_czk": 26000},
            {"part": "Turbocharger", "trigger_km": 165000, "cost_czk": 30000},
            {"part": "EGR valve", "trigger_km": 150000, "cost_czk": 13000},
            {"part": "7G-Tronic conductor plate", "trigger_km": 155000, "cost_czk": 18000},
            {"part": "Diesel particulate filter", "trigger_km": 180000, "cost_czk": 25000},
        ],
    },
    {
        "id": "bmw-520d-2017", "make": "BMW", "model": "520", "year": 2017,
        "mileage_km": 125000, "price_czk": 465000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0830, "lng": 14.4150, "trim": "520d B47 xDrive",
        "timeless": False, "timeless_note": None,
        "longevity_score": 72, "avg_annual_repair_czk": 23000,
        "body_type": "sedan", "exterior_color": "Carbon Black",
        "common_failures": [
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 150000, "cost_czk": 14000},
            {"part": "DPF", "trigger_km": 175000, "cost_czk": 24000},
            {"part": "Turbocharger", "trigger_km": 170000, "cost_czk": 28000},
            {"part": "Timing chain", "trigger_km": 165000, "cost_czk": 20000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 140000, "cost_czk": 9500},
        ],
    },
    {
        "id": "audi-a6-2016", "make": "Audi", "model": "A6", "year": 2016,
        "mileage_km": 140000, "price_czk": 425000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0780, "lng": 14.4550, "trim": "2.0 TDI 190 S tronic",
        "timeless": False, "timeless_note": None,
        "longevity_score": 71, "avg_annual_repair_czk": 20000,
        "body_type": "wagon", "exterior_color": "Mythos Black",
        "common_failures": [
            {"part": "Turbocharger", "trigger_km": 160000, "cost_czk": 28000},
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 155000, "cost_czk": 14000},
            {"part": "Diesel particulate filter", "trigger_km": 180000, "cost_czk": 26000},
            {"part": "Front suspension bushings", "trigger_km": 165000, "cost_czk": 9000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 145000, "cost_czk": 9000},
        ],
    },
    {
        "id": "lexus-nx-2017", "make": "Lexus", "model": "NX", "year": 2017,
        "mileage_km": 95000, "price_czk": 495000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0920, "lng": 14.4300, "trim": "300h AWD E-Four",
        "timeless": True, "timeless_note": "Hybrid 2AR-FXE — Atkinson cycle + eCVT. Engine brakes last because the electric motor shares the load.",
        "longevity_score": 92, "avg_annual_repair_czk": 12000,
        "body_type": "SUV", "exterior_color": "Sonic Titanium",
        "common_failures": [
            {"part": "Brakes (pads+rotors all)", "trigger_km": 120000, "cost_czk": 8000},
            {"part": "Water pump", "trigger_km": 155000, "cost_czk": 9500},
            {"part": "Catalytic converter", "trigger_km": 195000, "cost_czk": 18000},
            {"part": "Struts (front pair)", "trigger_km": 165000, "cost_czk": 10000},
            {"part": "Oxygen sensor", "trigger_km": 170000, "cost_czk": 4000},
        ],
    },
    {
        "id": "jaguar-xf-2016", "make": "Jaguar", "model": "XF", "year": 2016,
        "mileage_km": 110000, "price_czk": 395000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0800, "lng": 14.4650, "trim": "2.0d 180 R-Sport",
        "timeless": False, "timeless_note": None,
        "longevity_score": 65, "avg_annual_repair_czk": 26000,
        "body_type": "sedan", "exterior_color": "Rhodium Silver",
        "common_failures": [
            {"part": "Turbocharger", "trigger_km": 145000, "cost_czk": 30000},
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 140000, "cost_czk": 15000},
            {"part": "DPF", "trigger_km": 170000, "cost_czk": 26000},
            {"part": "Front suspension bushings", "trigger_km": 150000, "cost_czk": 10000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 130000, "cost_czk": 9500},
        ],
    },
    {
        "id": "landrover-discovery-2017", "make": "Land Rover", "model": "Discovery", "year": 2017,
        "mileage_km": 118000, "price_czk": 520000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0550, "lng": 14.4200, "trim": "3.0 TD6 HSE",
        "timeless": False, "timeless_note": None,
        "longevity_score": 58, "avg_annual_repair_czk": 38000,
        "body_type": "SUV", "exterior_color": "Indus Silver",
        "common_failures": [
            {"part": "Air suspension strut (if equipped)", "trigger_km": 135000, "cost_czk": 24000},
            {"part": "Turbocharger", "trigger_km": 150000, "cost_czk": 32000},
            {"part": "EGR valve", "trigger_km": 140000, "cost_czk": 15000},
            {"part": "DPF", "trigger_km": 170000, "cost_czk": 28000},
            {"part": "Transmission service (full)", "trigger_km": 160000, "cost_czk": 22000},
        ],
    },
    {
        "id": "vw-tiguan-2018", "make": "Volkswagen", "model": "Tiguan", "year": 2018,
        "mileage_km": 102000, "price_czk": 345000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0650, "lng": 14.4500, "trim": "1.4 TSI 150 DSG",
        "timeless": False, "timeless_note": None,
        "longevity_score": 74, "avg_annual_repair_czk": 13500,
        "body_type": "SUV", "exterior_color": "White Silver",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 140000, "cost_czk": 18000},
            {"part": "Timing belt + water pump", "trigger_km": 135000, "cost_czk": 10000},
            {"part": "Coil pack + spark plugs", "trigger_km": 135000, "cost_czk": 5000},
            {"part": "Front suspension bushings", "trigger_km": 145000, "cost_czk": 6000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 125000, "cost_czk": 7000},
        ],
    },
    {
        "id": "skoda-kodiaq-2018", "make": "Škoda", "model": "Kodiaq", "year": 2018,
        "mileage_km": 95000, "price_czk": 385000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0720, "lng": 14.4350, "trim": "2.0 TDI 150 DSG",
        "timeless": False, "timeless_note": None,
        "longevity_score": 73, "avg_annual_repair_czk": 14000,
        "body_type": "SUV", "exterior_color": "Moon White",
        "common_failures": [
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 135000, "cost_czk": 12000},
            {"part": "DPF", "trigger_km": 165000, "cost_czk": 22000},
            {"part": "Turbocharger", "trigger_km": 160000, "cost_czk": 26000},
            {"part": "Front suspension bushings", "trigger_km": 140000, "cost_czk": 6000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 120000, "cost_czk": 7000},
        ],
    },
    {
        "id": "honda-crv-2016", "make": "Honda", "model": "CR-V", "year": 2016,
        "mileage_km": 120000, "price_czk": 295000, "fuel": "diesel", "transmission": "manual",
        "lat": 50.0580, "lng": 14.4150, "trim": "1.6 i-DTEC 120 Elegance",
        "timeless": True, "timeless_note": "N16 1.6 diesel + manual — Honda's best diesel. Timing chain, 300k km achievable.",
        "longevity_score": 85, "avg_annual_repair_czk": 12000,
        "body_type": "SUV", "exterior_color": "Coffee Bean",
        "common_failures": [
            {"part": "Dual-mass flywheel + clutch", "trigger_km": 160000, "cost_czk": 22000},
            {"part": "EGR valve", "trigger_km": 150000, "cost_czk": 11000},
            {"part": "DPF", "trigger_km": 175000, "cost_czk": 22000},
            {"part": "Turbocharger", "trigger_km": 170000, "cost_czk": 26000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 135000, "cost_czk": 7500},
        ],
    },
    {
        "id": "peugeot-508-2017", "make": "Peugeot", "model": "508", "year": 2017,
        "mileage_km": 115000, "price_czk": 245000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0630, "lng": 14.4600, "trim": "1.6 PureTech 165 EAT8",
        "timeless": False, "timeless_note": None,
        "longevity_score": 71, "avg_annual_repair_czk": 13000,
        "body_type": "liftback", "exterior_color": "Pearl White",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 140000, "cost_czk": 18000},
            {"part": "Timing belt + water pump", "trigger_km": 135000, "cost_czk": 10000},
            {"part": "Coil pack + spark plugs", "trigger_km": 140000, "cost_czk": 5000},
            {"part": "Front suspension bushings", "trigger_km": 150000, "cost_czk": 6000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 125000, "cost_czk": 6500},
        ],
    },
    {
        "id": "citroen-c5-2016", "make": "Citroën", "model": "C5", "year": 2016,
        "mileage_km": 125000, "price_czk": 195000, "fuel": "diesel", "transmission": "automatic",
        "lat": 50.0750, "lng": 14.4250, "trim": "2.0 BlueHDi 150 EAT6",
        "timeless": False, "timeless_note": None,
        "longevity_score": 69, "avg_annual_repair_czk": 14000,
        "body_type": "sedan", "exterior_color": "Platinum Grey",
        "common_failures": [
            {"part": "EGR valve + cooler clean/replace", "trigger_km": 140000, "cost_czk": 12000},
            {"part": "DPF", "trigger_km": 165000, "cost_czk": 22000},
            {"part": "Turbocharger", "trigger_km": 160000, "cost_czk": 26000},
            {"part": "Front suspension bushings", "trigger_km": 150000, "cost_czk": 6000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 130000, "cost_czk": 6500},
        ],
    },
    {
        "id": "nissan-x-trail-2017", "make": "Nissan", "model": "X-Trail", "year": 2017,
        "mileage_km": 108000, "price_czk": 275000, "fuel": "diesel", "transmission": "manual",
        "lat": 50.0450, "lng": 14.4400, "trim": "1.6 dCi 130 Acenta",
        "timeless": True, "timeless_note": "R9M 1.6 dCi + manual — Renault-Nissan's gem. Timing chain, no DPF if driven right.",
        "longevity_score": 80, "avg_annual_repair_czk": 12000,
        "body_type": "SUV", "exterior_color": "Diamond Black",
        "common_failures": [
            {"part": "Dual-mass flywheel + clutch", "trigger_km": 150000, "cost_czk": 22000},
            {"part": "EGR valve", "trigger_km": 140000, "cost_czk": 11000},
            {"part": "Turbocharger", "trigger_km": 165000, "cost_czk": 26000},
            {"part": "Front suspension bushings", "trigger_km": 145000, "cost_czk": 6000},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 125000, "cost_czk": 6500},
        ],
    },
    {
        "id": "vauxhall-astra-2017", "make": "Vauxhall", "model": "Astra", "year": 2017,
        "mileage_km": 105000, "price_czk": 215000, "fuel": "petrol", "transmission": "manual",
        "lat": 50.0680, "lng": 14.4400, "trim": "1.4 Turbo 150 SRi",
        "timeless": False, "timeless_note": None,
        "longevity_score": 72, "avg_annual_repair_czk": 11500,
        "body_type": "hatchback", "exterior_color": "Lava Red",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 140000, "cost_czk": 17000},
            {"part": "Timing belt + water pump", "trigger_km": 135000, "cost_czk": 9500},
            {"part": "Coil pack + spark plugs", "trigger_km": 135000, "cost_czk": 5000},
            {"part": "Front suspension bushings", "trigger_km": 145000, "cost_czk": 5500},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 120000, "cost_czk": 6500},
        ],
    },
    {
        "id": "alfa-romeo-giulia-2017", "make": "Alfa Romeo", "model": "Giulia", "year": 2017,
        "mileage_km": 88000, "price_czk": 385000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0850, "lng": 14.4500, "trim": "2.0 Turbo 280 Super",
        "timeless": False, "timeless_note": None,
        "longevity_score": 67, "avg_annual_repair_czk": 22000,
        "body_type": "sedan", "exterior_color": "Alfa White",
        "common_failures": [
            {"part": "Turbocharger (carbon/actuator)", "trigger_km": 130000, "cost_czk": 20000},
            {"part": "Coil pack + spark plugs", "trigger_km": 125000, "cost_czk": 5500},
            {"part": "Water pump", "trigger_km": 140000, "cost_czk": 9000},
            {"part": "Front suspension bushings", "trigger_km": 145000, "cost_czk": 7500},
            {"part": "Brake pads + rotors (full set)", "trigger_km": 110000, "cost_czk": 8500},
        ],
    },
    {
        "id": "genesis-g70-2019", "make": "Genesis", "model": "G70", "year": 2019,
        "mileage_km": 62000, "price_czk": 520000, "fuel": "petrol", "transmission": "automatic",
        "lat": 50.0900, "lng": 14.4150, "trim": "2.0T 202 AWD",
        "timeless": True, "timeless_note": "Hyundai's luxury arm — same reliability, better interior. The sleeper timeless pick.",
        "longevity_score": 86, "avg_annual_repair_czk": 13000,
        "body_type": "sedan", "exterior_color": "Havana Red",
        "common_failures": [
            {"part": "Brakes (pads+rotors all)", "trigger_km": 100000, "cost_czk": 8500},
            {"part": "Water pump", "trigger_km": 140000, "cost_czk": 9500},
            {"part": "Catalytic converter", "trigger_km": 185000, "cost_czk": 17000},
            {"part": "Struts (front pair)", "trigger_km": 155000, "cost_czk": 10000},
            {"part": "Oxygen sensor", "trigger_km": 160000, "cost_czk": 4000},
        ],
    },
]

# ── Category mapping for repair items ──────────────────
CATEGORY_MAP = {
    "Water pump": "engine", "Water pump (electric)": "engine",
    "Timing belt + water pump": "engine",
    "Timing chain": "engine", "Oil filter housing gasket leak": "engine",
    "High-pressure fuel pump (HPFP)": "engine", "Injectors (N54)": "engine",
    "Turbocharger": "engine", "Turbocharger (rebuild)": "engine",
    "Turbocharger (carbon/actuator)": "engine", "Turbo wastegate rattle / replacement": "engine",
    "EGR valve": "exhaust", "EGR valve + cooler clean/replace": "exhaust",
    "DPF (diesel particulate filter)": "exhaust", "DPF": "exhaust",
    "Diesel particulate filter": "exhaust",
    "Catalytic converter": "exhaust", "Catalytic converter (wear)": "exhaust",
    "Oxygen sensor": "exhaust",
    "Brake pads + rotors (full set)": "brakes", "Brake pads + rotors (full)": "brakes",
    "Brakes (pads+rotors all)": "brakes",
    "Front suspension bushings": "suspension", "Struts (front pair)": "suspension",
    "Air suspension strut (if equipped)": "suspension",
    "Air suspension strut (Airmatic, rear)": "suspension",
    "Fuel pump": "drivetrain", "Camshaft position sensor": "electrical",
    "Transmission service (full)": "drivetrain", "Clutch kit": "drivetrain",
    "Clutch kit (heavy duty)": "drivetrain", "Dual-mass flywheel + clutch": "drivetrain",
    "DSG mechatronic unit": "drivetrain", "DSG service (if auto) / Clutch (if manual)": "drivetrain",
    "Injection pump service": "engine",
    "Front axle seals + wheel bearings": "suspension",
    "Leaf spring bushings": "suspension",
    "Motor mounts (set of 3)": "engine",
    "Window regulators (rear)": "body",
    "Coil pack + spark plugs": "electrical",
    "7G-Tronic conductor plate": "drivetrain",
    "CV axle boots": "drivetrain",
}

LABOR_HOURS = {
    "brakes": 2.0, "engine": 4.0, "drivetrain": 6.0,
    "suspension": 3.5, "electrical": 2.5, "exhaust": 3.0,
    "body": 2.5, "other": 2.0,
}


def main():
    # 1. Load existing JSON, append new cars
    data = json.loads(JSON_PATH.read_text())
    existing_ids = {c["id"] for c in data["cars"]}
    added = 0
    for car in NEW_CARS:
        if car["id"] not in existing_ids:
            car["image_url"] = f"/assets/cars/{car['id']}.jpg"
            data["cars"].append(car)
            existing_ids.add(car["id"])
            added += 1
    data["car_count"] = len(data["cars"])
    JSON_PATH.write_text(json.dumps(data, indent=2, ensure_ascii=False))
    print(f"JSON: added {added} cars, total now {data['car_count']}")

    # 2. Insert into SQLite (skip if already present)
    conn = sqlite3.connect(str(DB_PATH))
    conn.execute("PRAGMA journal_mode=WAL")
    conn.execute("PRAGMA foreign_keys=ON")

    existing_db = {r[0] for r in conn.execute("SELECT id FROM cars").fetchall()}
    new_count = 0

    car_stmt = conn.prepare(
        "INSERT INTO cars (id, make, model, trim, year, mileage_km, price_czk, fuel, transmission, body_type, exterior_color, image_url, longevity_score, avg_annual_repair_czk, timeless, timeless_note, scraped_at, source_url, source_name, lat, lng) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    ) if hasattr(conn, 'prepare') else None

    # sqlite3.Connection has no .prepare() — use direct execute
    for car in NEW_CARS:
        if car["id"] in existing_db:
            continue
        conn.execute(
            "INSERT INTO cars (id, make, model, trim, year, mileage_km, price_czk, fuel, transmission, body_type, exterior_color, image_url, longevity_score, avg_annual_repair_czk, timeless, timeless_note, scraped_at, source_url, source_name, lat, lng) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            (
                car["id"], car["make"], car["model"], car.get("trim"),
                car["year"], car["mileage_km"], car["price_czk"],
                car["fuel"], car["transmission"], car.get("body_type"),
                car.get("exterior_color"), f"/assets/cars/{car['id']}.jpg",
                car["longevity_score"], car["avg_annual_repair_czk"],
                1 if car.get("timeless") else 0, car.get("timeless_note"),
                NOW, None, "Timeless curated dataset",
                car.get("lat"), car.get("lng"),
            ),
        )
        for f in car.get("common_failures", []):
            cat = CATEGORY_MAP.get(f["part"], "other")
            labor = LABOR_HOURS.get(cat, 2.0)
            conn.execute(
                "INSERT INTO repair_items (car_id, part, category, trigger_km, cost_czk, labor_hours, difficulty, source_urls, cost_trend, aftermarket_cost_czk, used_cost_czk) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                (
                    car["id"], f["part"], cat, f["trigger_km"], f["cost_czk"],
                    labor, "shop", None, "rising" if "Turbo" in f["part"] or "DPF" in f["part"] or "Catalytic" in f["part"] else "stable",
                    int(f["cost_czk"] * 0.6) if cat not in ("drivetrain",) else int(f["cost_czk"] * 0.5),
                    int(f["cost_czk"] * 0.3) if cat not in ("drivetrain",) else int(f["cost_czk"] * 0.2),
                ),
            )

        # Insert source + observation + media rows for the new car
        conn.execute(
            "INSERT OR IGNORE INTO sources (source_key, name, access_mode, countries, enabled, configured_at) VALUES (?, ?, ?, ?, ?, ?)",
            ("timeless-curated-dataset", "Timeless curated dataset", "manual", "[]", 0, NOW),
        )
        conn.execute(
            "INSERT OR IGNORE INTO listing_observations (car_id, source_key, observed_at, last_seen_at, availability) VALUES (?, ?, ?, ?, ?)",
            (car["id"], "timeless-curated-dataset", NOW, NOW, "available"),
        )
        conn.execute(
            "INSERT OR IGNORE INTO listing_media (car_id, source_key, media_url, provenance, status, fetched_at) VALUES (?, ?, ?, ?, ?, ?)",
            (car["id"], "timeless-curated-dataset", f"/assets/cars/{car['id']}.jpg", "reference", "verified", NOW),
        )

        new_count += 1

    conn.commit()

    # 3. Recompute market stats
    conn.execute("DELETE FROM market_stats")
    rows = conn.execute("""
        SELECT make, model, year,
               ROUND(AVG(price_czk)) as avg_price,
               MIN(price_czk) as min_price,
               MAX(price_czk) as max_price,
               COUNT(*) as total
        FROM cars GROUP BY make, model, year
    """).fetchall()
    for r in rows:
        conn.execute(
            "INSERT INTO market_stats (make, model, year, avg_price_czk, min_price_czk, max_price_czk, total_listings, computed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            (r[0], r[1], r[2], int(r[3]), int(r[4]), int(r[5]), int(r[6]), NOW),
        )
    conn.commit()

    total = conn.execute("SELECT COUNT(*) FROM cars").fetchone()[0]
    conn.close()

    print(f"DB: inserted {new_count} new cars, total now {total}")
    print("Done.")


if __name__ == "__main__":
    main()
