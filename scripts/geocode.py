"""Doplní souřadnice pro tipy z data/videos.json přes OpenStreetMap Nominatim.
Výsledek: data/geo-cache.json ({dotaz: {"lat", "lng", "name"}}). Běží v GitHub Actions."""
import json, os, sys, time
import requests

cache = json.load(open("data/geo-cache.json", encoding="utf-8")) if os.path.exists("data/geo-cache.json") else {}
V = json.load(open("data/videos.json", encoding="utf-8"))
s = requests.Session(); s.headers["User-Agent"] = "tipnavylety-migrace/1.0 (static site build)"
for v in V:
    q = v.get("geo_query")
    if not q or q in cache: continue
    params = {"q": q, "format": "json", "limit": 1, "accept-language": "cs"}
    if q not in ("Bad Schandau",): params["countrycodes"] = "cz"
    try:
        r = s.get("https://nominatim.openstreetmap.org/search", params=params, timeout=30).json()
    except Exception as e:
        print("chyba", q, e); r = []
    cache[q] = {"lat": float(r[0]["lat"]), "lng": float(r[0]["lon"]), "name": r[0]["display_name"]} if r else None
    print(q, "->", cache[q]["name"][:80] if cache[q] else "NENALEZENO", flush=True)
    time.sleep(1.2)
json.dump(cache, open("data/geo-cache.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
