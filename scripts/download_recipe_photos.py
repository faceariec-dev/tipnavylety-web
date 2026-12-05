"""Stáhne fotky receptů z CDN Webnode do recepty/foto/ (zmizí se zrušením Webnode).
Do recepty/recepty.json doplní u každého receptu pole "photos" s cestami k souborům.
Běží v GitHub Actions (workflow "Crawl", script=download_recipe_photos.py)."""
import json, os, re, sys, time
from urllib.parse import unquote
import requests

DELAY = float(sys.argv[1]) if len(sys.argv) > 1 else 0.2
os.makedirs("recepty/foto", exist_ok=True)
s = requests.Session(); s.headers["User-Agent"] = "Mozilla/5.0 (compatible; tipnavylety-migrace/1.0)"
R = json.load(open("recepty/recepty.json", encoding="utf-8"))
ok = fail = 0
for r in R:
    r["photos"] = []
    for i, u in enumerate(r["images"], 1):
        ext = os.path.splitext(unquote(u.split("?")[0]))[1].lower()
        ext = ext if ext in (".jpg", ".jpeg", ".png", ".gif", ".webp") else ".jpg"
        path = f"recepty/foto/{r['slug']}-{i}{ext}"
        if not os.path.exists(path):
            try:
                resp = s.get(u, timeout=60)
                if resp.status_code != 200 or "image" not in resp.headers.get("content-type", ""):
                    fail += 1; continue
                open(path, "wb").write(resp.content)
            except Exception:
                fail += 1; continue
            time.sleep(DELAY)
        r["photos"].append(path); ok += 1
json.dump(R, open("recepty/recepty.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
print("staženo:", ok, "chyb:", fail)
