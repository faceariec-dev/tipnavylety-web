"""Stáhne obsah starého webu tipnavylety.cz (Webnode).

Uloží surové HTML stránek, které přenášíme (výlety, ubytování, dovolená),
do data/raw/*.html.gz a vytvoří přehled dostupnosti všech URL
(data/crawl-report.json + data/crawl-report.md).
Běží v GitHub Actions (workflow "Crawl").
"""
import gzip, hashlib, json, re, sys, time
from collections import OrderedDict
from urllib.parse import urljoin, urlparse, urldefrag
import xml.etree.ElementTree as ET

import requests
from bs4 import BeautifulSoup

BASE = "https://www.tipnavylety.cz"
UA = "Mozilla/5.0 (compatible; tipnavylety-migrace/1.0)"
DELAY = float(sys.argv[1]) if len(sys.argv) > 1 else 0.7
OUT = "data"

REGIONS = OrderedDict([
    ("praha-vylety", "Praha"),
    ("stredni-cechy-vylety", "Střední Čechy"),
    ("jizni-cechy-vylety", "Jižní Čechy"),
    ("zapadni-cechy-vylety", "Západní Čechy"),
    ("severni-cechy-vylety", "Severní Čechy"),
    ("vychodni-cechy-vylety", "Východní Čechy"),
    ("jizni-morava-vylety", "Jižní Morava"),
    ("severni-morava-vylety", "Severní Morava"),
])
CATS = OrderedDict([
    ("vylety-zabava-atrakce-pro-deti", "Atrakce pro děti, cyklo, lázně, zoo"),
    ("hrady-zamky-tvrze-rozhledny", "Hrady, zámky, tvrze a rozhledny"),
    ("jeskyne-muzea-vystavy", "Jeskyně, muzea a výstavy"),
])

s = requests.Session()
s.headers["User-Agent"] = UA
report = OrderedDict()
saved = {}


def norm(u):
    u = urldefrag(urljoin(BASE + "/", u))[0]
    u = re.sub(r"\?mobileVersion=\d", "", u)
    p = urlparse(u)
    if p.netloc in ("tipnavylety.cz", "m.tipnavylety.cz"):
        u = u.replace(p.netloc, "www.tipnavylety.cz", 1)
    return u


def get(u, keep=False):
    if u in report and (not keep or u in saved):
        return saved.get(u)
    time.sleep(DELAY)
    for attempt in range(4):
        try:
            r = s.get(u, timeout=30, allow_redirects=True)
            if r.status_code == 429 or r.status_code >= 500:
                time.sleep(5 * (attempt + 1)); continue
            break
        except requests.RequestException as e:
            r = None; err = str(e); time.sleep(5 * (attempt + 1))
    if r is None:
        report[u] = {"status": "error", "error": err}
        return None
    report[u] = {"status": r.status_code, "final": norm(r.url) if r.url != u else None,
                 "bytes": len(r.content)}
    if r.status_code == 200 and keep:
        name = hashlib.sha1(u.encode()).hexdigest()[:16]
        with gzip.open(f"{OUT}/raw/{name}.html.gz", "wb") as f:
            f.write(r.content)
        saved[u] = name
        return r.text
    return r.text if r.status_code == 200 else None


def links(html, pattern):
    soup = BeautifulSoup(html, "html.parser")
    out = []
    for a in soup.find_all("a", href=True):
        u = norm(a["href"])
        if urlparse(u).netloc == "www.tipnavylety.cz" and re.search(pattern, u) and u not in out:
            out.append(u)
    return out


def crawl_listing(start, item_pat, pag_pat):
    """Projde výpis včetně stránkování, vrátí URL položek v pořadí."""
    items, queue, seen = [], [start], set()
    while queue:
        u = queue.pop(0)
        if u in seen: continue
        seen.add(u)
        html = get(u, keep=True)
        if not html: continue
        for it in links(html, item_pat):
            if it not in items: items.append(it)
        for p in links(html, pag_pat):
            if p not in seen: queue.append(p)
    return items


