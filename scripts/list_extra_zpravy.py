"""Sepíše adresy všech článků ze sekce Extra zprávy starého webu.
Výstup: data/smazat-extra-zpravy.csv (adresa;název) – tyto adresy mají na novém
webu vracet 410 Gone, aby zmizely z vyhledávačů. Běží v GitHub Actions."""
import csv, re, sys, time
from urllib.parse import urljoin, urldefrag
import requests
from bs4 import BeautifulSoup

BASE = "https://www.tipnavylety.cz"
START = BASE + "/extra-zpravy/"
s = requests.Session(); s.headers["User-Agent"] = "Mozilla/5.0 (compatible; tipnavylety-migrace/1.0)"
queue, seen, items = [START], [], {}
while queue:
    u = queue.pop(0)
    if u in seen: continue
    seen.append(u); time.sleep(0.5)
    r = s.get(u, timeout=30)
    if r.status_code != 200: continue
    main = BeautifulSoup(r.text, "html.parser").select_one("main")
    for a in main.find_all("a", href=True):
        h = re.sub(r"\?.*$", "", urldefrag(urljoin(BASE + "/", a["href"]))[0])
        if re.search(r"tipnavylety\.cz/news/[^/]+/$", h):
            t = a.get_text(" ", strip=True)
            if t and t != "Celý článek": items[h] = t
            else: items.setdefault(h, "")
        elif re.search(r"/extra-zpravy/newscbm_\d+/\d+/$", h) and h not in seen and h not in queue:
            queue.append(h)
with open("data/smazat-extra-zpravy.csv", "w", encoding="utf-8", newline="") as f:
    w = csv.writer(f, delimiter=";"); w.writerow(["adresa", "nazev"])
    for u, t in items.items(): w.writerow([u, t])
print("stránek výpisu:", len(seen), "článků:", len(items))
