"""Download car images from Wikimedia Commons to assets/cars/.

Usage:
    python scrape/download_images.py

Reads a mapping of car_id -> Commons filename and downloads each image
locally so the product has zero runtime dependency on an external CDN.

Images are free-licensed on Commons (CC-BY / CC0 / public domain). We
bundle them locally for reliability behind a paywall.
"""

import json
import sys
import time
import urllib.parse
from pathlib import Path

import httpx

ROOT = Path(__file__).parent.parent
ASSETS_CARS = ROOT / "assets" / "cars"
DATA = ROOT / "data"

REQUEST_DELAY = 2.0  # base seconds between images (be polite to Commons)
MAX_RETRIES = 4


def api_get(url: str) -> dict:
    """GET the Commons API with backoff on 429. One call does the whole job."""
    for attempt in range(MAX_RETRIES):
        resp = httpx.get(url, timeout=20, headers={"User-Agent": "Timeless/1.0 (car marketplace; contact: timeless@example.com)"})
        if resp.status_code == 429:
            wait = float(resp.headers.get("Retry-After", 5 * (attempt + 1)))
            time.sleep(wait)
            continue
        resp.raise_for_status()
        return resp.json()
    raise RuntimeError(f"Persistent 429 for {url}")


def commons_resolve(filename: str) -> tuple[str | None, str | None]:
    """Resolve a file page to (direct_url, license). Single API call."""
    enc = urllib.parse.quote(filename)
    api = (
        "https://commons.wikimedia.org/w/api.php"
        f"?action=query&titles=File:{enc}&prop=imageinfo"
        "&iiprop=url|extmetadata&format=json"
    )
    data = api_get(api)
    for page in data.get("query", {}).get("pages", {}).values():
        info = page.get("imageinfo")
        if not info:
            continue
        meta = info[0].get("extmetadata", {})
        lic = meta.get("LicenseShortName", {}).get("value")
        return info[0].get("url"), lic
    return None, None


def download(car_id: str, filename: str) -> dict:
    """Download one image with retry. Returns a record for attribution.json."""
    out = ASSETS_CARS / f"{car_id}.jpg"
    if out.exists():
        return {"id": car_id, "status": "ok", "filename": filename, "size": out.stat().st_size, "cached": True}

    url, lic = commons_resolve(filename)
    if not url:
        return {"id": car_id, "status": "no_url", "filename": filename}

    for attempt in range(MAX_RETRIES):
        resp = httpx.get(url, timeout=30, headers={"User-Agent": "Timeless/1.0"}, follow_redirects=True)
        if resp.status_code == 429:
            time.sleep(5 * (attempt + 1))
            continue
        resp.raise_for_status()
        ctype = resp.headers.get("content-type", "")
        if not ctype.startswith("image/"):
            return {"id": car_id, "status": "not_image", "type": ctype, "filename": filename}
        out.write_bytes(resp.content)
        return {
            "id": car_id,
            "status": "ok",
            "filename": filename,
            "license": lic,
            "size": len(resp.content),
        }
    return {"id": car_id, "status": "error", "error": "Persistent 429 downloading image", "filename": filename}


def main():
    ASSETS_CARS.mkdir(parents=True, exist_ok=True)
    mapping_path = DATA / "image_manifest.json"
    if not mapping_path.exists():
        print("No data/image_manifest.json — create it with a {car_id: commons_filename} mapping.")
        sys.exit(1)
    mapping = json.loads(mapping_path.read_text())
    results = []
    for car_id, filename in mapping.items():
        print(f"  {car_id} <- {filename} ...", end=" ", flush=True)
        try:
            rec = download(car_id, filename)
        except Exception as e:
            rec = {"id": car_id, "status": "error", "error": str(e), "filename": filename}
        print(rec["status"], f"({rec.get('size', '')})" if rec.get("size") else "")
        results.append(rec)
        time.sleep(REQUEST_DELAY)
    (DATA / "image_attribution.json").write_text(json.dumps(results, indent=2))
    ok = sum(1 for r in results if r["status"] == "ok")
    print(f"\nDone: {ok}/{len(results)} downloaded. Attribution -> data/image_attribution.json")


if __name__ == "__main__":
    main()