def main():
    import os
    os.makedirs(f"{OUT}/raw", exist_ok=True)
    manifest = {"trips": [], "stays": [], "pages": {}, "sitemap": []}

    sm = s.get(BASE + "/sitemap.xml", timeout=30).text
    root = ET.fromstring(sm.encode())
    ns = {"s": "http://www.sitemaps.org/schemas/sitemap/0.9"}
    manifest["sitemap"] = [norm(l.text) for l in root.findall(".//s:url/s:loc", ns)]

    # Hlavní stránky
    for key, path in [("home", "/"), ("kam-na-vylet", "/kam-na-vylet/"),
                      ("ubytovani", "/ubytovani-po-cr/"),
                      ("ubytovani-2", "/ubytovani-po-cr-penziony-hotely-residence-a-apartmany/"),
                      ("dovolena-chorvatsko", "/dovolena-chorvatsko/"), ("kontakt", "/napiste-nam/")]:
        get(BASE + path, keep=True)
        manifest["pages"][key] = BASE + path
    for r in REGIONS:
        get(f"{BASE}/kam-na-vylet/{r}/", keep=True)

    # Výlety: kraj × kategorie, včetně stránkování
    seen_trip = {}
    for r, rname in REGIONS.items():
        for c, cname in CATS.items():
            start = f"{BASE}/kam-na-vylet/{r}/{c}/"
            items = crawl_listing(start, r"/products/[^/]+/$", r"/(productscbm|products-cbm|newscbm)_\d+/\d+/$")
            print(f"{rname} / {cname}: {len(items)}", flush=True)
            for it in items:
                if it in seen_trip:
                    seen_trip[it]["also"].append({"region": rname, "category": cname})
                    continue
                seen_trip[it] = {"url": it, "region": rname, "category": cname, "also": []}
    for t in seen_trip.values():
        get(t["url"], keep=True)
        t["raw"] = saved.get(t["url"])
        manifest["trips"].append(t)

    # Ubytování
    stay_items = []
    for start in (BASE + "/ubytovani-po-cr/", BASE + "/ubytovani-po-cr-penziony-hotely-residence-a-apartmany/"):
        for it in crawl_listing(start, r"/products/[^/]+/$", r"/(productscbm|newscbm)_\d+/\d+/$"):
            if it not in stay_items and it not in seen_trip: stay_items.append(it)
    for u in stay_items:
        get(u, keep=True)
        manifest["stays"].append({"url": u, "raw": saved.get(u)})

    # Kontrola dostupnosti všech URL ze sitemap (bez ukládání)
    for u in manifest["sitemap"]:
        get(u)

    manifest["saved"] = saved
    with open(f"{OUT}/manifest.json", "w", encoding="utf-8") as f:
        json.dump(manifest, f, ensure_ascii=False, indent=1)
    with open(f"{OUT}/crawl-report.json", "w", encoding="utf-8") as f:
        json.dump(report, f, ensure_ascii=False, indent=1)
    bad = {u: v for u, v in report.items() if v.get("status") != 200}
    with open(f"{OUT}/crawl-report.md", "w", encoding="utf-8") as f:
        f.write(f"# Kontrola dostupnosti stránek\n\nOtevřeno URL: {len(report)}\n\n")
        f.write(f"V pořádku (200): {len(report) - len(bad)}\n\nChyby: {len(bad)}\n\n")
        f.write(f"Výletů: {len(manifest['trips'])}, ubytování: {len(manifest['stays'])}\n\n")
        if bad:
            f.write("| URL | Stav |\n| --- | --- |\n")
            for u, v in bad.items():
                f.write(f"| {u} | {v.get('status')} {v.get('error', '')} |\n")
    print(f"Hotovo: {len(report)} URL, chyb {len(bad)}, výletů {len(manifest['trips'])}, ubytování {len(manifest['stays'])}")


if __name__ == "__main__":
    main()
