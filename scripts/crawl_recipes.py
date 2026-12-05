"""Stáhne recepty ze starého webu tipnavylety.cz (sekce /recepty/).

Recepty nepatří na nový web Tipnavylety, ukládají se zvlášť do složky
recepty/ pro pozdější přesun na atlaschuti.cz:
  recepty/raw/<hash>.html.gz   surové HTML každé stránky receptu
  recepty/manifest.json        seznam receptů s kategoriemi a stránkami výpisů
Běží v GitHub Actions (workflow "Crawl", script=crawl_recipes.py,
commit složky recepty/).
"""
import gzip, hashlib, json, os, re, sys, time
from urllib.parse import urljoin, urlparse, urldefrag

import requests
from bs4 import BeautifulSoup

BASE = "https://www.tipnavylety.cz"
DELAY = float(sys.argv[1]) if len(sys.argv) > 1 else 0.7
OUT = "recepty"
os.makedirs(f"{OUT}/raw", exist_ok=True)
s = requests.Session()
s.headers["User-Agent"] = "Mozilla/5.0 (compatible; tipnavylety-migrace/1.0)"
saved, report, titles = {}, {}, {}


def norm(u):
    u = urldefrag(urljoin(BASE + "/", u))[0]
    return re.sub(r"\?mobileVersion=\d", "", u)


def get(u, save=False):
    time.sleep(DELAY)
    for attempt in range(3):
        try:
            r = s.get(u, timeout=30)
            break
        except Exception:
            time.sleep(3)
    else:
        report[u] = "error"; return None
    report[u] = r.status_code
    if r.status_code != 200: return None
    if save:
        name = hashlib.sha1(u.encode()).hexdigest()[:16]
        with gzip.open(f"{OUT}/raw/{name}.html.gz", "wb") as f: f.write(r.content)
        saved[u] = name
    return r.text


def main_links(html, pat):
    soup = BeautifulSoup(html, "html.parser")
    main = soup.select_one("main") or soup
    out = []
    for a in main.find_all("a", href=True):
        u = norm(a["href"])
        if urlparse(u).netloc == "www.tipnavylety.cz" and re.search(pat, u) and u not in out:
            out.append(u)
            titles.setdefault(u, a.get_text(" ", strip=True))
    return out


def category_of(listing):
    m = re.search(r"/recepty/(.+?)/(?:productscbm_\d+/\d+/)?$", listing)
    if m: return m.group(1)
    m = re.search(r"tipnavylety\.cz/([^/]+)/", listing)
    return m.group(1) if m else ""


def main():
    queue = [BASE + "/recepty/", BASE + "/testoviny/"]
    listing_pages, recipes = [], {}
    while queue:
        u = queue.pop(0)
        if u in listing_pages: continue
        listing_pages.append(u)
        html = get(u)
        if not html: continue
        cat = category_of(u)
        for it in main_links(html, r"/products/[^/]+/$"):
            r = recipes.setdefault(it, {"url": it, "categories": []})
            if cat and cat not in r["categories"]: r["categories"].append(cat)
        for p in main_links(html, r"/(recepty|testoviny)/.*$"):
            if p not in listing_pages and p not in queue and not p.endswith((".jpg", ".png")):
                queue.append(p)
        print(len(listing_pages), "výpisů,", len(recipes), "receptů", flush=True)
    for i, (u, r) in enumerate(recipes.items()):
        get(u, save=True)
        r["raw"] = saved.get(u)
        r["link_text"] = titles.get(u, "")
        if i % 50 == 0: print(i, "/", len(recipes), flush=True)
    json.dump({"listing_pages": listing_pages, "recipes": list(recipes.values()), "report": report},
              open(f"{OUT}/manifest.json", "w", encoding="utf-8"), ensure_ascii=False, indent=1)
    print("receptů:", len(recipes), "stránek výpisu:", len(listing_pages),
          "chyb:", sum(1 for v in report.values() if v != 200))


if __name__ == "__main__":
    main()
